# Návrh projektu – AutoBar

## 1. Téma a cíl projektu
**AutoBar** je webová aplikace (e-shop / online katalog) pro autobazar specializující se na prodej a rezervaci prověřených ojetých vozidel. Cílem aplikace je umožnit zákazníkům přehledně filtrovat nabídku vozidel, prohlížet jejich technické parametry a výbavu, vložit vybraný vůz do košíku (rezervace) a odeslat závaznou objednávku. Administrátorovi aplikace poskytuje rozhraní pro správu vozového parku a vyřizování objednávek.

## 2. Části projektu
1. **Veřejná část (Frontend pro návštěvníky):**
   - Úvodní stránka s představením autobazaru AutoBar a výběrem doporučených vozů.
   - Katalog vozidel s možností filtrování (podle značky, karoserie, paliva, ceny) a zobrazením dostupnosti (`skladem`, `rezervovano`, `prodano`).
   - Detail vozu s kompletními technickými údaji a seznamem výbavy.
   - Informační stránka o možnostech platby, převzetí vozu a stavech objednávky.
2. **Zákaznická část (po přihlášení):**
   - Registrace a přihlášení uživatele (hesla ukládána výhradně jako bezpečný hash).
   - Nákupní košík (rezervační výběr uložený v serverové `session`).
   - Vytvoření objednávky s volbou způsobu platby a přehled historie vlastních objednávek.
3. **Administrátorská část (role `admin`):**
   - Přidávání nových vozů do katalogu, úprava cen a přiřazování prvků výbavy.
   - Správa objednávek a změna jejich stavů (`nova` $\rightarrow$ `potvrzena` $\rightarrow$ `dokoncena` / `zrusena`).

## 3. Datové toky (Data Flow)
- **Prohlížení katalogu:** Prohlížeč odešle `GET` požadavek na `/katalog` $\rightarrow$ Flask načte data z databázového pohledu `v_katalog_vozu` (v 1. fázi ze statického seznamu `VOZY`) $\rightarrow$ šablona Jinja2 vyrenderuje HTML stránku.
- **Práce s košíkem:** Přihlášený zákazník přidá vůz do košíku (`POST`) $\rightarrow$ ID vozu se uloží do `session['kosik']` na serveru (košík nemá vlastní tabulku v DB).
- **Odeslání objednávky:** Zákazník potvrdí objednávku (`POST`) $\rightarrow$ backend ověří, že vybraný vůz má v DB stále stav `skladem` $\rightarrow$ vytvoří záznam v tabulce `objednavky`, vloží položku do `polozky_objednavky` včetně aktuální ceny do sloupce `cena_v_dobe_nakupu_kc` a změní stav vozu v tabulce `vozy` na `rezervovano`.
- **Správa v administraci:** Administrátor změní stav objednávky na `dokoncena` $\rightarrow$ backend aktualizuje stav objednávky i stav příslušného vozu na `prodano`.

## 4. Plán práce
- **1. kontrolní bod (konec listopadu) – HOTOVO:**
  - Výběr tématu AutoBar, návrh architektury a datových toků (`docs/navrh.md`).
  - Návrh kompletního relačního modelu (8 tabulek, pohled, indexy, pravidla `ON DELETE`) v `databaze/schema.sql` a ER diagramu v `databaze/er_diagram.md`.
  - Kostra Flask aplikace, šablony a čisté CSS (`app.py`, `templates/`, `static/style.css`) se statickými daty.
- **2. kontrolní bod:**
  - Připojení aplikace k relační databázi, naplnění testovacími daty (seed skript).
  - Implementace registrace, přihlášení uživatelů a správy `session`.
  - Funkční filtrování v katalogu a detail vozu včetně výpisu výbavy.
- **3. kontrolní bod (finální odevzdání):**
  - Implementace košíku v `session` a kompletního procesu objednávky včetně fixace ceny a změny stavu vozu.
  - Administrátorské rozhraní pro správu vozů a objednávek.
  - Závěrečné testování a oprava chyb z peer review (`Issues.txt`).
