"""
database/players.py
Přihlášení / registrace jen pomocí 4místného PINu.

Tabulka `Frequency_Log` se vytváří ručně v phpMyAdminu (soubor tables.sql),
tenhle kód ji jen čte a zapisuje do ní.
"""

import mysql.connector

import config


def login_or_register(pin):
    """Najde hráče podle PINu, nebo ho založí.
    Vrací ("ok", id), ("invalid", None) nebo ("database_error", None)."""

    if len(pin) != config.PIN_LENGTH or not (pin.isascii() and pin.isdigit()):
        return ("invalid", None)

    try:
        conn = mysql.connector.connect(
            host=config.DB_HOST,
            port=config.DB_PORT,
            user=config.DB_USER,
            password=config.DB_PASSWORD,
            database=config.DB_NAME,
            connection_timeout=5,
        )

        try:
            cursor = conn.cursor()

            # Existuje už takový PIN? -> přihlásit
            cursor.execute("SELECT id FROM Frequency_Log WHERE pin = %s", (pin,))
            row = cursor.fetchone()
            if row is not None:
                return ("ok", row[0])

            # Jinak založit nový účet
            cursor.execute("INSERT INTO Frequency_Log (pin) VALUES (%s)", (pin,))
            conn.commit()
            return ("ok", cursor.lastrowid)

        finally:
            conn.close()

    except mysql.connector.Error as error:
        print("[database] chyba:", error)
        return ("database_error", None)
