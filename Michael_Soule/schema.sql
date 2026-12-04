-- ==========================================================
-- DATABÁZOVÉ SCHÉMA PRO PROJEKT: AUTOBAR (1. kontrolní bod)
-- ==========================================================

-- 1. Tabulka uživatelů (zákazníci a administrátoři)
CREATE TABLE uzivatele (
    id INT AUTO_INCREMENT PRIMARY KEY,
    jmeno VARCHAR(50) NOT NULL,
    prijmeni VARCHAR(50) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    telefon VARCHAR(20) NOT NULL,
    heslo_hash VARCHAR(255) NOT NULL,
    role ENUM('zakaznik', 'admin') NOT NULL DEFAULT 'zakaznik',
    vytvoreno TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Číselník značek vozidel
CREATE TABLE znacky (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nazev VARCHAR(50) NOT NULL UNIQUE
);

-- 3. Číselník typů karoserie
CREATE TABLE karoserie (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nazev VARCHAR(50) NOT NULL UNIQUE
);

-- 4. Hlavní tabulka vozů
CREATE TABLE vozy (
    id INT AUTO_INCREMENT PRIMARY KEY,
    znacka_id INT NOT NULL,
    karoserie_id INT NOT NULL,
    nazev VARCHAR(100) NOT NULL,
    rok_vyroby INT NOT NULL,
    najezd_km INT NOT NULL,
    palivo ENUM('Benzín', 'Nafta', 'Hybrid', 'Elektro') NOT NULL,
    prevodovka ENUM('Manuální', 'Automatická') NOT NULL,
    vin VARCHAR(17) NOT NULL UNIQUE,
    cena_kc INT NOT NULL,
    popis TEXT,
    obrazek VARCHAR(255),
    stav ENUM('skladem', 'rezervovano', 'prodano') NOT NULL DEFAULT 'skladem',
    vytvoreno TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    -- RESTRICT: Značku nelze smazat, dokud pod ní v databázi evidujeme konkrétní vozy.
    FOREIGN KEY (znacka_id) REFERENCES znacky(id) ON DELETE RESTRICT,

    -- RESTRICT: Typ karoserie nelze smazat, pokud je přiřazen existujícímu vozu.
    FOREIGN KEY (karoserie_id) REFERENCES karoserie(id) ON DELETE RESTRICT
);

-- 5. Číselník prvků výbavy
CREATE TABLE vybava (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nazev VARCHAR(80) NOT NULL UNIQUE
);

-- 6. Vazební tabulka M:N mezi vozy a jejich výbavou
CREATE TABLE vuz_vybava (
    vuz_id INT NOT NULL,
    vybava_id INT NOT NULL,
    PRIMARY KEY (vuz_id, vybava_id),

    -- CASCADE: Pokud se vůz z databáze smaže, vazba na jeho výbavu ztrácí smysl a smaže se s ním.
    FOREIGN KEY (vuz_id) REFERENCES vozy(id) ON DELETE CASCADE,

    -- RESTRICT: Prvek výbavy nelze smazat z číselníku, dokud ho má přiřazený nějaký vůz.
    FOREIGN KEY (vybava_id) REFERENCES vybava(id) ON DELETE RESTRICT
);

-- 7. Hlavička objednávek / rezervací vozů
CREATE TABLE objednavky (
    id INT AUTO_INCREMENT PRIMARY KEY,
    uzivatel_id INT NOT NULL,
    datum_vytvoreni TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    zpusob_platby ENUM('hotove', 'prevodem', 'uver') NOT NULL,
    stav ENUM('nova', 'potvrzena', 'dokoncena', 'zrusena') NOT NULL DEFAULT 'nova',
    poznamka TEXT,

    -- RESTRICT: Zákazníka nelze smazat, pokud má v systému objednávky (ochrana účetních a právních dokladů).
    FOREIGN KEY (uzivatel_id) REFERENCES uzivatele(id) ON DELETE RESTRICT
);

-- 8. Položky objednávky (konkrétní vozy v objednávce)
CREATE TABLE polozky_objednavky (
    id INT AUTO_INCREMENT PRIMARY KEY,
    objednavka_id INT NOT NULL,
    vuz_id INT NOT NULL,
    cena_v_dobe_nakupu_kc INT NOT NULL, -- Uchovává cenu v momentě objednání (nezávisle na budoucím zlevnění vozu)

    -- CASCADE: Při smazání celé objednávky se automaticky smažou i její jednotlivé položky.
    FOREIGN KEY (objednavka_id) REFERENCES objednavky(id) ON DELETE CASCADE,

    -- RESTRICT: Vůz, který už figuruje v objednávce, nelze natvrdo smazat (v aplikaci se jen změní jeho stav na 'prodano').
    FOREIGN KEY (vuz_id) REFERENCES vozy(id) ON DELETE RESTRICT
);

-- ==========================================================
-- INDEXY (2 indexy pro zrychlení vyhledávání)
-- ==========================================================

-- 1. Index pro rychlé filtrování katalogu podle stavu a ceny vozu
CREATE INDEX idx_vozy_stav_cena ON vozy(stav, cena_kc);

-- 2. Index pro rychlé vyhledání všech objednávek konkrétního uživatele
CREATE INDEX idx_objednavky_uzivatel ON objednavky(uzivatel_id);

-- ==========================================================
-- POHLED (VIEW pro snadný výpis katalogu)
-- ==========================================================

-- Spojí vůz s textovým názvem značky a karoserie pro přímé zobrazení v katalogu
CREATE VIEW v_katalog_vozu AS
SELECT 
    v.id,
    z.nazev AS znacka,
    k.nazev AS karoserie,
    v.nazev,
    v.rok_vyroby,
    v.najezd_km,
    v.palivo,
    v.prevodovka,
    v.cena_kc,
    v.popis,
    v.obrazek,
    v.stav
FROM vozy v
JOIN znacky z ON v.znacka_id = z.id
JOIN karoserie k ON v.karoserie_id = k.id;
