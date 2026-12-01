CREATE TABLE IF NOT EXISTS uzivatele (  -- vytvoří tabulku hráčů, pokud ještě neexistuje
    id INTEGER PRIMARY KEY AUTOINCREMENT,  -- hlavní klíč, automaticky přidává čísla 1, 2, 3...
    jmeno TEXT NOT NULL UNIQUE,  -- jméno uživatele, nesmí být prázdné a nesmí se opakovat
    vytvoreno_dne TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP  -- automaticky uloží datum a čas vzniku
);

CREATE TABLE IF NOT EXISTS scoreboard (  -- hlavní tabulka výsledků (kam se zapíše záznam po dohrání)
    id INTEGER PRIMARY KEY AUTOINCREMENT,  -- hlavní klíč každého odehraného záznamu
    uzivatel_id INTEGER NOT NULL,  -- cizí klíč ukazující na hráče v tabulce uzivatele
    skore INTEGER NOT NULL DEFAULT 0 CHECK (skore >= 0),  -- počet bodů, nesmí být pod nulou
    chyceno_kachen INTEGER NOT NULL DEFAULT 0 CHECK (chyceno_kachen >= 0),  -- počet chycených kachen, nesmí být pod nulou
    odehrano_dne TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- datum a čas dohrání hry
    FOREIGN KEY (uzivatel_id) REFERENCES uzivatele(id) ON DELETE CASCADE  -- propojí uzivatel_id na tabulku uzivatele
);

CREATE TABLE IF NOT EXISTS odznaky (  -- tabulka odznaků za úspěchy ve hře
    id INTEGER PRIMARY KEY AUTOINCREMENT,  -- hlavní klíč odznaku
    nazev TEXT NOT NULL UNIQUE  -- unikátní název odznaku
);

CREATE TABLE IF NOT EXISTS uzivatele_odznaky (  -- vazební tabulka pro vztah M:N mezi hráči a odznaky
    uzivatel_id INTEGER NOT NULL,  -- odkaz na hráče
    odznak_id INTEGER NOT NULL,  -- odkaz na odznak
    ziskano_dne TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,  -- datum získání odznaku
    PRIMARY KEY (uzivatel_id, odznak_id),  -- složený primární klíč (brání duplicitnímu stejnému odznaku u hráče)
    FOREIGN KEY (uzivatel_id) REFERENCES uzivatele(id) ON DELETE CASCADE,  -- vazba na uzivatele
    FOREIGN KEY (odznak_id) REFERENCES odznaky(id) ON DELETE CASCADE  -- vazba na odznaky
);
