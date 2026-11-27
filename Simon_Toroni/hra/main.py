import pygame

pygame.init()
screen = pygame.display.set_mode((800, 600))
pygame.display.set_caption("Lovec mincí")
clock = pygame.time.Clock()
font = pygame.font.SysFont("arial", 40)

# tlačítka v menu
tlacitko_hrat = pygame.Rect(300, 200, 200, 70)
tlacitko_konec = pygame.Rect(300, 320, 200, 70)

stav = "menu"
running = True

while running:
    for event in pygame.event.get():
        if event.type == pygame.QUIT:
            running = False

        # kliknutí v menu
        if event.type == pygame.MOUSEBUTTONDOWN and stav == "menu":
            if tlacitko_hrat.collidepoint(event.pos):
                stav = "hra"
            if tlacitko_konec.collidepoint(event.pos):
                # DOPLŇ 2: ukonči smyčku
                running = False

    # kreslení
    if stav == "menu":
        screen.fill((30, 30, 60))
        pygame.draw.rect(screen, (70, 130, 180), tlacitko_hrat)
        text = font.render("Hrát", True, (255, 255, 255))
        screen.blit(text, (tlacitko_hrat.x + 60, tlacitko_hrat.y + 12))

        # DOPLŇ 3: nakresli tlačítko Konec a jeho text (stejně jako Hrát)

    elif stav == "hra":
        screen.fill((20, 100, 40))   # zatím jen zelená plocha

    pygame.display.flip()
    clock.tick(60)

pygame.quit()