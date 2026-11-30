-- database/tables.sql
-- Tabulky hry. Spusť ručně v phpMyAdminu: vlevo vyber databázi vyuka17,
-- nahoře záložka SQL, vlož obsah a dej Provést.
-- Díky IF NOT EXISTS se nic nepřepíše, když tabulka už existuje.

-- Hráči: jen PIN (4 číslice), každý PIN může být jen jednou.
CREATE TABLE IF NOT EXISTS Frequency_Log (
    id  INT AUTO_INCREMENT PRIMARY KEY,
    pin CHAR(4) NOT NULL UNIQUE
);
