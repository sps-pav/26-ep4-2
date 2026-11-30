"""
scenes/auth.py
První obrazovka po zapnutí hry: jedno políčko pro 4místný PIN.

Enter = přihlásit / vytvořit účet.
ESC = ukončit hru.
"""

import pygame

import config
import database


def draw(game):
    """Nakreslí nadpis, políčko pro PIN a případnou chybovou zprávu."""

    ui = game.ui
    ui.title("Authorization:")

    # Políčko pro PIN, vycentrované na střed obrazovky
    rect = pygame.Rect(0, config.BUTTON_Y_1, int(config.WIDTH * 0.3), int(config.HEIGHT * 0.1))
    rect.centerx = config.CENTER_X
    pygame.draw.rect(game.screen, config.HOVER, rect)

    # Prázdné políčko ukazuje "pin", jinak hvězdičky (PIN není vidět)
    if game.pin == "":
        text, color = "pin", config.PLACEHOLDER_COLOR
    else:
        text, color = "*" * len(game.pin), config.GREEN

    surface = ui.button_font.render(text, True, color)
    game.screen.blit(surface, surface.get_rect(center=rect.center))

    # Chybová zpráva pod políčkem
    if game.message != "":
        ui.text(
            game.message,
            ui.button_font,
            config.GREEN,
            config.CENTER_X - int(config.WIDTH * 0.13),
            config.BUTTON_Y_2 + int(config.HEIGHT * 0.05),
        )

    return {
        "quit": ui.button("system_shutdown", config.BUTTON_Y_3, "quit"),
    }


def on_key(game, event):
    """Zavolá se při stisku klávesy."""

    if event.key in (pygame.K_RETURN, pygame.K_KP_ENTER):
        submit(game)

    elif event.key == pygame.K_ESCAPE:
        game.running = False

    elif event.key == pygame.K_BACKSPACE:
        game.pin = game.pin[:-1]

    # Jen číslice 0-9, maximálně 4 (číslice z numpadu fungují taky)
    elif (
        len(event.unicode) == 1
        and event.unicode in "0123456789"
        and len(game.pin) < config.PIN_LENGTH
    ):
        game.pin += event.unicode


def on_click(game, name):
    """Zavolá se, když dobliká tlačítko 'name'."""

    if name == "quit":
        game.running = False


def submit(game):
    """Pokusí se přihlásit (nebo založit účet) podle zadaného PINu."""

    if len(game.pin) != config.PIN_LENGTH:
        game.message = "4_digits_required"
        return

    status, user_id = database.login_or_register(game.pin)

    if status == "ok":
        game.user = user_id
        game.go_to(config.LOGIN_OK)

    elif status == "database_error":
        game.message = "database_offline"
