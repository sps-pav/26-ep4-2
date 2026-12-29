<?php
// Zapne přísnou kontrolu typů (musí být úplně první příkaz v souboru, UTF-8 bez BOM)
declare(strict_types=1);

// Spustí session, pokud ještě není aktivní
if (session_status() === PHP_SESSION_NONE) {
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
    exit('Chyba pripojeni k databazi.');
}

// Ověří přihlášení uživatele
$idUzivatele = (int)($_SESSION['id_uzivatele'] ?? $_SESSION['user_id'] ?? 0);
if ($idUzivatele <= 0) {
    $_SESSION['flash_err'] = 'Pro zobrazeni kosiku se nejprve prihlaste.';
    header('Location: prihlaseni_form.php');
    exit;
}

$zprava = '';
$chyba = '';

// Jednorázové flash zprávy ze session
if (!empty($_SESSION['flash_ok'])) {
    $zprava = (string)$_SESSION['flash_ok'];
    unset($_SESSION['flash_ok']);
}
if (!empty($_SESSION['flash_err'])) {
    $chyba = (string)$_SESSION['flash_err'];
    unset($_SESSION['flash_err']);
}

// Zpracování akcí nad košíkem (přidat / upravit / odebrat)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akce = (string)($_POST['akce'] ?? '');
    $idProduktu = (int)($_POST['id_produktu'] ?? 0);

    try {
        if ($akce === 'pridat' && $idProduktu > 0) {
            $mnozstvi = max(1, (int)($_POST['mnozstvi'] ?? 1));

            // Ověří existenci a dostupnost produktu na skladě
            $stmt = $db->prepare('SELECT nazev, pocet_skladem FROM produkty WHERE id_produktu = :id LIMIT 1');
            $stmt->execute([':id' => $idProduktu]);
            $produkt = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$produkt) {
                $_SESSION['flash_err'] = 'Vybrany produkt neexistuje.';
            } elseif ((int)$produkt['pocet_skladem'] <= 0) {
                $_SESSION['flash_err'] = 'Tento produkt je momentalne vyprodan.';
            } else {
                $skladem = (int)$produkt['pocet_skladem'];

                // Zastropuje množství podle aktuálního skladu
                $stmtCur = $db->prepare('SELECT mnozstvi FROM kosik WHERE id_uzivatele = :u AND id_produktu = :p');
                $stmtCur->execute([':u' => $idUzivatele, ':p' => $idProduktu]);
                $stavajici = (int)$stmtCur->fetchColumn();
                $noveMnozstvi = min($skladem, $stavajici + $mnozstvi);

                // UPSERT: vloží nový záznam nebo aktualizuje stávající množství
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

                $_SESSION['flash_ok'] = 'Polozka "' . (string)$produkt['nazev'] . '" byla pridana do kosiku.';
            }
        } elseif ($akce === 'upravit' && $idProduktu > 0) {
            $mnozstvi = (int)($_POST['mnozstvi'] ?? 0);

            if ($mnozstvi <= 0) {
                $stmt = $db->prepare('DELETE FROM kosik WHERE id_uzivatele = :u AND id_produktu = :p');
                $stmt->execute([':u' => $idUzivatele, ':p' => $idProduktu]);
                $_SESSION['flash_ok'] = 'Polozka byla odebrana z kosiku.';
            } else {
                $stmt = $db->prepare('SELECT pocet_skladem FROM produkty WHERE id_produktu = :id LIMIT 1');
                $stmt->execute([':id' => $idProduktu]);
                $skladem = (int)$stmt->fetchColumn();

                if ($skladem <= 0) {
                    $stmtDel = $db->prepare('DELETE FROM kosik WHERE id_uzivatele = :u AND id_produktu = :p');
                    $stmtDel->execute([':u' => $idUzivatele, ':p' => $idProduktu]);
                    $_SESSION['flash_err'] = 'Produkt je vyprodan a byl odebran z kosiku.';
                } else {
                    $noveMnozstvi = min($skladem, $mnozstvi);
                    $stmtUpd = $db->prepare('UPDATE kosik SET mnozstvi = :m WHERE id_uzivatele = :u AND id_produktu = :p');
                    $stmtUpd->execute([
                        ':m' => $noveMnozstvi,
                        ':u' => $idUzivatele,
                        ':p' => $idProduktu,
                    ]);
                    $_SESSION['flash_ok'] = 'Mnozstvi bylo upraveno na ' . $noveMnozstvi . ' ks.';
                }
            }
        } elseif ($akce === 'odebrat' && $idProduktu > 0) {
            $stmt = $db->prepare('DELETE FROM kosik WHERE id_uzivatele = :u AND id_produktu = :p');
            $stmt->execute([':u' => $idUzivatele, ':p' => $idProduktu]);
            $_SESSION['flash_ok'] = 'Polozka byla odebrana z kosiku.';
        }
    } catch (PDOException $e) {
        $_SESSION['flash_err'] = 'Chyba pri uprave kosiku: ' . $e->getMessage();
    }

    // Vzor PRG (Post/Redirect/Get) proti opakovanému odeslání přes F5
    header('Location: kosik.php');
    exit;
}

// Načte položky v košíku uživatele
$stmt = $db->prepare('
    SELECT
        k.id_produktu,
        k.mnozstvi,
        p.nazev,
        p.cena,
        p.pocet_skladem,
        p.obrazek
    FROM kosik k
    JOIN produkty p ON k.id_produktu = p.id_produktu
    WHERE k.id_uzivatele = :u
    ORDER BY p.nazev ASC
');
$stmt->execute([':u' => $idUzivatele]);
$polozky = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Celková cena v haléřích
$celkemHaleru = 0;
foreach ($polozky as $pol) {
    $celkemHaleru += (int)$pol['cena'] * (int)$pol['mnozstvi'];
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kosik | Cech dobrodruhu</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="uvod">
        <h2>Tvuj kosik</h2>

        <?php if ($zprava !== ''): ?>
            <div class="zprava-ok"><?= htmlspecialchars($zprava, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($chyba !== ''): ?>
            <div class="zprava-chyba"><?= htmlspecialchars($chyba, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($polozky)): ?>
            <p>Kosik je prazdny. <a href="obchod.php">Prejit do obchodu</a></p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>Produkt</th>
                        <th>Cena / ks</th>
                        <th>Mnozstvi</th>
                        <th>Mezisoucet</th>
                        <th>Akce</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($polozky as $pol): ?>
                        <?php
                        $cenaKs = (int)$pol['cena'];
                        $mnozstvi = (int)$pol['mnozstvi'];
                        $skladem = (int)$pol['pocet_skladem'];
                        $mezisoucet = $cenaKs * $mnozstvi;
                        ?>
                        <tr>
                            <td>
                                <a href="produkt.php?id=<?= (int)$pol['id_produktu'] ?>">
                                    <?= htmlspecialchars((string)$pol['nazev'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                                <?php if ($skladem < $mnozstvi): ?>
                                    <br><small class="zprava-chyba">Skladem uz jen <?= $skladem ?> ks</small>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format($cenaKs / 100, 2, ',', ' ') ?> Kc</td>
                            <td>
                                <form method="POST" action="kosik.php" style="display:inline-flex; gap:6px; align-items:center;">
                                    <input type="hidden" name="akce" value="upravit">
                                    <input type="hidden" name="id_produktu" value="<?= (int)$pol['id_produktu'] ?>">
                                    <input
                                        type="number"
                                        name="mnozstvi"
                                        value="<?= $mnozstvi ?>"
                                        min="0"
                                        max="<?= max(0, $skladem) ?>"
                                        style="width: 80px;"
                                    >
                                    <button type="submit">Ulozit</button>
                                </form>
                            </td>
                            <td><?= number_format($mezisoucet / 100, 2, ',', ' ') ?> Kc</td>
                            <td>
                                <form method="POST" action="kosik.php" style="display:inline;">
                                    <input type="hidden" name="akce" value="odebrat">
                                    <input type="hidden" name="id_produktu" value="<?= (int)$pol['id_produktu'] ?>">
                                    <button type="submit">Odebrat</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p style="margin-top: 16px;">
                <strong>Celkem: <?= number_format($celkemHaleru / 100, 2, ',', ' ') ?> Kc</strong>
            </p>

            <p>
                <a href="objednavka.php" class="btn">Pokracovat k objednavce</a>
                <a href="obchod.php" class="btn">Pokracovat v nakupu</a>
            </p>
        <?php endif; ?>
    </section>
</main>

<footer>
    <p>Cech dobrodruhu | Fantasy obchod</p>
</footer>
</body>
</html>
