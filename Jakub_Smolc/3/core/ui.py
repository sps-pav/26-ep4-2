"""
core/ui.py
Kreslení textu a tlačítek (+ animace kliknutí).

Scény (složka scenes/) tohle používají přes  game.ui.button(...)  atd.
"""

import pygame

import config


class UI:

    def __init__(self, screen):
        self.screen = screen

        font_path = str(config.FONT_FILE)
        self.title_font = pygame.font.Font(font_path, int(config.HEIGHT * 0.09))
        self.button_font = pygame.font.Font(font_path, int(config.HEIGHT * 0.06))

        self.mouse_pos = (0, 0)       # kde je myš (aktualizuje Game každý snímek)
        self.clicked_button = None    # jméno tlačítka, které právě bliká
        self.click_timer = 0          # kdy blikání začalo

    # ---------- text ----------

    def text(self, text, font, color, x, y):
        """Napíše text tak, že (x, y) je jeho STŘED."""
        surface = font.render(text, True, color)
        self.screen.blit(surface, surface.get_rect(center=(x, y)))

    def title(self, text):
        self.text(text, self.title_font, config.GREEN, config.CENTER_X, config.TITLE_Y)

    def logo(self):
        self.title("Northstar Incident 84")

    # ---------- tlačítka ----------

    def button(self, text, y, name=None):
        """Nakreslí tlačítko a vrátí jeho obdélník (aby šlo poznat kliknutí).
        Bez jména (name=None) je to jen popisek, na myš nereaguje."""

        rect = pygame.Rect(
            config.BUTTON_X,
            y,
            self.button_font.size(text)[0],
            config.BUTTON_HEIGHT,
        )

        is_clicked = name is not None and name == self.clicked_button
        is_hovered = name is not None and rect.collidepoint(self.mouse_pos)

        # Barva pozadí tlačítka
        if is_clicked:
            elapsed = pygame.time.get_ticks() - self.click_timer
            blink_on = (elapsed // config.BLINK_SPEED) % 2 == 0
            color = config.CLICK_COLOR if blink_on else config.HOVER
        elif is_hovered:
            color = config.HOVER
        else:
            color = config.BACKGROUND

        pygame.draw.rect(self.screen, color, rect)

        # Šipka vedle tlačítka, na které míříme myší
        if is_hovered and not is_clicked:
            pygame.draw.polygon(
                self.screen,
                config.GREEN,
                [
                    (rect.right + 8, rect.centery),
                    (rect.right + 30, rect.centery - 18),
                    (rect.right + 30, rect.centery + 18),
                ],
            )

        self.text(text, self.button_font, config.GREEN, rect.centerx, rect.centery)
        return rect

    # ---------- animace kliknutí ----------

    def start_click(self, name):
        self.clicked_button = name
        self.click_timer = pygame.time.get_ticks()

    def finished_click(self):
        """Vrátí jméno tlačítka, jakmile dobliká (jinak None)."""

        if self.clicked_button is None:
            return None

        if pygame.time.get_ticks() - self.click_timer >= config.BLINK_DURATION:
            name = self.clicked_button
            self.clicked_button = None
            return name

        return None
