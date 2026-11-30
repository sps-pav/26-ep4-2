"""
scenes/login_success.py
Po přihlášení: jen pozadí a uprostřed nápis. Po chvíli (LOGIN_OK_DURATION
v config.py) hra sama přejde do menu (to hlídá core/game.py).
"""

import config


def draw(game):
    """Nakreslí nápis doprostřed obrazovky, žádná tlačítka."""

    game.ui.text(
        "[login_successful]",
        game.ui.title_font,
        config.GREEN,
        config.CENTER_X,
        config.HEIGHT // 2,
    )

    return {}
