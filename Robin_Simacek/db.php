<?php
// Seznam možných umístění SQLite databáze vzhledem ke složce includes/
$mozneCesty = [
    __DIR__ . '/../database/obchod.sqlite',
    __DIR__ . '/../database/cech.sqlite',
    __DIR__ . '/../db/obchod.sqlite',
    __DIR__ . '/../obchod.sqlite',
    __DIR__ . '/../database.sqlite',
];

// Najde první existující databázový soubor
$dbPath = null;
foreach ($mozneCesty as $cesta) {
    if (is_file($cesta)) {
        $dbPath = $cesta;
        break;
    }
}

// Pokud žádná z cest neexistuje, vypíše diagnostiku a ukončí skript s HTTP 500
if ($dbPath === null) {
    $nalezena = glob(__DIR__ . '/../*.sqlite') ?: [];
    $vDatabase = glob(__DIR__ . '/../database/*.sqlite') ?: [];
    $vse = array_merge($nalezena, $vDatabase);

    http_response_code(500);
    $detail = empty($vse)
        ? 'Nenalezen žádný .sqlite soubor.'
        : 'Nalezené soubory: ' . implode(', ', $vse);
    exit('Chyba DB: nenalezen databázový soubor. ' . $detail);
}

// Vytvoří PDO připojení k nalezené SQLite databázi
$db = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Chyby vyhazují výjimky
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // Řádky se vrací jako asociativní pole
    PDO::ATTR_EMULATE_PREPARES   => false,                  // Používá nativní prepared statements
]);

// Zapne vynucování cizích klíčů (v SQLite je ve výchozím stavu vypnuté)
$db->exec('PRAGMA foreign_keys = ON;');
