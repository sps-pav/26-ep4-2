import os
import pygame

pygame.init()

# Vytvoření okna
screen = pygame.display.set_mode((800, 600))
pygame.display.set_caption("COIN HUNT")

clock = pygame.time.Clock()

# Font
font = pygame.font.SysFont("arial", 40)

# Barvy
bila = (255, 255, 255)
cerna = (0, 0, 0)
modra = (60, 120, 200)
cervena = (200, 60, 60)

# Načtení loga hry
logo = pygame.image.load(__file__.replace("main.py", "logo.png"))

# Výpočet nových rozměrů při zachování poměru stran
sirka = 400
vyska = int(logo.get_height() * (sirka / logo.get_width()))

# Změna velikosti loga
logo = pygame.transform.scale(logo, (sirka, vyska))

# Tlačítka
tlacitko_play = pygame.Rect(300, 320, 200, 70)
tlacitko_quit = pygame.Rect(300, 420, 200, 70)

# Stav hry
stav = "menu"
running = True

while running:

    # Zpracování událostí
    for event in pygame.event.get():

        if event.type == pygame.QUIT:
            running = False

        # Kliknutí myší
        if event.type == pygame.MOUSEBUTTONDOWN:

            if stav == "menu":

                # Tlačítko PLAY
                if tlacitko_play.collidepoint(event.pos):
                    running = False

                # Tlačítko QUIT
                if tlacitko_quit.collidepoint(event.pos):
                    running = False

    # MENU
    if stav == "menu":

        # Pozadí
        screen.fill(bila)

        # Logo hry
        screen.blit(logo, (200, 150))

        # Tlačítko PLAY
        pygame.draw.rect(screen, cerna, tlacitko_play)

        text_play = font.render("PLAY", True, bila)
        screen.blit(text_play, (350, 330))

        # Tlačítko QUIT
        pygame.draw.rect(screen, cervena, tlacitko_quit)

        text_quit = font.render("QUIT", True, bila)
        screen.blit(text_quit, (350, 430))

    # Aktualizace obrazovky
    pygame.display.flip()

    clock.tick(60)

# Ukončení pygame
pygame.quit()