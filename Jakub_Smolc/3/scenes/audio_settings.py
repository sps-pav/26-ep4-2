"""
scenes/audio_settings.py
Nastavení zvuku: zvýšit / snížit hlasitost a výpis aktuální hodnoty.
"""

import config


def draw(game):
    """Nakreslí nastavení zvuku a vrátí jeho tlačítka {jméno: obdélník}."""

    ui = game.ui
    ui.logo()

    buttons = {
        "back_settings": ui.button("return", config.BUTTON_Y_1, "back_settings"),
        "increase": ui.button("volume_up", config.BUTTON_Y_2, "increase"),
        "decrease": ui.button("volume_down", config.BUTTON_Y_3, "decrease"),
    }

    # Popisek s hlasitostí - nemá jméno a není v buttons,
    # takže na myš nereaguje
    percent = round(game.sound.volume * 100)
    ui.button(f"actual_volume{percent}%_04", config.VOLUME_LABEL_Y)

    return buttons


def on_click(game, name):
    """Zavolá se, když dobliká tlačítko 'name'."""

    if name == "back_settings":
        game.go_to(config.SETTINGS)

    elif name == "decrease":
        game.sound.change_volume(-0.1)

    elif name == "increase":
        game.sound.change_volume(0.1)
