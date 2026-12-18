<?php
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/includes/db.php';


ini_set('display_errors', '1');
error_reporting(E_ALL);

require_once __DIR__ . '/includes/db.php';

$sql = "
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS role (
    id_role INTEGER PRIMARY KEY,
    nazev TEXT NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS uzivatele (
    id_uzivatele INTEGER PRIMARY KEY,
    id_role INTEGER NOT NULL DEFAULT 1,
    jmeno TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    heslo_hash TEXT NOT NULL,
    FOREIGN KEY (id_role) REFERENCES role(id_role) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS kategorie (
    id_kategorie INTEGER PRIMARY KEY,
    nazev TEXT NOT NULL UNIQUE,
    popis TEXT
);

CREATE TABLE IF NOT EXISTS produkty (
    id_produktu INTEGER PRIMARY KEY,
    id_kategorie INTEGER NOT NULL,
    nazev TEXT NOT NULL,
    popis TEXT,
    cena INTEGER NOT NULL CHECK (cena >= 0),
    obrazek TEXT,
    pocet_skladem INTEGER NOT NULL DEFAULT 0 CHECK (pocet_skladem >= 0),
    FOREIGN KEY (id_kategorie) REFERENCES kategorie(id_kategorie) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS kosik (
    id_kosiku INTEGER PRIMARY KEY,
    id_uzivatele INTEGER NOT NULL,
    id_produktu INTEGER NOT NULL,
    mnozstvi INTEGER NOT NULL DEFAULT 1 CHECK (mnozstvi > 0),
    UNIQUE (id_uzivatele, id_produktu),
    FOREIGN KEY (id_uzivatele) REFERENCES uzivatele(id_uzivatele) ON DELETE CASCADE,
    FOREIGN KEY (id_produktu) REFERENCES produkty(id_produktu) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS objednavky (
    id_objednavky INTEGER PRIMARY KEY,
    id_uzivatele INTEGER NOT NULL,
    datum TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    celkova_cena INTEGER NOT NULL DEFAULT 0 CHECK (celkova_cena >= 0),
    stav TEXT NOT NULL DEFAULT 'nova' CHECK (stav IN ('nova', 'zpracovava_se', 'odeslana', 'dorucena', 'zrusena')),
    FOREIGN KEY (id_uzivatele) REFERENCES uzivatele(id_uzivatele) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS polozky_objednavky (
    id_polozky INTEGER PRIMARY KEY,
    id_objednavky INTEGER NOT NULL,
    id_produktu INTEGER NOT NULL,
    mnozstvi INTEGER NOT NULL CHECK (mnozstvi > 0),
    cena_v_dobe_objednavky INTEGER NOT NULL CHECK (cena_v_dobe_objednavky >= 0),
    FOREIGN KEY (id_objednavky) REFERENCES objednavky(id_objednavky) ON DELETE CASCADE,
    FOREIGN KEY (id_produktu) REFERENCES produkty(id_produktu) ON DELETE RESTRICT
);

CREATE INDEX IF NOT EXISTS idx_produkty_kategorie_nazev ON produkty (id_kategorie, nazev);

CREATE VIEW IF NOT EXISTS v_prehled_objednavek AS
SELECT
    o.id_objednavky,
    u.jmeno AS zakaznik,
    u.email,
    o.datum,
    o.stav,
    COALESCE(SUM(po.mnozstvi * po.cena_v_dobe_objednavky), 0) AS vypoctena_cena
FROM objednavky o
JOIN uzivatele u ON o.id_uzivatele = u.id_uzivatele
LEFT JOIN polozky_objednavky po ON o.id_objednavky = po.id_objednavky
GROUP BY o.id_objednavky, u.jmeno, u.email, o.datum, o.stav;

INSERT OR IGNORE INTO role (id_role, nazev) VALUES (1, 'zakaznik');
INSERT OR IGNORE INTO role (id_role, nazev) VALUES (2, 'admin');
";

$db->exec($sql);

$tables = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name")
             ->fetchAll(PDO::FETCH_COLUMN);

echo '<h2>Hotovo!</h2>';
echo '<p>Cesta k DB: <code>' . htmlspecialchars($dbPath) . '</code></p>';
echo '<p>Tabulky v DB: <strong>' . htmlspecialchars(implode(', ', $tables)) . '</strong></p>';
