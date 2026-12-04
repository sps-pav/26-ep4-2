-- Cech dobrodruhu - zjednoduseny navrh databaze pro SQLite
-- Tento navrh odpovida sestitabulkovemu ER diagramu.
-- Ceny jsou ulozene v halerich: 499 Kc = 49900.

PRAGMA foreign_keys = ON;

-- 1. Uzivatele
CREATE TABLE IF NOT EXISTS uzivatele (
    id_uzivatele INTEGER PRIMARY KEY,
    jmeno TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE,
    heslo_hash TEXT NOT NULL
);

-- 2. Kategorie
CREATE TABLE IF NOT EXISTS kategorie (
    id_kategorie INTEGER PRIMARY KEY,
    nazev TEXT NOT NULL UNIQUE,
    popis TEXT
);

-- 3. Produkty
-- Kazdy produkt patri do jedne kategorie.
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

-- 4. Kosik
-- id_kosiku identifikuje jeden radek (jeden produkt) v kosiku uzivatele.
-- UNIQUE zabrani tomu, aby mel uzivatel stejny produkt v kosiku vicekrat.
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

-- 5. Objednavky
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

-- 6. Polozky objednavky
-- Cena se uklada v okamziku nakupu, aby zustala zachovana historie.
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

-- Objednavka a jeji polozky se budou v PHP ukladat v jedne transakci.
