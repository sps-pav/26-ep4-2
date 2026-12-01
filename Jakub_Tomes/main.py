import random
import sqlite3
import tkinter as tk
from tkinter import messagebox, simpledialog

DB_PATH = "hra.db"


def get_connection():
    conn = sqlite3.connect(DB_PATH)
    conn.execute("PRAGMA foreign_keys = ON;")
    return conn


def init_db():
    conn = get_connection()
    cur = conn.cursor()
    cur.execute("""
        CREATE TABLE IF NOT EXISTS players (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL
        );
    """)
    cur.execute("""
        CREATE TABLE IF NOT EXISTS characters (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            player_id INTEGER NOT NULL,
            name TEXT NOT NULL,
            hp INTEGER NOT NULL DEFAULT 100,
            gold INTEGER NOT NULL DEFAULT 50,
            location TEXT NOT NULL DEFAULT 'Vesnice',
            FOREIGN KEY (player_id) REFERENCES players(id)
        );
    """)
    cur.execute("""
        CREATE TABLE IF NOT EXISTS inventory (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            character_id INTEGER NOT NULL,
            item_name TEXT NOT NULL,
            count INTEGER NOT NULL DEFAULT 1,
            FOREIGN KEY (character_id) REFERENCES characters(id)
        );
    """)
    conn.commit()
    conn.close()


class RpgWindow:
    def __init__(self, root):
        self.root = root
        self.root.title("Textové RPG")
        self.root.geometry("540x430")
        self.char_id = None

        init_db()
        self.create_widgets()
        self.select_or_create_character()

    def create_widgets(self):
        tk.Label(self.root, text="HLAVNÍ MENU HRY", font=("Arial", 15, "bold")).pack(pady=(12, 4))

        self.status_label = tk.Label(self.root, text="Žádná postava", font=("Arial", 10))
        self.status_label.pack(pady=(0, 10))

        menu_frame = tk.Frame(self.root)
        menu_frame.pack(pady=4)

        tk.Button(menu_frame, text="Stav a inventář", width=22, command=self.show_status).grid(row=0, column=0, padx=6, pady=4)
        tk.Button(menu_frame, text="Změnit lokaci", width=22, command=self.change_location).grid(row=0, column=1, padx=6, pady=4)
        tk.Button(menu_frame, text="Prozkoumat lokaci", width=22, command=self.explore).grid(row=1, column=0, padx=6, pady=4)
        tk.Button(menu_frame, text="Přepnout / nová postava", width=22, command=self.select_or_create_character).grid(row=1, column=1, padx=6, pady=4)

        tk.Button(self.root, text="Konec", width=22, command=self.root.destroy).pack(pady=(6, 10))

        self.output = tk.Text(self.root, width=60, height=12, state="disabled")
        self.output.pack(padx=12, pady=(0, 12))

    def write_log(self, text):
        self.output.config(state="normal")
        self.output.insert("end", text + "\n")
        self.output.see("end")
        self.output.config(state="disabled")

    def get_char(self):
        if self.char_id is None:
            return None
        conn = get_connection()
        cur = conn.cursor()
        cur.execute("SELECT name, hp, gold, location FROM characters WHERE id = ?", (self.char_id,))
        row = cur.fetchone()
        conn.close()
        return row

    def update_status_bar(self):
        c = self.get_char()
        if c:
            self.status_label.config(text=f"Postava: {c[0]} | HP: {c[1]} | Zlato: {c[2]} | Lokace: {c[3]}")

    def add_item(self, item_name, count):
        conn = get_connection()
        cur = conn.cursor()
        cur.execute(
            "SELECT id, count FROM inventory WHERE character_id = ? AND item_name = ?",
            (self.char_id, item_name),
        )
        row = cur.fetchone()
        if row:
            cur.execute("UPDATE inventory SET count = ? WHERE id = ?", (row[1] + count, row[0]))
        else:
            cur.execute(
                "INSERT INTO inventory (character_id, item_name, count) VALUES (?, ?, ?)",
                (self.char_id, item_name, count),
            )
        conn.commit()
        conn.close()

    def select_or_create_character(self):
        username = simpledialog.askstring("Hráč", "Zadej jméno hráče:", initialvalue="Hrac1", parent=self.root)
        username = (username or "Hrac1").strip()

        conn = get_connection()
        cur = conn.cursor()
        cur.execute("SELECT id FROM players WHERE username = ?", (username,))
        player = cur.fetchone()
        if player:
            player_id = player[0]
        else:
            cur.execute("INSERT INTO players (username) VALUES (?)", (username,))
            player_id = cur.lastrowid

        cur.execute("SELECT id, name, hp, gold, location FROM characters WHERE player_id = ?", (player_id,))
        chars = cur.fetchall()

        if chars:
            list_text = "\n".join([f"{c[0]}: {c[1]} (HP {c[2]}, zlato {c[3]}, {c[4]})" for c in chars])
            choice = simpledialog.askstring(
                "Postava",
                f"Tvé postavy:\n{list_text}\n\nNapiš ID postavy nebo 'nova':",
                initialvalue=str(chars[0][0]),
                parent=self.root,
            )
        else:
            choice = "nova"

        if choice and choice.strip().lower() == "nova":
            name = simpledialog.askstring("Nová postava", "Zadej jméno postavy:", initialvalue="Hrdina", parent=self.root)
            name = (name or "Hrdina").strip()
            cur.execute(
                "INSERT INTO characters (player_id, name, hp, gold, location) VALUES (?, ?, 100, 50, 'Vesnice')",
                (player_id, name),
            )
            conn.commit()
            self.char_id = cur.lastrowid
            self.write_log(f"Vytvořena postava '{name}' (hráč '{username}').")
        else:
            try:
                self.char_id = int((choice or "").strip())
            except ValueError:
                self.char_id = chars[0][0]
            self.write_log(f"Načten hráč '{username}' (postava ID {self.char_id}).")

        conn.close()
        self.update_status_bar()

    def show_status(self):
        c = self.get_char()
        if not c:
            return
        conn = get_connection()
        cur = conn.cursor()
        cur.execute("SELECT item_name, count FROM inventory WHERE character_id = ?", (self.char_id,))
        items = cur.fetchall()
        conn.close()

        inv = "\n".join([f"- {name}: {cnt}x" for name, cnt in items]) if items else "Prázdný"
        messagebox.showinfo(
            "Stav a inventář",
            f"Jméno: {c[0]}\nHP: {c[1]}\nZlato: {c[2]}\nLokace: {c[3]}\n\nInventář:\n{inv}",
            parent=self.root,
        )
        self.write_log(f"Stav: {c[0]} | HP {c[1]} | Zlato {c[2]} | Lokace {c[3]}.")

    def change_location(self):
        locs = ["Vesnice", "Temný les", "Hostinec", "Hradní brána"]
        choice = simpledialog.askstring(
            "Lokace",
            "Vyber číslo:\n1. Vesnice\n2. Temný les\n3. Hostinec\n4. Hradní brána",
            initialvalue="1",
            parent=self.root,
        )
        if choice and choice.strip().isdigit() and 1 <= int(choice.strip()) <= len(locs):
            new_loc = locs[int(choice.strip()) - 1]
            conn = get_connection()
            conn.execute("UPDATE characters SET location = ? WHERE id = ?", (new_loc, self.char_id))
            conn.commit()
            conn.close()
            self.update_status_bar()
            self.write_log(f"Přesun do lokace: {new_loc}.")
        else:
            self.write_log("Neplatná volba lokace.")

    def explore(self):
        c = self.get_char()
        if not c:
            return
        _, hp, gold, loc = c

        if loc == "Temný les":
            dmg = random.randint(5, 18)
            reward = random.randint(15, 30)
            hp = max(20, hp - dmg)
            gold += reward
            self.add_item("Vlčí kůže", 1)
            conn = get_connection()
            conn.execute("UPDATE characters SET hp = ?, gold = ? WHERE id = ?", (hp, gold, self.char_id))
            conn.commit()
            conn.close()
            self.write_log(f"Temný les: souboj vyhrán (-{dmg} HP, +{reward} zlata, +1x Vlčí kůže).")
        elif loc == "Hostinec":
            if gold >= 15:
                hp = min(100, hp + 30)
                gold -= 15
                conn = get_connection()
                conn.execute("UPDATE characters SET hp = ?, gold = ? WHERE id = ?", (hp, gold, self.char_id))
                conn.commit()
                conn.close()
                self.write_log(f"Hostinec: najedl ses (-15 zlata, HP {hp}).")
            else:
                self.write_log("Hostinec: máš málo zlata (potřebuješ 15).")
        else:
            found = random.randint(5, 15)
            gold += found
            conn = get_connection()
            conn.execute("UPDATE characters SET gold = ? WHERE id = ?", (gold, self.char_id))
            conn.commit()
            conn.close()
            self.write_log(f"{loc}: našel jsi {found} zlata.")

        self.update_status_bar()


def main():
    root = tk.Tk()
    RpgWindow(root)
    root.mainloop()


if __name__ == "__main__":
    main()
