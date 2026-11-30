Frequency Log

Instalace:   pip install pygame opencv-python mysql-connector-python
Spuštění:    python main.py   (spouštěj ze složky frequency_log)
Databáze:    obsah database/tables.sql vlož v phpMyAdminu (záložka SQL)

main.py            spuštění hry
config.py          všechna nastavení (barvy, pozice, cesty, databáze)
core/              motor hry (game.py, ui.py, sound.py, overlay.py)
scenes/            jedna obrazovka = jeden soubor
database/          přihlášení PINem + tables.sql
sounds/ videos/ fonts/   zvuky, VHS video a písma
