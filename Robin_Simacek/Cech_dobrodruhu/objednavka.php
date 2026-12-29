<?php
// Zapne přísnou kontrolu typů v PHP (musí být úplně první příkaz v souboru, UTF-8 bez BOM)
declare(strict_types=1);

// Spustí session, pokud ještě není aktivní
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Načte připojení k SQLite databázi přes PDO
require_once __DIR__ . '/includes/db.php';

// Pojistka pro různé názvy proměnné/funkce pro PDO připojení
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

// Ověří, že je uživatel přihlášen (objednávky jsou vázané na konkrétní účet)
$idUzivatele = (int)($_SESSION['id_uzivatele'] ?? $_SESSION['user_id'] ?? 0);
if ($idUzivatele <= 0) {
    $_SESSION['flash_err'] = 'Pro vytvoření a zobrazení objednávek se nejprve přihlas.';
    header('Location: prihlaseni_form.php');
    exit;
}

// Číselník povolených stavů objednávky
$povoleneStavy = [
    'nova'          => 'Nová',
    'zpracovava_se' => 'Zpracovává se',
    'odeslana'      => 'Odeslaná',
    'dorucena'      => 'Doručená',
    'zrusena'       => 'Zrušená',
];

// Simulované možnosti dopravy
$moznostiDopravy = [
    'vydejna' => 'Výdejna cechu (0 Kč)',
    'kurýr'   => 'Kurýr po říši (zdarma – simulace)',
    'posta'   => 'Poštovní holub / balík (zdarma – simulace)',
];

// Simulované možnosti platby
$moznostiPlatby = [
    'dobirka' => 'Dobírka při převzetí (simulace)',
    'prevod'  => 'Bankovní převod (simulace)',
];

$zprava = '';
$chyba = '';

// Zjistí, zda tabulka objednavky má sloupec sklad_odecten
$objCols = $db->query('PRAGMA table_info(objednavky)')->fetchAll(PDO::FETCH_COLUMN, 1);
$maSkladOdecten = in_array('sklad_odecten', $objCols, true);

// Zpracování odeslaného formuláře pro vytvoření objednávky
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['akce'] ?? '') === 'vytvorit_objednavku') {
    $doprava = (string)($_POST['doprava'] ?? 'vydejna');
    $platba = (string)($_POST['platba'] ?? 'dobirka');

    // Bezpečný fallback na výchozí volbu při neplatné hodnotě
    if (!array_key_exists($doprava, $moznostiDopravy)) {
        $doprava = 'vydejna';
    }
    if (!array_key_exists($platba, $moznostiPlatby)) {
        $platba = 'dobirka';
    }

    try {
        // Zapne kontrolu cizích klíčů a zahájí atomickou transakci
        $db->exec('PRAGMA foreign_keys = ON');
        $db->beginTransaction();

        // Načte položky z košíku uživatele včetně aktuální ceny a skladu
        $stmtKosik = $db->prepare('
            SELECT
                k.id_produktu,
                k.mnozstvi,
                p.nazev,
                p.cena,
                p.pocet_skladem
            FROM kosik k
            JOIN produkty p ON p.id_produktu = k.id_produktu
            WHERE k.id_uzivatele = :id_uzivatele
            ORDER BY k.id_kosiku ASC
        ');
        $stmtKosik->execute([':id_uzivatele' => $idUzivatele]);
        $polozky = $stmtKosik->fetchAll(PDO::FETCH_ASSOC);

        if (empty($polozky)) {
            throw new RuntimeException('Košík je prázdný, objednávku nelze vytvořit.');
        }

        // Validace množství, skladu a výpočet celkové ceny v haléřích
        $celkovaCena = 0;
        foreach ($polozky as $polozka) {
            $mnozstvi = (int)$polozka['mnozstvi'];
            $cena = (int)$polozka['cena'];
            $skladem = (int)$polozka['pocet_skladem'];

            if ($mnozstvi <= 0) {
                throw new RuntimeException('Neplatné množství u položky ' . (string)$polozka['nazev'] . '.');
            }
            if ($skladem < $mnozstvi) {
                throw new RuntimeException(
                    'Nedostatek zboží skladem u položky „' . (string)$polozka['nazev'] . '“ (skladem ' . $skladem . ' ks, požadováno ' . $mnozstvi . ' ks).'
                );
            }

            $celkovaCena += $cena * $mnozstvi;
        }

        // Vloží hlavičku objednávky
        if ($maSkladOdecten) {
            $stmtObj = $db->prepare('
                INSERT INTO objednavky (id_uzivatele, celkova_cena, stav, datum, sklad_odecten)
                VALUES (:id_uzivatele, :celkova_cena, :stav, :datum, 1)
            ');
        } else {
            $stmtObj = $db->prepare('
                INSERT INTO objednavky (id_uzivatele, celkova_cena, stav, datum)
                VALUES (:id_uzivatele, :celkova_cena, :stav, :datum)
            ');
        }
        $stmtObj->execute([
            ':id_uzivatele' => $idUzivatele,
            ':celkova_cena' => $celkovaCena,
            ':stav'         => 'nova',
            ':datum'        => date('Y-m-d H:i:s'),
        ]);
        $idObjednavky = (int)$db->lastInsertId();

        // Připravené dotazy pro uložení položek s historickou cenou a atomický odečet skladu
        $stmtPolozka = $db->prepare('
            INSERT INTO polozky_objednavky (id_objednavky, id_produktu, mnozstvi, cena_v_dobe_objednavky)
            VALUES (:id_objednavky, :id_produktu, :mnozstvi, :cena_v_dobe_objednavky)
        ');
        $stmtSklad = $db->prepare('
            UPDATE produkty
            SET pocet_skladem = pocet_skladem - :mnozstvi
            WHERE id_produktu = :id_produktu AND pocet_skladem >= :mnozstvi
        ');

        foreach ($polozky as $polozka) {
            $pid = (int)$polozka['id_produktu'];
            $qty = (int)$polozka['mnozstvi'];

            $stmtSklad->execute([
                ':mnozstvi'    => $qty,
                ':id_produktu' => $pid,
            ]);
            if ($stmtSklad->rowCount() !== 1) {
                throw new RuntimeException('Nepodařilo se odečíst sklad u položky „' . (string)$polozka['nazev'] . '“.');
            }

            $stmtPolozka->execute([
                ':id_objednavky'          => $idObjednavky,
                ':id_produktu'            => $pid,
                ':mnozstvi'               => $qty,
                ':cena_v_dobe_objednavky' => (int)$polozka['cena'],
            ]);
        }

        // Vyprázdní košík uživatele a potvrdí transakci
        $stmtSmazKosik = $db->prepare('DELETE FROM kosik WHERE id_uzivatele = :id_uzivatele');
        $stmtSmazKosik->execute([':id_uzivatele' => $idUzivatele]);

        $db->commit();
        $zprava = 'Objednávka #' . $idObjednavky . ' byla vytvořena (' . $moznostiDopravy[$doprava] . ', ' . $moznostiPlatby[$platba] . ') a sklad byl odečten.';
    } catch (Throwable $e) {
        // Při chybě vrátí všechny změny zpět
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $chyba = $e->getMessage();
    }
}

// Načte aktuální košík pro rekapitulaci
$stmtKosikAktualni = $db->prepare('
    SELECT
        k.id_produktu,
        k.mnozstvi,
        p.nazev,
        p.cena,
        p.pocet_skladem
    FROM kosik k
    JOIN produkty p ON p.id_produktu = k.id_produktu
    WHERE k.id_uzivatele = :id_uzivatele
    ORDER BY k.id_kosiku ASC
');
$stmtKosikAktualni->execute([':id_uzivatele' => $idUzivatele]);
$kosikPolozky = $stmtKosikAktualni->fetchAll(PDO::FETCH_ASSOC);

// Spočítá mezisoučet v haléřích
$mezisoucet = 0;
foreach ($kosikPolozky as $pol) {
    $mezisoucet += (int)$pol['cena'] * (int)$pol['mnozstvi'];
}

// Načte historii objednávek přihlášeného uživatele
$selectObj = $maSkladOdecten
    ? 'SELECT id_objednavky, celkova_cena, stav, datum, sklad_odecten FROM objednavky WHERE id_uzivatele = :id_uzivatele ORDER BY id_objednavky DESC'
    : 'SELECT id_objednavky, celkova_cena, stav, datum, 0 AS sklad_odecten FROM objednavky WHERE id_uzivatele = :id_uzivatele ORDER BY id_objednavky DESC';
$stmtObjednavky = $db->prepare($selectObj);
$stmtObjednavky->execute([':id_uzivatele' => $idUzivatele]);
$objednavky = $stmtObjednavky->fetchAll(PDO::FETCH_ASSOC);

// Načte položky všech objednávek uživatele a seskupí je podle ID objednávky
$polozkyPodleObjednavky = [];
if (!empty($objednavky)) {
    $stmtPolObj = $db->prepare('
        SELECT
            po.id_objednavky,
            po.mnozstvi,
            po.cena_v_dobe_objednavky,
            p.nazev
        FROM polozky_objednavky po
        JOIN produkty p ON p.id_produktu = po.id_produktu
        WHERE po.id_objednavky IN (
            SELECT id_objednavky FROM objednavky WHERE id_uzivatele = :id_uzivatele
        )
        ORDER BY po.id_polozky ASC
    ');
    $stmtPolObj->execute([':id_uzivatele' => $idUzivatele]);
    foreach ($stmtPolObj->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $polozkyPodleObjednavky[(int)$row['id_objednavky']][] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Objednávka | Cech dobrodruhů</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="uvod">
        <h2>Dokončení objednávky</h2>

        <?php if ($zprava !== ''): ?>
            <div class="zprava-ok"><?= htmlspecialchars($zprava, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($chyba !== ''): ?>
            <div class="zprava-chyba"><?= htmlspecialchars($chyba, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($kosikPolozky)): ?>
            <p>Košík je prázdný. <a href="obchod.php">Přejít do obchodu</a></p>
        <?php else: ?>
            <!-- Rekapitulace položek v košíku -->
            <table>
                <thead>
                    <tr>
                        <th>Produkt</th>
                        <th>Množství</th>
                        <th>Skladem</th>
                        <th>Cena / ks</th>
                        <th>Mezisoučet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kosikPolozky as $pol): ?>
                        <?php
                        $qty = (int)$pol['mnozstvi'];
                        $skladem = (int)$pol['pocet_skladem'];
                        $radekCena = (int)$pol['cena'] * $qty;
                        ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$pol['nazev'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $qty ?> ks</td>
                            <td><?= $skladem ?> ks</td>
                            <td><?= number_format(((int)$pol['cena']) / 100, 2, ',', ' ') ?> Kč</td>
                            <td><?= number_format($radekCena / 100, 2, ',', ' ') ?> Kč</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <p><strong>Celkem:</strong> <?= number_format($mezisoucet / 100, 2, ',', ' ') ?> Kč</p>

            <!-- Formulář pro vytvoření objednávky -->
            <form method="POST" action="objednavka.php">
                <input type="hidden" name="akce" value="vytvorit_objednavku">

                <label for="doprava">Doprava:</label>
                <select id="doprava" name="doprava">
                    <?php foreach ($moznostiDopravy as $klic => $popis): ?>
                        <option value="<?= htmlspecialchars($klic, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($popis, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="platba">Platba (simulace):</label>
                <select id="platba" name="platba">
                    <?php foreach ($moznostiPlatby as $klic => $popis): ?>
                        <option value="<?= htmlspecialchars($klic, ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($popis, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit">Odeslat objednávku</button>
            </form>
        <?php endif; ?>
    </section>

    <!-- Historie objednávek uživatele -->
    <section class="uvod">
        <h3>Moje objednávky</h3>
        <?php if (empty($objednavky)): ?>
            <p>Zatím nemáte žádné objednávky.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Datum</th>
                        <th>Stav</th>
                        <th>Sklad</th>
                        <th>Položky</th>
                        <th>Celkem</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($objednavky as $obj): ?>
                        <?php
                        $idObj = (int)$obj['id_objednavky'];
                        $stavKod = (string)$obj['stav'];
                        $polObj = $polozkyPodleObjednavky[$idObj] ?? [];
                        ?>
                        <tr>
                            <td>#<?= $idObj ?></td>
                            <td><?= htmlspecialchars((string)$obj['datum'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($povoleneStavy[$stavKod] ?? $stavKod, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int)$obj['sklad_odecten'] === 1 ? 'Odečteno' : 'Neodečteno' ?></td>
                            <td>
                                <?php if (empty($polObj)): ?>
                                    -
                                <?php else: ?>
                                    <ul style="margin:0; padding-left:18px;">
                                        <?php foreach ($polObj as $item): ?>
                                            <li>
                                                <?= htmlspecialchars((string)$item['nazev'], ENT_QUOTES, 'UTF-8') ?>
                                                (<?= (int)$item['mnozstvi'] ?> ks × <?= number_format(((int)$item['cena_v_dobe_objednavky']) / 100, 2, ',', ' ') ?> Kč)
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </td>
                            <td><?= number_format(((int)$obj['celkova_cena']) / 100, 2, ',', ' ') ?> Kč</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>
</body>
</html>
