
# Návrh rozložení projektu a datové toky

## Téma hry (popisek tématu)
* Hra v Pygame, kde hráč ovládá zlatého retrívra.
* Pes sbírá kachny (přičítají body) a vyhýbá se stromům (náraz do stromu ubere život nebo ukončí kolo).

## Rozložení souborů a složek (popisek struktury)
* `main.py` – hlavní spouštěcí soubor, který zapne menu.
* `hra/menu.py` – okno hry a funkční hlavní menu (tlačítka Hrát a Konec).
* `docs/navrh.md` – tento dokument s rozložením a datovými toky.
* `database/er_diagram.md` – nákres tabulek a jejich vazeb.
* `database/schema.sql` – SQL příkazy pro vytvoření tabulek v databázi.

## Datové toky (popisek, jak jdou data
1. **Hráč -> Hra:** Hráč klikne v menu na Hrát; v další fázi bude hýbat psem, sbírat kachny a vyhýbat se stromům.
2. **Dohrání hry -> Jméno uživatele -> Scoreboard:** Po skončení kola se hra zeptá na jméno uživatele a zapíše výsledek (jméno/uživatel, skóre, počet kachen, datum) do tabulky výsledků (`scoreboard`) v databázi.
3. **Databáze -> Web:** Web načte záznamy z databáze a zobrazí výsledkovou tabulku (scoreboard) hráčů.
