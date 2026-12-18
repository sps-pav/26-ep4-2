-- Cech dobrodruhu - sladene SQLite schema (7 tabulek)
-- Ceny jsou v halerich: 499 Kc = 49900

PRAGMA foreign_keys = ON;

-- 1. Role (zakaznik, admin) - nova 7. tabulka
CREATE TABLE IF NOT EXISTS role (
    id_role INTEGER PRIMARY KEY,
    nazev TEXT NOT NULL UNIQUE
);

-- 2. Uzivatele
CREATE TABLE IF NOT EXISTS uzivatele (
    id_uzivatele INTEGER PRIMARY KEY,
    id_role INTEGER NOT NULL DEFAULT 1,
    jmeno TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    heslo_hash TEXT NOT NULL,
    FOREIGN KEY (id_role) REFERENCES role(id_role)
        ON DELETE RESTRICT
);

-- 3. Kategorie
CREATE TABLE IF NOT EXISTS kategorie (
    id_kategorie INTEGER PRIMARY KEY,
    nazev TEXT NOT NULL UNIQUE,
    popis TEXT
);

-- 4. Produkty
CREATE TABLE IF NOT EXISTS produkty (
    id_produktu INTEGER PRIMARY KEY,
    id_kategorie INTEGER NOT NULL,
    nazev TEXT NOT NULL,
    popis TEXT,
    cena INTEGER NOT NULL CHECK (cena >= 0),
    obrazek TEXT,
    pocet_skladem INTEGER NOT NULL DEFAULT 0 CHECK (pocet_skladem >= 0),
    FOREIGN KEY (id_kategorie) REFERENCES kategorie(id_kategorie)
        ON DELETE RESTRICT
);

-- 5. Kosik (M:N vazebni tabulka mezi uzivatele a produkty s atributem mnozstvi)
CREATE TABLE IF NOT EXISTS kosik (
    id_kosiku INTEGER PRIMARY KEY,
    id_uzivatele INTEGER NOT NULL,
    id_produktu INTEGER NOT NULL,
    mnozstvi INTEGER NOT NULL DEFAULT 1 CHECK (mnozstvi > 0),
    UNIQUE (id_uzivatele, id_produktu),
    FOREIGN KEY (id_uzivatele) REFERENCES uzivatele(id_uzivatele)
        ON DELETE CASCADE,
    FOREIGN KEY (id_produktu) REFERENCES produkty(id_produktu)
        ON DELETE CASCADE
);

-- 6. Objednavky (1:N od uzivatele)
CREATE TABLE IF NOT EXISTS objednavky (
    id_objednavky INTEGER PRIMARY KEY,
    id_uzivatele INTEGER NOT NULL,
    datum TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    celkova_cena INTEGER NOT NULL DEFAULT 0 CHECK (celkova_cena >= 0),
    stav TEXT NOT NULL DEFAULT 'nova'
        CHECK (stav IN ('nova', 'zpracovava_se', 'odeslana', 'dorucena', 'zrusena')),
    FOREIGN KEY (id_uzivatele) REFERENCES uzivatele(id_uzivatele)
        ON DELETE RESTRICT
);

-- 7. Polozky objednavky (M:N vazebni tabulka s mnozstvim a cenou v dobe nakupu)
CREATE TABLE IF NOT EXISTS polozky_objednavky (
    id_polozky INTEGER PRIMARY KEY,
    id_objednavky INTEGER NOT NULL,
    id_produktu INTEGER NOT NULL,
    mnozstvi INTEGER NOT NULL CHECK (mnozstvi > 0),
    cena_v_dobe_objednavky INTEGER NOT NULL CHECK (cena_v_dobe_objednavky >= 0),
    FOREIGN KEY (id_objednavky) REFERENCES objednavky(id_objednavky)
        ON DELETE CASCADE,
    FOREIGN KEY (id_produktu) REFERENCES produkty(id_produktu)
        ON DELETE RESTRICT
);

-- Vlastni INDEX: zrychli filtrovani katalogu podle kategorie a nazvu
CREATE INDEX IF NOT EXISTS idx_produkty_kategorie_nazev
    ON produkty (id_kategorie, nazev);

-- VIEW: prehled objednavek s jmenem zakaznika a vypoctenou celkovou cenou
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

-- Zakladni data pro role (nutne pro registraci a administraci)
INSERT OR IGNORE INTO role (id_role, nazev) VALUES (1, 'zakaznik');
INSERT OR IGNORE INTO role (id_role, nazev) VALUES (2, 'admin');
