PRAGMA foreign_keys = ON;

-- Clean the database
DROP VIEW IF EXISTS v_nejprodavanejsi_karty;

DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS obsah_decku;
DROP TABLE IF EXISTS polozka_objednavky;
DROP TABLE IF EXISTS objednavka;
DROP TABLE IF EXISTS herni_deck;
DROP TABLE IF EXISTS produkt;
DROP TABLE IF EXISTS kategorie;
DROP TABLE IF EXISTS uzivatel;


-- Users
CREATE TABLE uzivatel (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    jmeno           TEXT NOT NULL,
    email           TEXT NOT NULL UNIQUE,
    heslo_hash      TEXT NOT NULL,
    role            TEXT DEFAULT 'zakaznik',
    datum_registrace DATETIME DEFAULT CURRENT_TIMESTAMP
);


-- Product categories
CREATE TABLE kategorie (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    nazev   TEXT NOT NULL
);


-- Products
CREATE TABLE produkt (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    nazev           TEXT NOT NULL,
    cena            REAL NOT NULL,
    kusu_skladem    INTEGER DEFAULT 0,
    popis           TEXT,
    obrazek_url     TEXT,
    id_kategorie    INTEGER NOT NULL,

    CONSTRAINT fk_produkt_kategorie
        FOREIGN KEY (id_kategorie)
        REFERENCES kategorie(id)
        ON DELETE RESTRICT
);


-- Game decks
CREATE TABLE herni_deck (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nazev       TEXT NOT NULL,
    obtiznost   TEXT,
    popis       TEXT
);


-- Orders
CREATE TABLE objednavka (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    id_uzivatele    INTEGER NOT NULL,
    celkova_cena    REAL NOT NULL,
    stav            TEXT DEFAULT 'nova',
    datum_vytvoreni DATETIME DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_objednavka_uzivatel
        FOREIGN KEY (id_uzivatele)
        REFERENCES uzivatel(id)
        ON DELETE CASCADE
);


-- Products included in orders
CREATE TABLE polozka_objednavky (
    id_objednavky          INTEGER NOT NULL,
    id_produktu            INTEGER NOT NULL,
    mnozstvi               INTEGER NOT NULL,
    cena_v_dobe_nakupu     REAL NOT NULL,

    PRIMARY KEY (id_objednavky, id_produktu),

    CONSTRAINT fk_polozka_objednavka
        FOREIGN KEY (id_objednavky)
        REFERENCES objednavka(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_polozka_produkt
        FOREIGN KEY (id_produktu)
        REFERENCES produkt(id)
        ON DELETE RESTRICT
);


-- Many-to-many relationship: decks and products
CREATE TABLE obsah_decku (
    id_decku       INTEGER NOT NULL,
    id_produktu    INTEGER NOT NULL,
    pocet_kopii    INTEGER DEFAULT 1,

    PRIMARY KEY (id_decku, id_produktu),

    CONSTRAINT fk_obsah_decku
        FOREIGN KEY (id_decku)
        REFERENCES herni_deck(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_obsah_produkt
        FOREIGN KEY (id_produktu)
        REFERENCES produkt(id)
        ON DELETE CASCADE
);


-- Many-to-many relationship: users and products
CREATE TABLE wishlist (
    id_uzivatele   INTEGER NOT NULL,
    id_produktu    INTEGER NOT NULL,
    datum_pridani  DATETIME DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (id_uzivatele, id_produktu),

    CONSTRAINT fk_wishlist_uzivatel
        FOREIGN KEY (id_uzivatele)
        REFERENCES uzivatel(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_wishlist_produkt
        FOREIGN KEY (id_produktu)
        REFERENCES produkt(id)
        ON DELETE CASCADE
);


-- Performance indexes
CREATE INDEX idx_produkt_podle_nazvu
    ON produkt(nazev);

CREATE INDEX idx_objednavky_podle_uzivatele
    ON objednavka(id_uzivatele);


-- Most frequently sold products
CREATE VIEW v_nejprodavanejsi_karty AS
SELECT
    produkt.id,
    produkt.nazev,
    SUM(polozka_objednavky.mnozstvi) AS celkem_prodano
FROM polozka_objednavky
INNER JOIN produkt
    ON produkt.id = polozka_objednavky.id_produktu
GROUP BY
    produkt.id,
    produkt.nazev
ORDER BY
    celkem_prodano DESC;
