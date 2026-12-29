<?php
// Zapne přísnou kontrolu typů (musí být úplně první příkaz v souboru, UTF-8 bez BOM)
declare(strict_types=1);

// Spustí session, pokud ještě není aktivní
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Načte připojení k SQLite databázi přes PDO
require_once __DIR__ . '/includes/db.php';

if (!isset($db) && isset($pdo)) {
    $db = $pdo;
}
if (!isset($db) && function_exists('db')) {
    $db = db();
}
if (!isset($db)) {
    http_response_code(500);
    exit('Chyba připojení k databázi.');
}

// Výpočet základního URL adresáře pro kompatibilitu s podsložkami a Linuxem
$scriptName = (string)($_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir = dirname($scriptName);
$baseUrl = rtrim($scriptDir, '/');
if ($baseUrl === '/' || $baseUrl === '.') {
    $baseUrl = '';
}

$idUzivatele = (int)($_SESSION['id_uzivatele'] ?? $_SESSION['user_id'] ?? 0);
$zprava = '';
$chyba = '';

// Jednorázové flash zprávy
if (!empty($_SESSION['flash_ok'])) {
    $zprava = (string)$_SESSION['flash_ok'];
    unset($_SESSION['flash_ok']);
}
if (!empty($_SESSION['flash_err'])) {
    $chyba = (string)$_SESSION['flash_err'];
    unset($_SESSION['flash_err']);
}

// Parametry filtrování a řazení z URL (GET)
$vybranaKategorie = (int)($_GET['kategorie'] ?? 0);
$hledanyText = trim((string)($_GET['q'] ?? ''));
$razeni = (string)($_GET['razeni'] ?? 'nove');

$queryParts = [];
if ($vybranaKategorie > 0) {
    $queryParts[] = 'kategorie=' . $vybranaKategorie;
}
if ($hledanyText !== '') {
    $queryParts[] = 'q=' . urlencode($hledanyText);
}
if ($razeni !== 'nove') {
    $queryParts[] = 'razeni=' . urlencode($razeni);
}
$querySuffix = empty($queryParts) ? '' : '?' . implode('&', $queryParts);

// Přidání produktu přímo do DB košíku přihlášeného uživatele
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akce'] ?? '') === 'do_kosiku') {
    if ($idUzivatele <= 0) {
        $_SESSION['flash_err'] = 'Pro přidání zboží do košíku se nejprve přihlas.';
        header('Location: prihlaseni_form.php');
        exit;
    }

    $idProduktu = (int)($_POST['id_produktu'] ?? 0);
    $mnozstvi = max(1, (int)($_POST['mnozstvi'] ?? 1));

    if ($idProduktu <= 0) {
        $_SESSION['flash_err'] = 'Neplatný produkt.';
    } else {
        $stmt = $db->prepare('SELECT id_produktu, nazev, pocet_skladem FROM produkty WHERE id_produktu = :id LIMIT 1');
        $stmt->execute([':id' => $idProduktu]);
        $produkt = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produkt) {
            $_SESSION['flash_err'] = 'Vybraný produkt neexistuje.';
        } elseif ((int)$produkt['pocet_skladem'] <= 0) {
            $_SESSION['flash_err'] = 'Tento produkt je momentálně vyprodán.';
        } else {
            $stmtCur = $db->prepare('SELECT mnozstvi FROM kosik WHERE id_uzivatele = :u AND id_produktu = :p');
            $stmtCur->execute([':u' => $idUzivatele, ':p' => $idProduktu]);
            $aktualni = (int)$stmtCur->fetchColumn();
            $noveMnozstvi = min((int)$produkt['pocet_skladem'], $aktualni + $mnozstvi);

            $stmtSave = $db->prepare('
                INSERT INTO kosik (id_uzivatele, id_produktu, mnozstvi)
                VALUES (:u, :p, :m)
                ON CONFLICT(id_uzivatele, id_produktu) DO UPDATE SET mnozstvi = excluded.mnozstvi
            ');
            $stmtSave->execute([
                ':u' => $idUzivatele,
                ':p' => $idProduktu,
                ':m' => $noveMnozstvi,
            ]);

            $_SESSION['flash_ok'] = 'Produkt „' . (string)$produkt['nazev'] . '“ byl přidán do košíku (' . $noveMnozstvi . ' ks).';
        }
    }

    header('Location: obchod.php' . $querySuffix);
    exit;
}

// Kontrola volitelných sloupců
$cols = $db->query('PRAGMA table_info(produkty)')->fetchAll(PDO::FETCH_COLUMN, 1);
$maAktivni = in_array('aktivni', $cols, true);
$maPopis = in_array('popis', $cols, true);
$maIdKategorie = in_array('id_kategorie', $cols, true);

// Načtení kategorií
$kategorie = [];
try {
    $kategorie = $db->query('SELECT id_kategorie, nazev FROM kategorie ORDER BY nazev ASC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $kategorie = [];
}

// Sestavení SQL dotazu pro katalog
$where = [];
$params = [];

if ($maAktivni) {
    $where[] = 'p.aktivni = 1';
}
if ($maIdKategorie && $vybranaKategorie > 0) {
    $where[] = 'p.id_kategorie = :id_kategorie';
    $params[':id_kategorie'] = $vybranaKategorie;
}
if ($hledanyText !== '') {
    $where[] = $maPopis ? '(p.nazev LIKE :q OR p.popis LIKE :q)' : 'p.nazev LIKE :q';
    $params[':q'] = '%' . $hledanyText . '%';
}

$orderBy = 'p.id_produktu DESC';
if ($razeni === 'cena_asc') {
    $orderBy = 'p.cena ASC, p.nazev ASC';
} elseif ($razeni === 'cena_desc') {
    $orderBy = 'p.cena DESC, p.nazev ASC';
} elseif ($razeni === 'nazev_asc') {
    $orderBy = 'p.nazev ASC';
}

$sql = 'SELECT p.*';
if ($maIdKategorie && !empty($kategorie)) {
    $sql .= ', k.nazev AS kategorie_nazev FROM produkty p LEFT JOIN kategorie k ON k.id_kategorie = p.id_kategorie';
} else {
    $sql .= ' FROM produkty p';
}
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY ' . $orderBy;

$stmtProdukty = $db->prepare($sql);
$stmtProdukty->execute($params);
$produkty = $stmtProdukty->fetchAll(PDO::FETCH_ASSOC);

$cssRelPath = is_file(__DIR__ . '/css/style.css') ? '/css/style.css' : (is_file(__DIR__ . '/style.css') ? '/style.css' : '');
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Obchod | Cech dobrodruhů</title>
    <?php if ($cssRelPath !== ''): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($baseUrl . $cssRelPath, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <style>
        .produkty-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 20px;
            align-items: start;
        }
        .produkt-karta {
            background-color: var(--bg-card, #f4e7cb);
            border: 1px solid var(--border-gold, #b6986c);
            padding: 16px;
            overflow: hidden;
        }
        .produkt-obrazek {
            display: block;
            width: 100%;
            height: 200px;
            object-fit: cover;
            margin-bottom: 12px;
        }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="uvod">
        <h1>Obchod Cechu dobrodruhů</h1>
        <p>Vyber si vybavení na další výpravu – kostky, zápisníky i figurky.</p>

        <?php if ($zprava !== ''): ?>
            <div class="zprava-ok"><?= htmlspecialchars($zprava, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($chyba !== ''): ?>
            <div class="zprava-chyba"><?= htmlspecialchars($chyba, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="get" action="obchod.php" class="filtr-kategorii">
            <label for="q">Hledat:</label>
            <input type="search" id="q" name="q" value="<?= htmlspecialchars($hledanyText, ENT_QUOTES, 'UTF-8') ?>" placeholder="Název nebo popis...">

            <?php if ($maIdKategorie && !empty($kategorie)): ?>
                <label for="kategorie">Kategorie:</label>
                <select id="kategorie" name="kategorie">
                    <option value="0">Všechny kategorie</option>
                    <?php foreach ($kategorie as $kat): ?>
                        <?php $katId = (int)$kat['id_kategorie']; ?>
                        <option value="<?= $katId ?>" <?= $vybranaKategorie === $katId ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$kat['nazev'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label for="razeni">Řazení:</label>
            <select id="razeni" name="razeni">
                <option value="nove" <?= $razeni === 'nove' ? 'selected' : '' ?>>Nejnovější</option>
                <option value="cena_asc" <?= $razeni === 'cena_asc' ? 'selected' : '' ?>>Cena: od nejlevnějšího</option>
                <option value="cena_desc" <?= $razeni === 'cena_desc' ? 'selected' : '' ?>>Cena: od nejdražšího</option>
                <option value="nazev_asc" <?= $razeni === 'nazev_asc' ? 'selected' : '' ?>>Název A–Z</option>
            </select>

            <button type="submit">Filtrovat</button>
            <?php if ($vybranaKategorie > 0 || $hledanyText !== '' || $razeni !== 'nove'): ?>
                <a href="obchod.php">Zrušit filtr</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="produkty-grid">
        <?php if (empty($produkty)): ?>
            <p>Zadanému hledání nebo kategorii neodpovídají žádné produkty.</p>
        <?php else: ?>
            <?php foreach ($produkty as $produkt): ?>
                <?php
                $obrazekDb = trim((string)($produkt['obrazek'] ?? ''));
                if ($obrazekDb !== '') {
                    if (preg_match('#^https?://#i', $obrazekDb)) {
                        $srcObrazku = $obrazekDb;
                    } elseif (strpos($obrazekDb, '/') === 0) {
                        $srcObrazku = $baseUrl . $obrazekDb;
                    } elseif (strpos($obrazekDb, 'images/') === 0) {
                        $srcObrazku = $baseUrl . '/' . $obrazekDb;
                    } else {
                        $srcObrazku = $baseUrl . '/images/' . $obrazekDb;
                    }
                } else {
                    $srcObrazku = $baseUrl . '/images/figurky.jpg';
                }
                $skladem = (int)($produkt['pocet_skladem'] ?? 0);
                $cenaKc = number_format(((int)$produkt['cena']) / 100, 2, ',', ' ');
                ?>
                <article class="produkt-karta">
                    <a href="produkt.php?id=<?= (int)$produkt['id_produktu'] ?>">
                        <img
                            src="<?= htmlspecialchars($srcObrazku, ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars((string)$produkt['nazev'], ENT_QUOTES, 'UTF-8') ?>"
                            class="produkt-obrazek"
                        >
                    </a>

                    <h2><a href="produkt.php?id=<?= (int)$produkt['id_produktu'] ?>"><?= htmlspecialchars((string)$produkt['nazev'], ENT_QUOTES, 'UTF-8') ?></a></h2>

                    <?php if (!empty($produkt['kategorie_nazev'])): ?>
                        <p class="produkt-kategorie"><?= htmlspecialchars((string)$produkt['kategorie_nazev'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <?php if ($maPopis && !empty($produkt['popis'])): ?>
                        <p class="produkt-popis"><?= htmlspecialchars((string)$produkt['popis'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <p class="produkt-cena"><strong><?= $cenaKc ?> Kč</strong></p>
                    <p class="produkt-sklad"><?= $skladem > 0 ? 'Skladem: ' . $skladem . ' ks' : 'Vyprodáno' ?></p>

                    <?php if ($idUzivatele > 0): ?>
                        <form method="post" action="obchod.php<?= htmlspecialchars($querySuffix, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="akce" value="do_kosiku">
                            <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id_produktu'] ?>">
                            <label for="mnozstvi-<?= (int)$produkt['id_produktu'] ?>">Ks:</label>
                            <input
                                type="number"
                                id="mnozstvi-<?= (int)$produkt['id_produktu'] ?>"
                                name="mnozstvi"
                                min="1"
                                max="<?= max(1, $skladem) ?>"
                                value="1"
                                <?= $skladem <= 0 ? 'disabled' : '' ?>
                            >
                            <button type="submit" <?= $skladem <= 0 ? 'disabled' : '' ?>>Do košíku</button>
                        </form>
                    <?php else: ?>
                        <p><a href="prihlaseni_form.php">Přihlásit se pro nákup</a></p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>
</body>
</html>
