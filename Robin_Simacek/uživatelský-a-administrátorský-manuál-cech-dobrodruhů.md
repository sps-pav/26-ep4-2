# Uživatelský a administrátorský manuál – Cech dobrodruhů

Tento manuál popisuje instalaci, spuštění a kompletní ovládání webového e-shopu **Cech dobrodruhů** z pohledu návštěvníka, registrovaného zákazníka i administrátora.

---

## 1. Požadavky a spuštění aplikace

### Technické požadavky

* Webový server s podporou **PHP** (doporučeno PHP 8.0+ se zapnutými rozšířeními `pdo` a `pdo_sqlite`)
* Webový prohlížeč (Chrome, Firefox, Edge apod.)

### Postup spuštění

1. Nahrajte všechny soubory projektu do adresáře webového serveru (např. `htdocs/` v XAMPP nebo na školní server).
2. Ověřte existenci databázového souboru `database/obchod.sqlite`.
   * Pokud databáze ještě neexistuje nebo ji chcete vytvořit znovu, spusťte v prohlížeči soubor **`init_db.php`**. Ten automaticky aplikuje strukturu tabulek (`database/schema.sql`) a vloží vzorová data (`database/seed.sql`).
3. Otevřete úvodní stránku aplikace v prohlížeči (`index.php`).

---

## 2. Navigace v aplikaci

V horní liště najdete hlavní navigační menu, které se dynamicky přizpůsobuje podle toho, zda jste přihlášeni a jakou máte roli:

* **Úvod** (`index.php`) – uvítací stránka s hlavním odkazem do obchodu.
* **Obchod** (`obchod.php`) – katalog zboží s vyhledáváním, filtrováním a řazením.
* **Košík** (`kosik.php`) – přehled vybraného zboží (dostupné po přihlášení).
* **Objednávky** (`objednavka.php`) – dokončení objednávky a historie vlastních nákupů (po přihlášení).
* **O projektu** (`o-projektu.php`) – základní informace o e-shopu a sortimentu.
* **Produkty** (`admin.php`) – administrátorské rozhraní (viditelné pouze pro roli `admin`).
* **Testy** (`tests/index.php`) – spuštění automatizovaných testů databázových transakcí (pouze `admin`).
* **Přihlášení / Registrace** nebo **jméno uživatele + Odhlásit**.

---

## 3. Návod pro zákazníka

### 3.1 Registrace a přihlášení

1. Klikněte na **Registrace** (`registrace_form.php`).
2. Vyplňte **Jméno**, platný **E-mail** a **Heslo** (minimálně 6 znaků).
3. Po úspěšné registraci vám systém automaticky přiřadí běžnou zákaznickou roli (`id_role = 1`) a heslo bezpečně uloží jako hash (`password_hash`).
4. Přihlaste se přes **Přihlášení** (`prihlaseni_form.php`).

### 3.2 Procházení katalogu a vyhledávání (`obchod.php`)

* **Hledat:** můžete vyhledávat podle názvu nebo popisu produktu.
* **Kategorie:** z roletového menu lze vybrat konkrétní kategorii (*Kostky*, *Figurky*, *Deníky*) nebo zobrazit vše.
* **Řazení:** produkty lze řadit od nejnovějších, podle ceny (vzestupně/sestupně) nebo abecedně (A–Z).
* **Zrušit filtr:** vrátí katalog do výchozího zobrazení.

### 3.3 Detail produktu (`produkt.php`)

Po kliknutí na obrázek nebo název produktu se zobrazí detailní karta zboží s kompletním popisem, kategorií, cenou v Kč a aktuálním počtem kusů skladem. Přihlášení uživatelé zde mohou zvolit počet kusů a přidat zboží do košíku.

### 3.4 Práce s košíkem (`kosik.php`)

* Položky jsou ukládány přímo do databáze (tabulka `kosik`), takže v košíku zůstanou i po odhlášení a opětovném přihlášení.
* **Úprava množství:** změňte číslo v poli a klikněte na **Uložit**. Systém nedovolí zadat více kusů, než je momentálně skladem. Zadáním `0` se položka z košíku odebere.
* **Odebrání:** tlačítkem **Odebrat** položku z košíku okamžitě smažete.

### 3.5 Dokončení objednávky a historie (`objednavka.php`)

1. Z košíku klikněte na **Pokračovat k objednávce**.
2. Zkontrolujte rekapitulaci položek a celkovou cenu.
3. Vyberte simulovaný způsob **dopravy** a **platby**.
4. Klikněte na **Odeslat objednávku**.
   * Systém v jedné atomické databázové transakci ověří sklad, odečte objednané kusy, uloží **historickou cenu** (`cena_v_dobe_objednavky`) a vyprázdní košík.
5. V dolní části stránky v sekci **Moje objednávky** vidíte přehled všech svých předchozích objednávek, jejich stav a jednotlivé položky.

---

## 4. Návod pro administrátora

Přístup do administrace mají pouze účty s rolí administrátora (`id_role = 2`). Nepřihlášený uživatel nebo běžný zákazník obdrží chybu **403 Přístup odepřen**.

### 4.1 Přehled a statistiky (`admin.php`)

V horní části administrace se automaticky počítají dva přehledy (nezapočítávají se zrušené objednávky):

* **Tržby podle kategorie** – počet objednávek a celkové tržby v Kč za každou kategorii.
* **Nejprodávanější produkty** – TOP 5 produktů podle počtu prodaných kusů a tržeb.

### 4.2 Správa objednávek

* Seznam objednávek využívá databázový pohled (`v_prehled_objednavek`).
* U každé objednávky lze změnit stav (`Nová`, `Zpracovává se`, `Odeslaná`, `Doručená`, `Zrušená`).
* **Práce se skladem:** při přepnutí objednávky na stav **Zrušená** se zboží automaticky vrátí zpět na sklad. Při opětovném obnovení ze zrušeného stavu se kusy ze skladu znovu odečtou (pokud je dostatek kusů).

### 4.3 Správa produktů (CRUD)

* **Přidání produktu:** vyplňte formulář *Přidat nový produkt* (kategorie, název, cena v Kč, počet skladem, případně popis) a odešlete.
* **Úprava produktu:** v tabulce *Existující produkty* klikněte u dané položky na **Upravit**, upravte údaje ve formuláři a uložte.
* **Odebrání produktu:** klikněte na **Odebrat** a potvrďte dialog. Pokud je produkt již součástí nějaké starší objednávky, databáze jej z důvodu zachování integrity (`ON DELETE RESTRICT`) nedovolí trvale smazat (případně jej skryje z katalogu, pokud je použit sloupec `aktivni`).

### 4.4 Přehled uživatelů (`uzivatele.php`)

Zobrazuje jednoduchou tabulku všech registrovaných uživatelů (ID, role, jméno a e-mail).

### 4.5 Automatizované testy (`tests/index.php`)

Administrátor může kdykoli otevřít stránku **Testy**. Skript vytvoří dočasnou kopii databáze (ostrá data se nikdy nemění) a ověří 7 klíčových scénářů:

1. Vytvoření nové objednávky samo o sobě neodečte sklad (u stavu `nova`).
2. Opakovaný přechod na stav `zpracovava_se` odečte sklad pouze jednou (idempotence).
3. Zrušení objednávky vrátí odečtené kusy na sklad.
4. Odmítnutí nulového nebo záporného množství.
5. Při nedostatku zboží skladem proběhne čistý `ROLLBACK`.
6. Změna aktuální ceny produktu nezmění historickou cenu u již vytvořených objednávek.
7. Atomičnost transakce u objednávek s více položkami.