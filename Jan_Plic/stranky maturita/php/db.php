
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

} catch (Throwable $e) {

    http_response_code(500);
    die('Chyba databáze: ' . $e->getMessage());

}

?>
