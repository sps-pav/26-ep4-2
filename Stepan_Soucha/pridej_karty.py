import sqlite3

conn = sqlite3.connect('database/eshop.db')
cursor = conn.cursor()

# Promazání starých produktů
cursor.execute('DELETE FROM produkt')

# Reálné karty s přímými odkazy na obrázky a ID kategorie (1)
karty = [
    ('Charizard Base Set', 'Legendární ohnivý Pokémon z první generace.', 4500, 'https://images.pokemontcg.io/base1/4_hires.png', 1),
    ('Pikachu Secret Rare', 'Zlatý zářivý Pikachu z edice Crown Zenith.', 1200, 'https://images.pokemontcg.io/swsh12pt5/160_hires.png', 1),
    ('Gengar VMAX Alt Art', 'Exkluzivní alternovaný art duchového Pokémona ze Fusion Strike.', 6800, 'https://images.pokemontcg.io/swsh8/157_hires.png', 1),
    ('Mewtwo GX', 'Vzácná karta Mewtwo s holografickým efektem.', 2900, 'https://images.pokemontcg.io/sm35/78_hires.png', 1),
    ('Umbreon VMAX Alt Art', 'Ikonický "Moonbreon" ze série Evolving Skies.', 15000, 'https://images.pokemontcg.io/swsh7/215_hires.png', 1),
    ('Rayquaza VMAX Alt Art', 'Dračák Rayquaza v plné parádě ze série Evolving Skies.', 9500, 'https://images.pokemontcg.io/swsh7/218_hires.png', 1)
]

for nazev, popis, cena, obrazek, id_kategorie in karty:
    cursor.execute('''
        INSERT INTO produkt (nazev, popis, cena, obrazek, id_kategorie)
        VALUES (?, ?, ?, ?, ?)
    ''', (nazev, popis, cena, obrazek, id_kategorie))

conn.commit()
conn.close()

print("Karty s obrázky byly úspěšně zapsány do databáze!")