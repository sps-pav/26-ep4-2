"""
core/sound.py
Zvuky hry: pípnutí při najetí myší, šum na pozadí a hlasitost.
"""

import pygame

import config


class SoundManager:

    def __init__(self):
        self.hover_sound = pygame.mixer.Sound(str(config.SOUNDS_DIR / "beep.wav"))
        self.static_sound = pygame.mixer.Sound(str(config.SOUNDS_DIR / "static.wav"))
        self.static_playing = False

        self.volume = 0.5
        self._apply_volume()

    def _apply_volume(self):
        self.hover_sound.set_volume(min(1.0, self.volume * 0.2))
        self.static_sound.set_volume(min(1.0, self.volume * 2))

    def change_volume(self, amount):
        """Změní hlasitost o 'amount' (např. 0.1 nebo -0.1), drží ji v 0 až 1."""
        self.volume = round(max(0.0, min(1.0, self.volume + amount)), 2)
        self._apply_volume()

    def play_hover(self):
        self.hover_sound.play()

    def update_static(self, in_game):
        """Šum hraje všude kromě samotné hry."""

        if not in_game and not self.static_playing:
            self.static_sound.play(-1)           # -1 = opakovat pořád dokola
            self.static_playing = True

        elif in_game and self.static_playing:
            self.static_sound.stop()
            self.static_playing = False
