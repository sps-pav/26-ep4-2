"""
scenes/__init__.py
Seznam všech obrazovek hry: ke každému stavu patří jeden soubor.
Chceš přidat novou obrazovku? Vytvoř soubor ve scenes/ a přidej ho sem.
"""

import config
from scenes import audio_settings, auth, game_screen, login_success, menu, settings

SCENES = {
    config.AUTH: auth,
    config.LOGIN_OK: login_success,
    config.MENU: menu,
    config.SETTINGS: settings,
    config.AUDIO_SETTINGS: audio_settings,
    config.GAME: game_screen,
}
