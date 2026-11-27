import sqlite3
from flask import Flask, render_template, session, redirect, url_for, request
from werkzeug.security import generate_password_hash, check_password_hash

app = Flask(__name__)
app.secret_key = 'tajny_klic_pro_maturitu' 

@app.route('/')
def index():
    return render_template('index.html')

@app.route('/katalog')
def katalog():
    conn = sqlite3.connect('database/eshop.db')
    conn.row_factory = sqlite3.Row 
    cursor = conn.cursor()
    cursor.execute('SELECT * FROM produkt')
    vsechny_karty = cursor.fetchall()
    conn.close()
    return render_template('katalog.html', karty=vsechny_karty)

@app.route('/pridat_do_kosiku/<int:id_produktu>', methods=['POST'])
def pridat_do_kosiku(id_produktu):
    if 'kosik' not in session:
        session['kosik'] = []
    
    session['kosik'].append(id_produktu)
    session.modified = True
    return redirect(url_for('katalog'))

@app.route('/kosik')
def kosik():
    kosik_ids = session.get('kosik', [])
    karty_v_kosiku = []
    celkova_cena = 0
    
    if kosik_ids:
        conn = sqlite3.connect('database/eshop.db')
        conn.row_factory = sqlite3.Row
        cursor = conn.cursor()
        
        for id_produktu in kosik_ids:
            cursor.execute('SELECT * FROM produkt WHERE id = ?', (id_produktu,))
            karta = cursor.fetchone()
            if karta:
                karty_v_kosiku.append(karta)
                celkova_cena += karta['cena']
                
        conn.close()
        
    return render_template('kosik.html', karty=karty_v_kosiku, celkem=celkova_cena)

@app.route('/vyprazdnit_kosik', methods=['POST'])
def vyprazdnit_kosik():
    session.pop('kosik', None)
    return redirect(url_for('kosik'))

@app.route('/pokladna', methods=['GET', 'POST'])
def pokladna():
    kosik_ids = session.get('kosik', [])
    if not kosik_ids:
        return redirect(url_for('katalog'))

    conn = sqlite3.connect('database/eshop.db')
    conn.row_factory = sqlite3.Row
    cursor = conn.cursor()

    pocet_kusu = {}
    for pid in kosik_ids:
        pocet_kusu[pid] = pocet_kusu.get(pid, 0) + 1

    karty_v_kosiku = []
    celkova_cena = 0

    for pid, qty in pocet_kusu.items():
        cursor.execute('SELECT * FROM produkt WHERE id = ?', (pid,))
        karta = cursor.fetchone()
        if karta:
            mezisoucet = karta['cena'] * qty
            karty_v_kosiku.append({
                'id': karta['id'],
                'nazev': karta['nazev'],
                'cena': karta['cena'],
                'mnozstvi': qty,
                'mezisoucet': mezisoucet
            })
            celkova_cena += mezisoucet

    if request.method == 'POST':
        jmeno = request.form.get('jmeno')
        email = request.form.get('email')

        # Pokud je uživatel přihlášený, použijeme jeho ID
        if 'uzivatel_id' in session:
            id_uzivatele = session['uzivatel_id']
        else:
            # Jinak ověříme existenci e-mailu nebo vytvoříme hosta
            cursor.execute('SELECT id FROM uzivatel WHERE email = ?', (email,))
            uzivatel_row = cursor.fetchone()

            if uzivatel_row:
                id_uzivatele = uzivatel_row['id']
            else:
                cursor.execute('''
                    INSERT INTO uzivatel (jmeno, email, heslo_hash, role)
                    VALUES (?, ?, 'guest_hash', 'zakaznik')
                ''', (jmeno, email))
                id_uzivatele = cursor.lastrowid

        cursor.execute('''
            INSERT INTO objednavka (id_uzivatele, celkova_cena, stav)
            VALUES (?, ?, 'nova')
        ''', (id_uzivatele, celkova_cena))
        id_objednavky = cursor.lastrowid

        for polozka in karty_v_kosiku:
            cursor.execute('''
                INSERT INTO polozka_objednavky (id_objednavky, id_produktu, mnozstvi, cena_v_dobe_nakupu)
                VALUES (?, ?, ?, ?)
            ''', (id_objednavky, polozka['id'], polozka['mnozstvi'], polozka['cena']))

        conn.commit()
        conn.close()

        session.pop('kosik', None)
        return redirect(url_for('potvrzeni', id_objednavky=id_objednavky))

    conn.close()
    return render_template('pokladna.html', karty=karty_v_kosiku, celkem=celkova_cena)

@app.route('/potvrzeni/<int:id_objednavky>')
def potvrzeni(id_objednavky):
    return render_template('potvrzeni.html', id_objednavky=id_objednavky)

# --- PROFIL, REGISTRACE A PŘIHLÁŠENÍ ---

@app.route('/profil')
def profil():
    uzivatel = None
    objednavky = []
    
    if 'uzivatel_id' in session:
        conn = sqlite3.connect('database/eshop.db')
        conn.row_factory = sqlite3.Row
        cursor = conn.cursor()
        
        # Načtení detailu přihlášeného uživatele
        cursor.execute('SELECT * FROM uzivatel WHERE id = ?', (session['uzivatel_id'],))
        uzivatel = cursor.fetchone()
        
        # Načtení jeho historie objednávek od nejnovější po nejstarší
        cursor.execute('SELECT * FROM objednavka WHERE id_uzivatele = ? ORDER BY id DESC', (session['uzivatel_id'],))
        objednavky = cursor.fetchall()
        
        conn.close()
        
    return render_template('profil.html', uzivatel=uzivatel, objednavky=objednavky)

@app.route('/registrace', methods=['POST'])
def registrace():
    jmeno = request.form.get('jmeno')
    email = request.form.get('email')
    heslo = request.form.get('heslo')
    
    conn = sqlite3.connect('database/eshop.db')
    cursor = conn.cursor()
    
    # Zkontrolujeme, zda e-mail už neexistuje
    cursor.execute('SELECT id FROM uzivatel WHERE email = ?', (email,))
    if cursor.fetchone():
        conn.close()
        return render_template('profil.html', chybova_zpravat='Tento e-mail už je zaregistrovaný.')
    
    # Bezpečné zašifrování hesla
    heslo_hash = generate_password_hash(heslo)
    
    cursor.execute('''
        INSERT INTO uzivatel (jmeno, email, heslo_hash, role)
        VALUES (?, ?, ?, 'zakaznik')
    ''', (jmeno, email, heslo_hash))
    
    novy_id = cursor.lastrowid
    conn.commit()
    conn.close()
    
    # Automatické přihlášení po registraci
    session['uzivatel_id'] = novy_id
    return redirect(url_for('profil'))

@app.route('/prihlaseni', methods=['POST'])
def prihlaseni():
    email = request.form.get('email')
    heslo = request.form.get('heslo')
    
    conn = sqlite3.connect('database/eshop.db')
    conn.row_factory = sqlite3.Row
    cursor = conn.cursor()
    
    cursor.execute('SELECT * FROM uzivatel WHERE email = ?', (email,))
    uzivatel = cursor.fetchone()
    conn.close()
    
    # Ověření hesla oproti uloženému hashi
    if uzivatel and check_password_hash(uzivatel['heslo_hash'], heslo):
        session['uzivatel_id'] = uzivatel['id']
        return redirect(url_for('profil'))
    else:
        return render_template('profil.html', chybova_zpravat='Nespravný e-mail nebo heslo.')

@app.route('/odhlaseni', methods=['POST'])
def odhlaseni():
    session.pop('uzivatel_id', None)
    return redirect(url_for('profil'))

if __name__ == '__main__':
    app.run(debug=True)