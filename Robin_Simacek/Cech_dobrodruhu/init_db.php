<?php
// Pomocný skript pro inicializaci SQLite databáze ze schema.sql a seed.sql
require_once __DIR__ . '/includes/db.php';

$schemaFile = __DIR__ . '/database/schema.sql';
$seedFile   = __DIR__ . '/database/seed.sql';

if (!file_exists($schemaFile) || !file_exists($seedFile)) {
    die('Chybí database/schema.sql nebo database/seed.sql.');
}

try {
    // Spustí DDL schéma a následně vzorová data
    $db->exec(file_get_contents($schemaFile));
    $db->exec(file_get_contents($seedFile));
    echo '<h2>Databáze byla úspěšně inicializována!</h2>';
    echo '<p>Tabulky jsou vytvořené a vzorová data vložená.</p>';
    echo '<p><a href="index.php">Přejít na web</a></p>';
} catch (PDOException $e) {
    echo '<h2>Chyba při inicializaci databáze</h2>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
}
