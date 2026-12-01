
import pygame  # načte knihovnu Pygame pro okno, barvy, text a myš


def spust_menu():  # vytvoří funkci, která zapne hlavní menu hry
    pygame.init()  # nastartuje všechny části Pygame
    sirka, vyska = 800, 600  # nastaví šířku a výšku okna v pixelech
    okno = pygame.display.set_mode((sirka, vyska))  # vytvoří samotné herní okno
    pygame.display.set_caption("Zlatý retrívr a kachny - Menu")  # nastaví titulek v horní liště okna
    hodiny = pygame.time.Clock()  # vytvoří časovač, aby hra neběžela moc rychle

    font_nadpis = pygame.font.SysFont("arial", 40, bold=True)  # nastaví velké tučné písmo pro nadpis
    font_tlacitko = pygame.font.SysFont("arial", 28)  # nastaví písmo pro text na tlačítkách
    font_text = pygame.font.SysFont("arial", 22)  # nastaví menší písmo pro informační text

    tlacitko_hrat = pygame.Rect(sirka // 2 - 110, 230, 220, 55)  # vytvoří obdélník pro tlačítko Hrát uprostřed okna
    tlacitko_konec = pygame.Rect(sirka // 2 - 110, 310, 220, 55)  # vytvoří obdélník pro tlačítko Konec pod ním

    stav = "menu"  # uloží aktuální obrazovku ("menu", "hra_priprava" nebo "konec")

    while stav != "konec":  # opakuje dokud hráč nezvolí konec
        hodiny.tick(60)  # omezí běh smyčky na 60 snímků za sekundu
        mys_x, mys_y = pygame.mouse.get_pos()  # zjistí, kde se právě nachází kurzor myši

        for udalost in pygame.event.get():  # projde všechny události (klávesy, myš, zavření okna)
            if udalost.type == pygame.QUIT:  # pokud hráč klikne na křížek vpravo nahoře
                stav = "konec"  # nastaví stav na konec a okno se zavře
            elif udalost.type == pygame.KEYDOWN and udalost.key == pygame.K_ESCAPE:  # pokud zmáčkne klávesu ESC
                if stav == "hra_priprava":  # když je na zkušební obrazovce
                    stav = "menu"  # vrátí se zpět do hlavního menu
                else:  # když už je v menu
                    stav = "konec"  # ukončí program
            elif udalost.type == pygame.MOUSEBUTTONDOWN and udalost.button == 1:  # kliknutí levým tlačítkem myši
                if stav == "menu":  # reaguje na tlačítka jen když je zobrazené menu
                    if tlacitko_hrat.collidepoint((mys_x, mys_y)):  # jestli klikl dovnitř tlačítka Hrát
                        stav = "hra_priprava"  # přepne na obrazovku, že se hra připravuje
                    elif tlacitko_konec.collidepoint((mys_x, mys_y)):  # jestli klikl dovnitř tlačítka Konec
                        stav = "konec"  # ukončí program

        if stav == "menu":  # vykreslování hlavního menu
            okno.fill((215, 236, 205))  # vyplní pozadí světle zelenou barvou (RGB)
            nadpis = font_nadpis.render("Zlatý retrívr a kachny", True, (25, 30, 25))  # připraví obrázek textu nadpisu
            okno.blit(nadpis, nadpis.get_rect(center=(sirka // 2, 130)))  # vykreslí nadpis doprostřed nahoře

            barva_hrat = (238, 185, 52) if tlacitko_hrat.collidepoint((mys_x, mys_y)) else (218, 165, 32)  # zesvětlí tlačítko, když je na něm myš
            pygame.draw.rect(okno, barva_hrat, tlacitko_hrat, border_radius=8)  # nakreslí výplň tlačítka Hrát se zaoblenými rohy
            pygame.draw.rect(okno, (30, 30, 30), tlacitko_hrat, 2, border_radius=8)  # nakreslí tmavý rámeček kolem tlačítka Hrát
            txt_hrat = font_tlacitko.render("Hrát", True, (20, 20, 20))  # připraví nápis "Hrát"
            okno.blit(txt_hrat, txt_hrat.get_rect(center=tlacitko_hrat.center))  # vycentruje nápis "Hrát" doprostřed tlačítka

            barva_konec = (235, 110, 110) if tlacitko_konec.collidepoint((mys_x, mys_y)) else (210, 80, 80)  # zesvětlí tlačítko Konec při najetí myší
            pygame.draw.rect(okno, barva_konec, tlacitko_konec, border_radius=8)  # nakreslí výplň tlačítka Konec
            pygame.draw.rect(okno, (30, 30, 30), tlacitko_konec, 2, border_radius=8)  # nakreslí rámeček kolem tlačítka Konec
            txt_konec = font_tlacitko.render("Konec", True, (255, 255, 255))  # připraví bílý nápis "Konec"
            okno.blit(txt_konec, txt_konec.get_rect(center=tlacitko_konec.center))  # vycentruje nápis "Konec" doprostřed tlačítka

        elif stav == "hra_priprava":  # jednoduchá obrazovka po kliknutí na Hrát (zatím jen ukázka pro 1. bod)
            okno.fill((195, 225, 235))  # vyplní pozadí světle modrou barvou
            info1 = font_nadpis.render("Hra se připravuje", True, (20, 35, 45))  # hlavní text na této obrazovce
            info2 = font_text.render("Zlatý retrívr bude sbírat kachny a vyhýbat se stromům.", True, (20, 35, 45))  # stručný popis tématu
            info3 = font_text.render("Stiskni ESC pro návrat do menu.", True, (50, 70, 85))  # nápověda pro návrat zpět
            okno.blit(info1, info1.get_rect(center=(sirka // 2, 210)))  # vykreslí první řádek
            okno.blit(info2, info2.get_rect(center=(sirka // 2, 270)))  # vykreslí druhý řádek
            okno.blit(info3, info3.get_rect(center=(sirka // 2, 330)))  # vykreslí třetí řádek

        pygame.display.flip()  # zobrazí všechny nakreslené změny na obrazovce

    pygame.quit()  # po ukončení smyčky správně zavře Pygame
