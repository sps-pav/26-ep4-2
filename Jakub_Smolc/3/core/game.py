"""
core/game.py
Srdce hry: třída Game drží stav a každý snímek dělá pořád totéž:

    1. smaž obrazovku
    2. zpracuj klávesy a myš
    3. nech aktuální scénu (scenes/) nakreslit se
    4. přidej VHS efekt a zobraz výsledek

Jak to celé funguje:
- hra je vždy v jednom "stavu" (game.state), třeba menu nebo nastavení
- ke každému stavu patří jedna scéna = jeden soubor ve složce scenes/
- scéna umí: draw()      (nakreslit se a vrátit tlačítka)
             on_click()  (co se stane po kliknutí na tlačítko) - nepovinné
             on_key()    (co se stane po stisku klávesy)       - nepovinné
"""

import pygame

import config
from core.overlay import VideoOverlay
from core.sound import SoundManager
from core.ui import UI
from scenes import SCENES


class Game:

    def __init__(self):

        # Okno: SCALED zvětší obraz na celou obrazovku
        # a samo přepočítá i pozici myši
        self.screen = pygame.display.set_mode(
            (config.WIDTH, config.HEIGHT),
            pygame.FULLSCREEN | pygame.SCALED,
        )
        pygame.display.set_caption("Northstar Incident 84")
        self.clock = pygame.time.Clock()

        # Pomocníci
        self.ui = UI(self.screen)
        self.sound = SoundManager()
        self.overlay = VideoOverlay(
            config.VIDEOS_DIR / "vhs_noise.mp4",
            (config.WIDTH, config.HEIGHT),
            alpha=0.5,
        )

        # Stav hry
        self.state = config.AUTH
        self.running = True
        self.user = None            # id přihlášeného hráče
        self.pin = ""               # co hráč zrovna píše do políčka
        self.message = ""           # chybová hláška na obrazovce
        self.state_start = 0        # kdy začala aktuální obrazovka

        self.buttons = {}           # tlačítka aktuální scény {jméno: obdélník}
        self.previous_hovered = None

    # ==========================================
    # PŘEPNUTÍ OBRAZOVKY
    # ==========================================

    def go_to(self, state, message=""):
        """Přepne na jinou obrazovku (a vyčistí PIN a hlášku)."""
        self.state = state
        self.message = message
        self.pin = ""
        self.state_start = pygame.time.get_ticks()

    # ==========================================
    # HLAVNÍ SMYČKA
    # ==========================================

    def run(self):
        while self.running:
            self.frame()

    def frame(self):
        """Jeden snímek hry (děje se 60x za vteřinu)."""

        scene = SCENES[self.state]

        self.screen.fill(config.BACKGROUND)
        self.ui.mouse_pos = pygame.mouse.get_pos()

        self.sound.update_static(in_game=(self.state == config.GAME))
        self.handle_events(scene)
        self.check_finished_click(scene)
        self.check_login_timer()

        # Scénu bereme znovu, protože ji klik nebo klávesa mohly právě přepnout
        scene = SCENES[self.state]
        self.buttons = scene.draw(self)

        self.play_hover_sound()

        self.overlay.draw(self.screen)       # VHS efekt úplně nakonec
        pygame.display.flip()                # ukáže hotový snímek
        self.clock.tick(config.FPS)

    # ==========================================
    # VSTUP (klávesnice, myš)
    # ==========================================

    def handle_events(self, scene):

        for event in pygame.event.get():

            if event.type == pygame.QUIT:                 # křížek okna
                self.running = False

            elif event.type == pygame.KEYDOWN:
                on_key = getattr(scene, "on_key", None)
                if on_key is not None:
                    on_key(self, event)

            elif (
                event.type == pygame.MOUSEBUTTONDOWN
                and event.button == 1                     # levé tlačítko
                and self.ui.clicked_button is None        # žádné jiné zrovna nebliká
            ):
                for name, rect in self.buttons.items():
                    if rect.collidepoint(event.pos):
                        self.ui.start_click(name)
                        break

    def check_finished_click(self, scene):
        """Až tlačítko dobliká, zavolá se on_click dané scény."""

        name = self.ui.finished_click()
        if name is None:
            return

        on_click = getattr(scene, "on_click", None)
        if on_click is not None:
            on_click(self, name)

    # ==========================================
    # OSTATNÍ
    # ==========================================

    def check_login_timer(self):
        """Po "login_successful" hra po chvíli sama přejde do menu."""

        if self.state != config.LOGIN_OK:
            return

        if pygame.time.get_ticks() - self.state_start >= config.LOGIN_OK_DURATION:
            self.go_to(config.MENU)

    def play_hover_sound(self):
        """Pípne, když myš najede na nové tlačítko."""

        hovered = None

        if self.ui.clicked_button is None:
            for name, rect in self.buttons.items():
                if rect.collidepoint(self.ui.mouse_pos):
                    hovered = name
                    break

        if hovered is not None and hovered != self.previous_hovered:
            self.sound.play_hover()

        self.previous_hovered = hovered
