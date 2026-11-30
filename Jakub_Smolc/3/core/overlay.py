"""
core/overlay.py
VHS efekt: přehrává černé video se šumem přes celou hru.
"""

import cv2
import pygame


class VideoOverlay:

    def __init__(self, path, size, alpha=0.5):
        self.cap = cv2.VideoCapture(str(path))
        self.size = size
        self.alpha = alpha                       # 0.0 až 1.0 = síla efektu
        self.fps = self.cap.get(cv2.CAP_PROP_FPS) or 30
        self.last_frame_time = 0
        self.surface = None                      # aktuální snímek videa

    def _read_frame(self):
        """Načte další snímek videa a převede ho na obrázek pro pygame."""

        ok, frame = self.cap.read()

        if not ok:                               # video skončilo -> od začátku
            self.cap.set(cv2.CAP_PROP_POS_FRAMES, 0)
            ok, frame = self.cap.read()
            if not ok:
                return None

        frame = cv2.resize(frame, self.size)
        frame = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)
        surface = pygame.image.frombuffer(frame.tobytes(), self.size, "RGB")

        # Ztlumení videa (aby efekt nebyl moc silný)
        v = int(255 * self.alpha)
        surface.fill((v, v, v), special_flags=pygame.BLEND_MULT)
        return surface

    def draw(self, screen):
        now = pygame.time.get_ticks()

        # Nový snímek jen podle skutečného FPS videa
        if self.surface is None or now - self.last_frame_time >= 1000 / self.fps:
            new = self._read_frame()
            if new is not None:
                self.surface = new
            self.last_frame_time = now

        if self.surface is not None:
            # BLEND_ADD = barvy videa se sečtou s tím, co už je na obrazovce
            screen.blit(self.surface, (0, 0), special_flags=pygame.BLEND_ADD)
