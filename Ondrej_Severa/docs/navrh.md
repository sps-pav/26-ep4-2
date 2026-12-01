
# Návrh rozložení projektu a datové toky

## Téma hry (popisek tématu)
* Hra v Pygame, kde hráč ovládá zlatého retrívra[cite: 9].
* Pes sbírá kachny (přičítají body) a vyhýbá se stromům (náraz do stromu ubere život nebo ukončí kolo)[cite: 9].

## Rozložení souborů a složek (popisek struktury)
* `main.py` – hlavní spouštěcí soubor, který zapne menu[cite: 9].
* `hra/menu.py` – okno hry a funkční hlavní menu (tlačítka Hrát a Konec)[cite: 9].
* `docs/navrh.md` – tento dokument s rozložením a datovými toky[cite: 9].
* `database/er_diagram.md` – nákres tabulek a jejich vazeb[cite: 9].
* `database/schema.sql` – SQL příkazy pro vytvoření tabulek v databázi[cite: 9].

## Datové toky (popisek, jak jdou data)
1. **Hráč -> Hra:** Hráč klikne v menu na Hrát; v další fázi bude hýbat psem, sbírat kachny a vyhýbat se stromům[cite: 9].
2. **Dohrání hry -> Jméno uživatele -> Scoreboard:** Po skončení kola se hra zeptá na jméno uživatele a zapíše výsledek (jméno/uživatel, skóre, počet kachen, datum) do tabulky výsledků (`scoreboard`) v databázi[cite: 9].
3. **Databáze -> Web:** Web načte záznamy z databáze a zobrazí výsledkovou tabulku (scoreboard) hráčů[cite: 9].
