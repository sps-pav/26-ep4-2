
<?php

// Připojení k databázi SQLite

$databasePath = __DIR__ . '/../database/elegance.db';

try {
    $pdo = new PDO('sqlite:' . $databasePath);

    // Zapnutí chybových hlášení
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    // Zapnutí cizích klíčů
    $pdo->exec('PRAGMA foreign_keys = ON');

    // Kontrola, jestli už databáze obsahuje tabulky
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

        $pdo->exec($sql);
    }

} catch (PDOException $e) {
    die('Chyba databáze: ' . $e->getMessage());
}

?>
