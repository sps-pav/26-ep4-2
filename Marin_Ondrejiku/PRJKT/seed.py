"""Vytvoří databázi shop.db se vzorovými PC komponentami v češtině."""
import json
import os
import random
import sqlite3

random.seed(1)
produkty = []


def pridej(kategorie, znacka, nazev, cena, parametry):
    zaokrouhlena_cena = int(round(cena / 10) * 10)
    sklad = random.randint(0, 40)
    produkty.append((
        kategorie,
        znacka,
        nazev,
        zaokrouhlena_cena,
        json.dumps(parametry, ensure_ascii=False),
        sklad,
    ))


# Procesory (CPU)
cpu_data = [
    ("AMD", "Ryzen 5 5600", 6, 12, "AM4", 4.4, 3290),
    ("AMD", "Ryzen 7 5700X", 8, 16, "AM4", 4.6, 4190),
    ("AMD", "Ryzen 7 5800X3D", 8, 16, "AM4", 4.5, 7490),
    ("AMD", "Ryzen 5 7600", 6, 12, "AM5", 5.1, 5490),
    ("AMD", "Ryzen 5 7600X", 6, 12, "AM5", 5.3, 5990),
    ("AMD", "Ryzen 7 7700", 8, 16, "AM5", 5.3, 7290),
    ("AMD", "Ryzen 7 7800X3D", 8, 16, "AM5", 5.0, 10990),
    ("AMD", "Ryzen 9 7900X", 12, 24, "AM5", 5.6, 10490),
    ("AMD", "Ryzen 9 7950X", 16, 32, "AM5", 5.7, 13990),
    ("AMD", "Ryzen 9 7950X3D", 16, 32, "AM5", 5.7, 15490),
    ("AMD", "Ryzen 5 8600G", 6, 12, "AM5", 5.0, 5990),
    ("AMD", "Ryzen 7 8700G", 8, 16, "AM5", 5.1, 8190),
    ("Intel", "Core i3-12100F", 4, 8, "LGA1700", 4.3, 2090),
    ("Intel", "Core i5-12400F", 6, 12, "LGA1700", 4.4, 3190),
    ("Intel", "Core i5-13400F", 10, 16, "LGA1700", 4.6, 4590),
    ("Intel", "Core i5-14600K", 14, 20, "LGA1700", 5.3, 7190),
    ("Intel", "Core i7-13700K", 16, 24, "LGA1700", 5.4, 9490),
    ("Intel", "Core i7-14700K", 20, 28, "LGA1700", 5.6, 10990),
    ("Intel", "Core i9-13900K", 24, 32, "LGA1700", 5.8, 13490),
    ("Intel", "Core i9-14900K", 24, 32, "LGA1700", 6.0, 14990),
]
for znacka, model, jadra, vlakna, patice, takt, cena in cpu_data:
    pridej("cpu", znacka, f"{znacka} {model}", cena, {
        "Jádra/vlákna": f"{jadra}/{vlakna}",
        "Patice": patice,
        "Max. takt": f"{takt} GHz",
    })

# Grafické karty (GPU)
gpu_cipy = [
    ("RTX 4060", 8, 115, 8490), ("RTX 4060 Ti", 8, 160, 11490), ("RTX 4070", 12, 200, 14990),
    ("RTX 4070 Super", 12, 220, 16990), ("RTX 4070 Ti Super", 16, 285, 24490),
    ("RTX 4080 Super", 16, 320, 29990), ("RTX 4090", 24, 450, 49990), ("RX 7600", 8, 165, 6490),
    ("RX 7700 XT", 12, 245, 11490), ("RX 7800 XT", 16, 263, 13490), ("RX 7900 GRE", 16, 260, 14990),
    ("RX 7900 XT", 20, 315, 19990), ("RX 7900 XTX", 24, 355, 23990),
]
for cip, vram, spotreba, cena in gpu_cipy:
    for znacka, prirazka in [("ASUS", 1.07), ("MSI", 1.03), ("Gigabyte", 1.0)]:
        pridej("gpu", znacka, f"{znacka} {cip} {vram}GB", cena * prirazka, {
            "Paměť VRAM": f"{vram} GB",
            "Spotřeba": f"{spotreba} W",
            "Délka": f"{random.choice([267, 285, 305, 320])} mm",
        })

# Operační paměti (RAM)
for typ, frekvence in [("DDR4", [3200, 3600]), ("DDR5", [5600, 6000, 6400])]:
    for kapacita in (16, 32, 64):
        for znacka in ("Corsair", "Kingston", "G.Skill", "Crucial"):
            for mhz in frekvence:
                cena = kapacita * (24 if typ == "DDR4" else 36) * (1 + (mhz - frekvence[0]) / 6000) * random.uniform(0.95, 1.1)
                pridej("ram", znacka, f"{znacka} {typ} {kapacita}GB {mhz}MHz", cena, {
                    "Typ": typ,
                    "Kapacita": f"{kapacita} GB",
                    "Rychlost": f"{mhz} MT/s",
                })

# SSD disky
for znacka in ("Samsung", "WD", "Kingston", "Crucial", "Lexar"):
    for kapacita in (500, 1000, 2000, 4000):
        for gen, nasobic, cteni in (("Gen3", 1.0, 3500), ("Gen4", 1.25, 7000)):
            velikost_text = f"{kapacita}GB" if kapacita < 1000 else f"{kapacita // 1000}TB"
            cena = kapacita * 1.9 * nasobic * random.uniform(0.9, 1.1) + 150
            pridej("ssd", znacka, f"{znacka} NVMe {velikost_text} {gen}", cena, {
                "Kapacita": f"{kapacita} GB",
                "Rozhraní": f"PCIe {3 if gen == 'Gen3' else 4}.0 x4",
                "Čtení": f"{cteni} MB/s",
            })

# Základní desky
desky_data = [
    ("AM4", [("B550", 2400)]),
    ("AM5", [("B650", 3900), ("X670E", 8900)]),
    ("LGA1700", [("B760", 3200), ("Z790", 6200)]),
]
for patice, cipsety in desky_data:
    for cipset, cena in cipsety:
        for znacka in ("ASUS", "MSI", "Gigabyte", "ASRock"):
            for format_desky, sleva in (("mATX", -400), ("ATX", 0)):
                pridej("motherboard", znacka, f"{znacka} {cipset} {format_desky}", cena + sleva + random.randint(-200, 600), {
                    "Patice": patice,
                    "Čipset": cipset,
                    "Formát": format_desky,
                })

# Napájecí zdroje (PSU)
for znacka in ("Corsair", "Seasonic", "be quiet!", "MSI", "Cooler Master"):
    for vykon in (550, 650, 750, 850, 1000):
        for certifikace, nasobic in (("Bronze", 1.0), ("Gold", 1.35)):
            cena = (vykon * 3.0 + 300) * nasobic * random.uniform(0.95, 1.1)
            pridej("psu", znacka, f"{znacka} {vykon}W 80+ {certifikace}", cena, {
                "Výkon": f"{vykon} W",
                "Účinnost": f"80+ {certifikace}",
            })

# Počítačové skříně
skrine_data = [
    ("NZXT", "H5 Flow", 2290), ("NZXT", "H7 Flow", 3290), ("Fractal Design", "Pop Air", 2490),
    ("Fractal Design", "North", 3990), ("Fractal Design", "Meshify 2", 4490),
    ("Corsair", "4000D Airflow", 2390), ("Corsair", "5000D Airflow", 3790),
    ("Lian Li", "Lancool 216", 2890), ("Lian Li", "O11 Dynamic", 3990),
    ("be quiet!", "Pure Base 500DX", 2790), ("Phanteks", "Eclipse G360A", 1990),
    ("Cooler Master", "NR200P", 2590), ("Cooler Master", "MasterBox TD500", 2190),
]
for znacka, model, cena in skrine_data:
    pridej("case", znacka, f"{znacka} {model}", cena, {
        "Ventilátory": f"{random.choice([2, 3, 4])}× v balení",
        "Bočnice": random.choice(["Tvrzené sklo", "Průhledná / Mesh"]),
        "Max. délka GPU": f"{random.choice([360, 380, 420])} mm",
    })

# Chladiče CPU
chladice_data = [
    ("Vzduchový chladič", "120 mm", 1100),
    ("Dvouvěžový chladič", "140 mm", 1900),
    ("Vodní chlazení AIO", "240 mm", 2600),
    ("Vodní chlazení AIO", "280 mm", 3200),
    ("Vodní chlazení AIO", "360 mm", 3900),
]
for znacka in ("Noctua", "be quiet!", "DeepCool", "Arctic", "Cooler Master", "Corsair"):
    for typ, velikost, cena in chladice_data:
        pridej("cooler", znacka, f"{znacka} {typ} {velikost}", cena * random.uniform(0.85, 1.4), {
            "Typ": typ,
            "Velikost": velikost,
            "Patice": "AM4, AM5, LGA1700",
        })

# Uložení do SQLite
if os.path.exists("shop.db"):
    os.remove("shop.db")

conn = sqlite3.connect("shop.db")
conn.execute("""
    CREATE TABLE products (
        id INTEGER PRIMARY KEY,
        category TEXT NOT NULL,
        brand TEXT,
        name TEXT NOT NULL,
        price_czk INTEGER NOT NULL,
        specs TEXT,
        stock INTEGER
    )
""")
conn.execute("CREATE INDEX idx_cat ON products(category)")
conn.executemany(
    "INSERT INTO products (category, brand, name, price_czk, specs, stock) VALUES (?, ?, ?, ?, ?, ?)",
    produkty,
)
conn.commit()
conn.close()
print(f"Hotovo! Do databáze shop.db bylo zapsáno {len(produkty)} produktů.")