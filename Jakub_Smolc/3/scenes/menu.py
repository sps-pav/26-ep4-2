"""
scenes/menu.py
Hlavní menu: access_archive_01 (hrát), sys_config_02 (nastavení), quit.
"""

import config


def draw(game):
    """Nakreslí menu a vrátí jeho tlačítka {jméno: obdélník}."""

    game.ui.logo()

    return {
        "play": game.ui.button("access_archive", config.BUTTON_Y_1, "play"),
        "settings": game.ui.button("system_configuration", config.BUTTON_Y_2, "settings"),
        "quit": game.ui.button("shutdown_system", config.BUTTON_Y_3, "quit"),
    }


def on_click(game, name):
    """Zavolá se, když dobliká tlačítko 'name'."""

    if name == "play":
        game.go_to(config.GAME)

    elif name == "settings":
        game.go_to(config.SETTINGS)

    elif name == "quit":
        game.running = False
