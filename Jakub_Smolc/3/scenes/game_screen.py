"""
scenes/game_screen.py
Samotná hra. Zatím jen zástupná obrazovka.
ESC = zpět do menu.
"""

import pygame

import config


def draw(game):
    """Zatím jen nápis GAME STARTING..., žádná tlačítka."""

    game.ui.logo()

    game.ui.text(
        "GAME STARTING...",
        game.ui.title_font,
        config.GREEN,
        config.CENTER_X,
        int(config.HEIGHT * 0.58),
    )

    return {}


def on_key(game, event):

    if event.key == pygame.K_ESCAPE:
        game.go_to(config.MENU)
