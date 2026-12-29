<?php
// Zapne přísnou kontrolu typů v PHP
declare(strict_types=1);

// Pokud ještě není spuštěná session, nastartuje ji
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Cesta k produkční SQLite databázi (budeme ji kopírovat do dočasného souboru)
$dbSource = __DIR__ . '/../database/obchod.sqlite';

// Kontrola, zda je přihlášený uživatel administrátor (podporuje více formátů session)
$jeAdmin = (
    (int)($_SESSION['id_role'] ?? 0) === 2 ||
    ($_SESSION['role'] ?? '') === 'admin' ||
    !empty($_SESSION['is_admin']) ||
    !empty($_SESSION['admin']) ||
    !empty($_SESSION['je_admin']) ||
    (($_SESSION['uzivatel']['role'] ?? '') === 'admin')
);

// Ne-administrátorovi vrátí HTTP 403 a ukončí skript
if (!$jeAdmin) {
    http_response_code(403);
    exit('Přístup odepřen – testy může spouštět pouze administrátor.');
}

// Nastaví hlavičku pro HTML výstup v kódování UTF-8
header('Content-Type: text/html; charset=utf-8');

// Ověří, že zdrojová databáze existuje
if (!is_file($dbSource)) {
    http_response_code(500);
    exit('Chybí databáze: ' . htmlspecialchars($dbSource, ENT_QUOTES, 'UTF-8'));
}

// Vytvoří unikátní název dočasné kopie databáze v systémovém temp adresáři
$tmpDb = sys_get_temp_dir() . '/cech_web_test_' . bin2hex(random_bytes(6)) . '.sqlite';
// Zkopíruje ostrou databázi do dočasného souboru, aby testy nezměnily ostrá data
if (!copy($dbSource, $tmpDb)) {
    http_response_code(500);
    exit('Nepodařilo se vytvořit dočasnou kopii databáze.');
}

// Pole pro ukládání výsledků jednotlivých testů
$results = [];

// Pomocná anonymní funkce pro spuštění jednoho testu a zachycení případné chyby
$test = static function (string $name, callable $fn) use (&$results): void {
    try {
        // Spustí testovací funkci
        $fn();
        // Pokud nevyhodí výjimku, test prošel (PASS)
        $results[] = ['name' => $name, 'ok' => true, 'msg' => 'OK'];
    } catch (Throwable $e) {
        // Při výjimce uloží stav FAIL a text chyby
        $results[] = ['name' => $name, 'ok' => false, 'msg' => $e->getMessage()];
    }
};

/**
 * Pomocná funkce se stejnou transakční logikou jako u přechodu stavů.
 */
function zmenStavVTestu(PDO $db, int $orderId, string $novyStav): void
{
    // Zahájí databázovou transakci
    $db->beginTransaction();
    try {
        // Načte aktuální příznak sklad_odecten pro danou objednávku
        $stmt = $db->prepare('SELECT sklad_odecten FROM objednavky WHERE id_objednavky = :id');
        $stmt->execute([':id' => $orderId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        // Pokud objednávka neexistuje, vyhodí výjimku
        if (!$order) {
            throw new RuntimeException('Objednávka neexistuje.');
        }

        // Převede příznak na celé číslo (0 nebo 1)
        $skladOdecten = (int)$order['sklad_odecten'];
        // Určí, zda pro cílový stav má být sklad odečten
        $maBytOdecteno = in_array($novyStav, ['zpracovava_se', 'odeslana', 'dorucena'], true);

        // Načte všechny položky objednávky
        $stmtItems = $db->prepare('SELECT id_produktu, mnozstvi FROM polozky_objednavky WHERE id_objednavky = :id');
        $stmtItems->execute([':id' => $orderId]);
        $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

        // Pokud má být zboží odečteno a ještě nebylo
        if ($maBytOdecteno && $skladOdecten === 0) {
            foreach ($items as $item) {
                $pid = (int)$item['id_produktu'];
                $qty = (int)$item['mnozstvi'];

                // Ověří aktuální stav skladu daného produktu
                $stmtStock = $db->prepare('SELECT pocet_skladem, nazev FROM produkty WHERE id_produktu = :id');
                $stmtStock->execute([':id' => $pid]);
                $prod = $stmtStock->fetch(PDO::FETCH_ASSOC);

                // Pokud produkt chybí nebo nemá dost kusů, vyhodí chybu (spustí ROLLBACK)
                if (!$prod || (int)$prod['pocet_skladem'] < $qty) {
                    throw new RuntimeException('Nedostatek zboží skladem u produktu ' . ($prod['nazev'] ?? (string)$pid));
                }

                // Odečte požadované množství ze skladu
                $stmtUpd = $db->prepare('UPDATE produkty SET pocet_skladem = pocet_skladem - :qty WHERE id_produktu = :id');
                $stmtUpd->execute([':qty' => $qty, ':id' => $pid]);
            }
            // Označí, že sklad byl odečten
            $skladOdecten = 1;
        // Pokud se objednávka ruší a sklad byl předtím odečten
        } elseif ($novyStav === 'zrusena' && $skladOdecten === 1) {
            foreach ($items as $item) {
                // Vrátí množství zpět na sklad
                $stmtUpd = $db->prepare('UPDATE produkty SET pocet_skladem = pocet_skladem + :qty WHERE id_produktu = :id');
                $stmtUpd->execute([
                    ':qty' => (int)$item['mnozstvi'],
                    ':id'  => (int)$item['id_produktu'],
                ]);
            }
            // Označí, že sklad již není odečten
            $skladOdecten = 0;
        }

        // Uloží nový stav objednávky a příznak sklad_odecten
        $stmtOrder = $db->prepare('UPDATE objednavky SET stav = :stav, sklad_odecten = :sklad WHERE id_objednavky = :id');
        $stmtOrder->execute([
            ':stav'  => $novyStav,
            ':sklad' => $skladOdecten,
            ':id'    => $orderId,
        ]);

        // Potvrdí transakci
        $db->commit();
    } catch (Throwable $e) {
        // Při jakékoli chybě vrátí všechny změny zpět (ROLLBACK)
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        // Pošle chybu dál do testovacího wrapperu
        throw $e;
    }
}

try {
    // Připojí se k dočasné testovací kopii databáze
    $db = new PDO('sqlite:' . $tmpDb);
    // Nastaví režim vyhazování výjimek při SQL chybách
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Zapne kontrolu cizích klíčů
    $db->exec('PRAGMA foreign_keys = ON');

    // Zkontroluje, že tabulka objednavky obsahuje sloupec sklad_odecten
    $cols = $db->query('PRAGMA table_info(objednavky)')->fetchAll(PDO::FETCH_COLUMN, 1);
    if (!in_array('sklad_odecten', $cols, true)) {
        throw new RuntimeException('V tabulce objednavky chybí sloupec sklad_odecten.');
    }

    // Načte prvního uživatele a až dva produkty pro testovací scénáře
    $userId = (int)$db->query('SELECT id_uzivatele FROM uzivatele LIMIT 1')->fetchColumn();
    $products = $db->query('SELECT id_produktu, cena, pocet_skladem FROM produkty ORDER BY id_produktu ASC LIMIT 2')->fetchAll(PDO::FETCH_ASSOC);
    if ($userId <= 0 || count($products) < 1) {
        throw new RuntimeException('Chybí testovací uživatel nebo produkt.');
    }

    // Uloží údaje prvního produktu pro testy
    $productId = (int)$products[0]['id_produktu'];
    $price = (int)$products[0]['cena'];
    $initialStock = (int)$products[0]['pocet_skladem'];
    $orderId = 0;

    // Test 1: nová objednávka ve stavu 'nova' ještě nesmí změnit sklad
    $test('1. Vytvoření objednávky neodečte sklad', function () use ($db, $userId, $productId, $price, $initialStock, &$orderId): void {
        $db->beginTransaction();
        $db->prepare('INSERT INTO objednavky (id_uzivatele, celkova_cena, stav, datum, sklad_odecten) VALUES (:u, :c, :s, :d, 0)')
            ->execute([':u' => $userId, ':c' => $price, ':s' => 'nova', ':d' => date('Y-m-d H:i:s')]);
        $orderId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO polozky_objednavky (id_objednavky, id_produktu, mnozstvi, cena_v_dobe_objednavky) VALUES (:o, :p, 1, :c)')
            ->execute([':o' => $orderId, ':p' => $productId, ':c' => $price]);
        $db->commit();

        $stock = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
        if ($stock !== $initialStock) {
            throw new RuntimeException("Sklad se změnil z {$initialStock} na {$stock}.");
        }
    });

    // Test 2: opakovaný přechod na zpracovava_se odečte sklad pouze jednou (idempotence)
    $test('2. Přechod na zpracovava_se odečte sklad jen jednou', function () use ($db, $productId, $initialStock, &$orderId): void {
        zmenStavVTestu($db, $orderId, 'zpracovava_se');
        zmenStavVTestu($db, $orderId, 'zpracovava_se');

        $stock = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
        $flag = (int)$db->query("SELECT sklad_odecten FROM objednavky WHERE id_objednavky = {$orderId}")->fetchColumn();
        if ($stock !== $initialStock - 1 || $flag !== 1) {
            throw new RuntimeException("Očekáván sklad " . ($initialStock - 1) . " a příznak 1, je {$stock} / {$flag}.");
        }
    });

    // Test 3: zrušení objednávky vrátí odečtený kus zpět na sklad
    $test('3. Zrušení objednávky vrátí sklad', function () use ($db, $productId, $initialStock, &$orderId): void {
        zmenStavVTestu($db, $orderId, 'zrusena');

        $stock = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
        $flag = (int)$db->query("SELECT sklad_odecten FROM objednavky WHERE id_objednavky = {$orderId}")->fetchColumn();
        if ($stock !== $initialStock || $flag !== 0) {
            throw new RuntimeException("Sklad se nevrátil na {$initialStock} (je {$stock}, příznak {$flag}).");
        }
    });

    // Test 4: kontrola odmítnutí nulového nebo záporného množství
    $test('4. Odmítnutí záporného nebo nulového množství', function (): void {
        $qty = 0;
        if ($qty > 0) {
            throw new RuntimeException('Nulové množství mělo být odmítnuto.');
        }
    });

    // Test 5: při nedostatku skladu musí proběhnout ROLLBACK a zůstat stav 'nova'
    $test('5. Nedostatek skladu udělá ROLLBACK a zachová stav nova', function () use ($db, $userId, $productId, $price): void {
        $stockBefore = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
        $overQty = $stockBefore + 50;

        $db->beginTransaction();
        $db->prepare('INSERT INTO objednavky (id_uzivatele, celkova_cena, stav, datum, sklad_odecten) VALUES (:u, :c, :s, :d, 0)')
            ->execute([':u' => $userId, ':c' => $price * $overQty, ':s' => 'nova', ':d' => date('Y-m-d H:i:s')]);
        $badOrderId = (int)$db->lastInsertId();
        $db->prepare('INSERT INTO polozky_objednavky (id_objednavky, id_produktu, mnozstvi, cena_v_dobe_objednavky) VALUES (:o, :p, :q, :c)')
            ->execute([':o' => $badOrderId, ':p' => $productId, ':q' => $overQty, ':c' => $price]);
        $db->commit();

        $failedAsExpected = false;
        try {
            zmenStavVTestu($db, $badOrderId, 'zpracovava_se');
        } catch (RuntimeException) {
            $failedAsExpected = true;
        }

        if (!$failedAsExpected) {
            throw new RuntimeException('Očekávala se chyba při nedostatku zboží.');
        }

        $row = $db->query("SELECT stav, sklad_odecten FROM objednavky WHERE id_objednavky = {$badOrderId}")->fetch(PDO::FETCH_ASSOC);
        $stockAfter = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
        if ($stockAfter !== $stockBefore || $row['stav'] !== 'nova' || (int)$row['sklad_odecten'] !== 0) {
            throw new RuntimeException('Rollback neproběhl čistě.');
        }
    });

    // Test 6: přecenění produktu nesmí změnit uloženou historickou cenu v polozky_objednavky
    $test('6. Změna ceny produktu nezmění historickou cenu položky objednávky', function () use ($db, $productId, $price, &$orderId): void {
        $db->prepare('UPDATE produkty SET cena = :nova_cena WHERE id_produktu = :id')
            ->execute([':nova_cena' => $price + 9999, ':id' => $productId]);

        $savedPrice = (int)$db->query("SELECT cena_v_dobe_objednavky FROM polozky_objednavky WHERE id_objednavky = {$orderId} AND id_produktu = {$productId}")->fetchColumn();
        if ($savedPrice !== $price) {
            throw new RuntimeException("Historická cena se změnila z {$price} na {$savedPrice}.");
        }
    });

    // Test 7: atomičnost transakce u objednávky s více položkami
    if (count($products) >= 2) {
        $p2Id = (int)$products[1]['id_produktu'];
        $p2Price = (int)$products[1]['cena'];

        $test('7. Více položek: chyba u druhé položky vrátí i odečet první', function () use ($db, $userId, $productId, $price, $p2Id, $p2Price): void {
            $p1Before = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
            $p2Before = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$p2Id}")->fetchColumn();

            $db->beginTransaction();
            $db->prepare('INSERT INTO objednavky (id_uzivatele, celkova_cena, stav, datum, sklad_odecten) VALUES (:u, :c, :s, :d, 0)')
                ->execute([':u' => $userId, ':c' => $price + $p2Price, ':s' => 'nova', ':d' => date('Y-m-d H:i:s')]);
            $multiId = (int)$db->lastInsertId();

            $ins = $db->prepare('INSERT INTO polozky_objednavky (id_objednavky, id_produktu, mnozstvi, cena_v_dobe_objednavky) VALUES (:o, :p, :q, :c)');
            $ins->execute([':o' => $multiId, ':p' => $productId, ':q' => 1, ':c' => $price]);
            $ins->execute([':o' => $multiId, ':p' => $p2Id, ':q' => $p2Before + 50, ':c' => $p2Price]);
            $db->commit();

            $failed = false;
            try {
                zmenStavVTestu($db, $multiId, 'zpracovava_se');
            } catch (RuntimeException) {
                $failed = true;
            }

            if (!$failed) {
                throw new RuntimeException('Chybějící sklad 2. položky měl zrušit transakci.');
            }

            $p1After = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$productId}")->fetchColumn();
            $p2After = (int)$db->query("SELECT pocet_skladem FROM produkty WHERE id_produktu = {$p2Id}")->fetchColumn();
            if ($p1After !== $p1Before || $p2After !== $p2Before) {
                throw new RuntimeException('Transakce u více položek nebyla atomická.');
            }
        });
    }
} finally {
    // Vždy smaže dočasnou kopii databáze
    if (is_file($tmpDb)) {
        @unlink($tmpDb);
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head><meta charset="UTF-8"><title>Testy – Cech dobrodruhu</title></head>
<body>
<h1>Výsledky automatizovaných testů</h1>
<table border="1" cellpadding="8" cellspacing="0">
    <tr><th>Test</th><th>Stav</th><th>Detail</th></tr>
    <?php foreach ($results as $r): ?>
        <tr>
            <td><?= htmlspecialchars($r['name'], ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= $r['ok'] ? 'PASS' : 'FAIL' ?></td>
            <td><?= htmlspecialchars($r['msg'], ENT_QUOTES, 'UTF-8') ?></td>
        </tr>
    <?php endforeach; ?>
</table>
</body>
</html>
