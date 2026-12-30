<?php

$databasePath = __DIR__ . '/../database/elegance.db';

try {

    $pdo = new PDO('sqlite:' . $databasePath);

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $pdo->exec('PRAGMA foreign_keys = ON');

    // Kontrola existence tabulek
    $check = $pdo->query("
        SELECT name
        FROM sqlite_master
        WHERE type = 'table'
        AND name = 'categories'
    ");

    // Pokud tabulky neexistují, vytvoří se podle SQL souboru
    if (!$check->fetch()) {

        $sql = file_get_contents(
            __DIR__ . '/../database/database.sql'
        );

        if ($sql === false) {
            throw new Exception('Nepodařilo se načíst SQL soubor.');
        }

        $pdo->exec($sql);
    }

    // Doplnění sloupců pro filtrování doplňků.
    $productColumns = $pdo->query("PRAGMA table_info(products)")->fetchAll(PDO::FETCH_ASSOC);
    $columnNames = array_column($productColumns, 'name');

    if (!in_array('accessory_type', $columnNames, true)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN accessory_type TEXT");
    }

    if (!in_array('color', $columnNames, true)) {
        $pdo->exec("ALTER TABLE products ADD COLUMN color TEXT");
    }

    // Ukázkové produkty doplňků
    $accessoryProducts = [
        ['Černá kabelka 1', 'Elegantní černá kabelka pro slavnostní večery.', 1490, 'kabelky', 'cerna'],
        ['Bílá kabelka 2', 'Světlá kabelka s jemným elegantním provedením.', 1590, 'kabelky', 'bila'],
        ['Modrá kabelka 3', 'Stylová kabelka výrazné modré barvy.', 1690, 'kabelky', 'modra'],
        ['Zlaté náušnice 1', 'Nadčasové zlaté náušnice pro společenské příležitosti.', 790, 'sperky', 'zlata'],
        ['Stříbrný náramek 2', 'Elegantní stříbrný náramek s decentním leskem.', 890, 'sperky', 'stribrna'],
        ['Bílé perlové náušnice 3', 'Perlové náušnice vhodné k plesovým šatům.', 990, 'sperky', 'bila'],
        ['Černé hodinky 1', 'Pánské hodinky s černým ciferníkem.', 2490, 'hodinky', 'cerna'],
        ['Stříbrné hodinky 2', 'Klasické stříbrné hodinky pro společenské události.', 2790, 'hodinky', 'stribrna'],
        ['Modré hodinky 3', 'Moderní hodinky s modrým ciferníkem.', 2690, 'hodinky', 'modra'],
        ['Černá kravata 1', 'Elegantní černá kravata pro formální příležitosti.', 590, 'kravaty', 'cerna'],
        ['Modrá kravata 2', 'Sytě modrá kravata vhodná k šedému i tmavému obleku.', 690, 'kravaty', 'modra'],
        ['Bílá kravata 3', 'Bílá společenská kravata pro výjimečné události.', 720, 'kravaty', 'bila'],
        ['Černý motýlek 1', 'Klasický černý motýlek ke společenskému obleku.', 490, 'motylky', 'cerna'],
        ['Modrý motýlek 2', 'Modrý motýlek s jemnou elegantní strukturou.', 590, 'motylky', 'modra'],
        ['Bílý motýlek 3', 'Svatební bílý motýlek pro slavnostní příležitost.', 590, 'motylky', 'bila'],
        ['Černý pás 1', 'Černý kožený pásek s moderní přezkou.', 890, 'pasky', 'cerna'],
        ['Hnědý pás 2', 'Hnědý kožený pásek vhodný ke společenskému oblečení.', 990, 'pasky', 'hneda'],
        ['Bílý pás 3', 'Světlý pásek s minimalistickým designem.', 790, 'pasky', 'bila'],
    ];

    $checkProduct = $pdo->prepare("SELECT id FROM products WHERE name = :name");
    $insertProduct = $pdo->prepare("
        INSERT INTO products (category_id, name, description, price, accessory_type, color)
        VALUES (4, :name, :description, :price, :accessory_type, :color)
    ");

    foreach ($accessoryProducts as $product) {
        $checkProduct->execute([':name' => $product[0]]);

        if (!$checkProduct->fetch()) {
            $insertProduct->execute([
                ':name' => $product[0],
                ':description' => $product[1],
                ':price' => $product[2],
                ':accessory_type' => $product[3],
                ':color' => $product[4],
            ]);
        }
    }
} catch (Throwable $e) {

    http_response_code(500);
    die('Chyba databáze: ' . $e->getMessage());

}

?>
