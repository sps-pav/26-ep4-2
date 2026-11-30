"""
scenes/settings.py
Menu nastavení: zpět do hlavního menu, nebo do nastavení zvuku.
"""

import config


def draw(game):
    """Nakreslí nastavení a vrátí jeho tlačítka {jméno: obdélník}."""

    game.ui.logo()

    return {
        "back_menu": game.ui.button("return", config.BUTTON_Y_1, "back_menu"),
        "audio": game.ui.button("audio_configuration", config.BUTTON_Y_2, "audio"),
    }


def on_click(game, name):
    """Zavolá se, když dobliká tlačítko 'name'."""

    if name == "back_menu":
        game.go_to(config.MENU)

    elif name == "audio":
        game.go_to(config.AUDIO_SETTINGS)
