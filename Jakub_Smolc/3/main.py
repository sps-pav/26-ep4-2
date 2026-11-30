"""
main.py
Tímhle souborem se hra spouští:  python main.py

Je schválně krátký - jen zapne pygame a pustí hru.
Všechno ostatní je ve složkách core/ (motor hry), scenes/ (obrazovky)
a database/ (přihlášení PINem).
"""

import sys
sys.dont_write_bytecode = True
import pygame

from core.game import Game


def main():
    pygame.init()          # zapne pygame (grafiku, zvuk, ...)
    Game().run()           # vytvoří hru a točí ji, dokud se nezavře
    pygame.quit()
    sys.exit()

if __name__ == "__main__":
    main()
