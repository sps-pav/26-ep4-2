# importovani knihovny pro praci s databazi
import sqlite3


# vytvoreni databaze
connection = sqlite3.connect("databaze.db")


# vytvoreni cursoru
cursor = connection.cursor()


# tabulka uzivatelu
# uklada jmeno a hash hesla kazdeho uzivatele
cursor.execute("""
CREATE TABLE IF NOT EXISTS uzivatele (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    jmeno VARCHAR(50) UNIQUE NOT NULL,
    heslo_hash VARCHAR(255) NOT NULL
)
""")


# tabulka vysledku
# uklada pocet coinu kazdeho uzivatele
cursor.execute("""
CREATE TABLE IF NOT EXISTS vysledky (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    id_uzivatele INTEGER NOT NULL,
    coins INTEGER NOT NULL,
    datum DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_uzivatele) REFERENCES uzivatele(id)
)
""")


# ulozeni vsech zmen
connection.commit()


# zavreni pripojeni k databazi
connection.close()


# potvrzeni vytvoreni databaze
print("Database created!")