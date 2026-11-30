"""
config.py
Všechna nastavení hry na jednom místě (rozměry, barvy, pozice, databáze).
Když chceš něco přenastavit, uprav to tady a nikde jinde.
"""

import os
from pathlib import Path
import sys
sys.dont_write_bytecode = True

# ---------- Složky se soubory ----------
# BASE_DIR = složka, ve které leží tenhle soubor (hlavní složka hry).
# Díky tomu hra funguje, i když ji spustíš odjinud.
BASE_DIR = Path(__file__).parent
SOUNDS_DIR = BASE_DIR / "sounds"
VIDEOS_DIR = BASE_DIR / "videos"
FONTS_DIR = BASE_DIR / "fonts"
# Hlavní písmo hry. Zkusí obě varianty názvu (s tečkou i s podtržítkem),
# aby hra fungovala, ať se soubor jmenuje jakkoli.
FONT_FILE = FONTS_DIR / "VCR_OSD_MONO_1_001.ttf"
for _name in ("VCR_OSD_MONO_1_001.ttf", "VCR_OSD_MONO_1.001.ttf"):
    if (FONTS_DIR / _name).exists():
        FONT_FILE = FONTS_DIR / _name
        break

# ---------- Stavy hry (která obrazovka se právě ukazuje) ----------
AUTH = "auth"
LOGIN_OK = "login_ok"
MENU = "menu"
SETTINGS = "settings"
AUDIO_SETTINGS = "audio_settings"
GAME = "game"

# ---------- Obrazovka ----------
# Vnitřní rozlišení, pygame ho samo zvětší na celou obrazovku.
WIDTH = 640
HEIGHT = 480
FPS = 60

# ---------- Barvy (R, G, B) ----------
BACKGROUND = (3, 3, 3)
GREEN = (0, 200, 0)
HOVER = (0, 100, 0)
CLICK_COLOR = (0, 50, 0)
PLACEHOLDER_COLOR = (0, 100, 0)

# ---------- Animace kliknutí (tlačítko 2x blikne) ----------
BLINK_SPEED = 130                      # ms jedno bliknutí
BLINK_DURATION = 2 * 2 * BLINK_SPEED   # celá animace

# Jak dlouho (ms) je vidět "login_successful"
LOGIN_OK_DURATION = 3000

# ---------- Pozice prvků ----------
CENTER_X = WIDTH // 2
TITLE_Y = int(HEIGHT * 0.25)

BUTTON_X = int(WIDTH * 0.15)
BUTTON_HEIGHT = int(HEIGHT * 0.1)

BUTTON_Y_1 = int(HEIGHT * 0.45)
BUTTON_Y_2 = int(HEIGHT * 0.57)
BUTTON_Y_3 = int(HEIGHT * 0.69)
VOLUME_LABEL_Y = int(HEIGHT * 0.81)

# ---------- Přihlášení ----------
PIN_LENGTH = 4

# ---------- Databáze ----------
DB_HOST = "dbs.spskladno.cz"
DB_PORT = 3306
DB_USER = "student17"
DB_PASSWORD = os.environ.get("DB_PASSWORD", "spsnet")
DB_NAME = "vyuka17"

