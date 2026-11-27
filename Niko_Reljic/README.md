# SLAYWORLD 0.2 – SQLite
Prosincový prototyp. Vzhled a herní mechaniky beze změny.

## Spuštění z kořene projektu
1. Python 3 a PHP s rozšířením pdo_sqlite.
2. `python -m pip install -r requirements.txt`
3. `python db_config.py` – vytvoří databaze/slayworld.db a tabulky.
4. `php -S localhost:8000 -t web` – otevři http://localhost:8000 a zaregistruj se.
5. V druhém terminálu `python hra/main.py` – zadej stejnou přezdívku.

Volitelná vzorová data: `python -c "from db_config import connect, ROOT; dbctx=connect(); db=dbctx.__enter__(); db.executescript((ROOT/'databaze'/'data.sql').read_text(encoding='utf-8')); dbctx.__exit__(None,None,None)"`
Ukázkové účty nemají funkční hesla. Hra ověřuje pouze existenci přezdívky. Databázi .db necommituj. Efekty jsou fiktivní. Ověř práva k fotografiím a pravidla školy.

## Leden
Další mapy, nastavení, zvuky, pokročilá AI, ověření identity ve hře, UPDATE/DELETE, testy a finální dokumentace.
