"""Jednoduchý webový server ve Flasku. Spuštění: python seed.py && python server.py"""
import json
import os
import sqlite3
from flask import Flask, jsonify, request, send_from_directory

app = Flask(__name__)
SLOZKA = os.path.dirname(os.path.abspath(__file__))
DB_CESTA = os.path.join(SLOZKA, "shop.db")

RAZENI = {
    "price_asc": "price_czk ASC",
    "price_desc": "price_czk DESC",
    "name": "name ASC",
}


def pripoj_db():
    conn = sqlite3.connect(DB_CESTA)
    conn.row_factory = sqlite3.Row
    return conn


# --- HTML, CSS a JS soubory ---
@app.route("/")
@app.route("/index.html")
def hlavni_stranka():
    return send_from_directory(SLOZKA, "index.html")


@app.route("/<path:nazev_souboru>")
def staticke_soubory(nazev_souboru):
    povolene = {"category.html", "style.css", "shared.js"}
    if nazev_souboru in povolene:
        return send_from_directory(SLOZKA, nazev_souboru)
    return jsonify({"chyba": "Soubor nenalezen"}), 404


# --- API pro e-shop ---
@app.route("/api/categories")
def api_kategorie():
    with pripoj_db() as conn:
        radky = conn.execute("SELECT category, COUNT(*) AS pocet FROM products GROUP BY category").fetchall()
    return jsonify([dict(r) for r in radky])


@app.route("/api/products")
def api_produkty():
    kategorie = request.args.get("cat", "")
    hledat = request.args.get("q", "")
    razeni = RAZENI.get(request.args.get("sort"), "name ASC")
    limit = min(max(int(request.args.get("limit", 24)), 1), 100)
    offset = max(int(request.args.get("offset", 0)), 0)

    podminky = []
    parametry = []

    if kategorie:
        podminky.append("category = ?")
        parametry.append(kategorie)

    if hledat:
        podminky.append("(name LIKE ? OR brand LIKE ?)")
        parametry.extend([f"%{hledat}%", f"%{hledat}%"])

    where_sql = f"WHERE {' AND '.join(podminky)}" if podminky else ""

    with pripoj_db() as conn:
        celkem = conn.execute(f"SELECT COUNT(*) FROM products {where_sql}", parametry).fetchone()[0]
        radky = conn.execute(
            f"SELECT * FROM products {where_sql} ORDER BY {razeni} LIMIT ? OFFSET ?",
            parametry + [limit, offset],
        ).fetchall()

    polozky = []
    for r in radky:
        produkt = dict(r)
        produkt["specs"] = json.loads(produkt["specs"])
        polozky.append(produkt)

    return jsonify({"total": celkem, "items": polozky})


if __name__ == "__main__":
    print("E-shop běží na adrese http://127.0.0.1:8000 (ukončíte pomocí Ctrl+C)")
    app.run(host="127.0.0.1", port=8000, debug=True)