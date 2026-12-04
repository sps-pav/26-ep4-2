from flask import Flask, render_template

app = Flask(__name__)


@app.template_filter("kc")
def format_kc(hodnota):
    """Formátuje číslo jako českou měnu, např. 465000 -> 465 000 Kč."""
    try:
        cislo = int(hodnota)
        return f"{cislo:,}".replace(",", " ") + " Kč"
    except (ValueError, TypeError):
        return f"{hodnota} Kč"


# Dočasná data v kódu pojmenovaná stejně jako budoucí sloupce v databázi (VIEW v_katalog_vozu)
VOZY = [
    {
        "id": 1,
        "znacka": "Škoda",
        "karoserie": "Kombi",
        "nazev": "Octavia IV 2.0 TDI Style",
        "rok_vyroby": 2021,
        "najezd_km": 118500,
        "palivo": "Nafta",
        "prevodovka": "Automatická",
        "cena_kc": 465000,
        "popis": "První majitel, kompletní servisní historie, LED světlomety, adaptivní tempomat.",
        "stav": "skladem",
    },
    {
        "id": 2,
        "znacka": "Volkswagen",
        "karoserie": "Hatchback",
        "nazev": "Golf VIII 1.5 eTSI Life",
        "rok_vyroby": 2022,
        "najezd_km": 64200,
        "palivo": "Benzín",
        "prevodovka": "Automatická",
        "cena_kc": 489000,
        "popis": "Mild-hybridní pohon, digitální kokpit, vyhřívaná sedadla i volant, nehavarované.",
        "stav": "skladem",
    },
    {
        "id": 3,
        "znacka": "BMW",
        "karoserie": "Sedan",
        "nazev": "320d xDrive M-Paket",
        "rok_vyroby": 2020,
        "najezd_km": 94000,
        "palivo": "Nafta",
        "prevodovka": "Automatická",
        "cena_kc": 689000,
        "popis": "Pohon všech kol xDrive, sportovní sedadla Alcantara, parkovací kamera 360°.",
        "stav": "rezervovano",
    },
    {
        "id": 4,
        "znacka": "Hyundai",
        "karoserie": "SUV",
        "nazev": "Tucson 1.6 T-GDI Smart",
        "rok_vyroby": 2021,
        "najezd_km": 78900,
        "palivo": "Benzín",
        "prevodovka": "Manuální",
        "cena_kc": 529000,
        "popis": "Koupeno nové v ČR, dvouzónová automatická klimatizace, hlídání jízdního pruhu.",
        "stav": "skladem",
    },
]


@app.route("/")
def index():
    doporucene_vozy = VOZY[:3]
    return render_template("index.html", vozy=doporucene_vozy)


@app.route("/katalog")
def katalog():
    return render_template("katalog.html", vozy=VOZY)


@app.route("/doprava")
def doprava():
    return render_template("doprava.html")


@app.route("/o-projektu")
def o_projektu():
    return render_template("o_projektu.html")


if __name__ == "__main__":
    app.run(debug=True)
