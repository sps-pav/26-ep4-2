import sqlite3

# Připojení k databázi (když soubor hra.db neexistuje, sám se vytvoří)
conn = sqlite3.connect("hra.db")
cursor = conn.cursor()

# Vytvoření tabulek ze souboru schema.sql, pokud ještě nejsou
with open("schema.sql", "r", encoding="utf-8") as f:
    sql_kod = f.read()
    cursor.executescript(sql_kod)
conn.commit()


def najdi_nebo_vytvor_hrace(jmeno):
    cursor.execute("SELECT id, username FROM players WHERE username = ?", (jmeno,))
    hrac = cursor.fetchone()

    if hrac is None:
        cursor.execute("INSERT INTO players (username) VALUES (?)", (jmeno,))
        conn.commit()
        hrac_id = cursor.lastrowid
        print("Vytvořen nový hráč.")
    else:
        hrac_id = hrac[0]
        print("Vítej zpět!")

    return hrac_id


def najdi_nebo_vytvor_postavu(hrac_id, jmeno_hrace):
    cursor.execute("SELECT id, name, hp, gold, location FROM characters WHERE player_id = ?", (hrac_id,))
    postava = cursor.fetchone()

    if postava is None:
        jmeno_postavy = "Bojovník " + jmeno_hrace
        cursor.execute(
            "INSERT INTO characters (player_id, name, hp, gold, location) VALUES (?, ?, ?, ?, ?)",
            (hrac_id, jmeno_postavy, 100, 20, "Náměstí")
        )
        novy_id = cursor.lastrowid
        cursor.execute(
            "INSERT INTO inventory (character_id, item_name, count) VALUES (?, ?, ?)",
            (novy_id, "Lektvar zdraví", 1)
        )
        conn.commit()

        cursor.execute("SELECT id, name, hp, gold, location FROM characters WHERE id = ?", (novy_id,))
        postava = cursor.fetchone()

    return postava


def ukaz_postavu(postava_id):
    cursor.execute("SELECT name, hp, gold, location FROM characters WHERE id = ?", (postava_id,))
    p = cursor.fetchone()
    print("\n--- POSTAVA ---")
    print("Jméno:", p[0])
    print("Životy:", p[1])
    print("Zlaťáky:", p[2])
    print("Lokace:", p[3])


def ukaz_inventar(postava_id):
    cursor.execute("SELECT item_name, count FROM inventory WHERE character_id = ?", (postava_id,))
    veci = cursor.fetchall()
    print("\n--- INVENTÁŘ ---")
    if len(veci) == 0:
        print("Nic nemáš.")
    else:
        for vec in veci:
            print("-", vec[0], "| počet:", vec[1])


def jdi_dal(postava_id):
    cursor.execute("SELECT gold, location FROM characters WHERE id = ?", (postava_id,))
    p = cursor.fetchone()
    zlato = p[0] + 10
    lokace = p[1]

    if lokace == "Náměstí":
        nova_lokace = "Les"
    else:
        nova_lokace = "Temná věž"

    cursor.execute(
        "UPDATE characters SET gold = ?, location = ? WHERE id = ?",
        (zlato, nova_lokace, postava_id)
    )
    conn.commit()
    print("Přesunul ses do lokace:", nova_lokace, "a našel jsi 10 zlaťáků.")


# --- HLAVNÍ PROGRAM ---
print("=== JEDNODUCHÁ HRA ===")
jmeno = input("Zadej své jméno: ")

hrac_id = najdi_nebo_vytvor_hrace(jmeno)
postava = najdi_nebo_vytvor_postavu(hrac_id, jmeno)
postava_id = postava[0]

while True:
    print("\n1 - Zobrazit postavu")
    print("2 - Zobrazit inventář")
    print("3 - Jít dál (uloží se do DB)")
    print("0 - Konec")

    volba = input("Vyber: ")

    if volba == "1":
        ukaz_postavu(postava_id)
    elif volba == "2":
        ukaz_inventar(postava_id)
    elif volba == "3":
        jdi_dal(postava_id)
    elif volba == "0":
        print("Konec hry.")
        break
    else:
        print("Špatná volba.")

conn.close()