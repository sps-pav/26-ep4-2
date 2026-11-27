"""SLAYWORLD – základní arkádová hra."""
import sys, random, time
from pathlib import Path
from collections import deque
import pygame
sys.path.insert(0,str(Path(__file__).resolve().parents[1]))
from db_config import connect
pygame.init()
T=36
MAP=[
'#####################',
'#.........#.........#',
'#.###.###.#.###.###.#',
'#...................#',
'#.###.#.#####.#.###.#',
'#.....#...#...#.....#',
'###.#.###.#.###.#.###',
'#...#...........#...#',
'#.#####.#####.#####.#',
'#...................#',
'#.###.#.#####.#.###.#',
'#.....#...#...#.....#',
'#.#######.#.#######.#',
'#...................#',
'#####################']
W,H=21*T,15*T+76
screen=pygame.display.set_mode((W,H)); pygame.display.set_caption('SLAYWORLD')
font=pygame.font.SysFont('arial',22); small=pygame.font.SysFont('arial',17)
clock=pygame.time.Clock(); assets=Path(__file__).parent/'assets'
def sprite(name,size):
    im=pygame.image.load(str(assets/(name+'.png'))).convert_alpha()
    if name=='powerup':
        im=pygame.transform.scale(im,(max(1,size*im.get_width()//im.get_height()),size)); return im
    im=pygame.transform.smoothscale(im,(size,size)); mask=pygame.Surface((size,size),pygame.SRCALPHA); pygame.draw.circle(mask,(255,255,255,255),(size//2,size//2),size//2); im.blit(mask,(0,0),special_flags=pygame.BLEND_RGBA_MULT); return im
pics={n:sprite(n,s) for n,s in [('player',34),('blue',16),('green',22),('powerup',30)]+[(f'enemy{i}',32) for i in range(1,6)]}
menu=pygame.transform.smoothscale(pygame.image.load(str(assets/'menu.png')),(H,H))
D=[(1,0),(-1,0),(0,1),(0,-1)]
def neighbors(p):
    return [(p[0]+dx,p[1]+dy) for dx,dy in D if MAP[p[1]+dy][p[0]+dx]!='#']
def next_step(p,target):
    q=deque([(p,p)]); seen={p}
    while q:
        cell,first=q.popleft()
        if cell==target:return first
        for n in neighbors(cell):
            if n not in seen:seen.add(n);q.append((n,n if cell==p else first))
    return p
def label(s,x,y,f=font):screen.blit(f.render(s,True,(225,225,225)),(x,y))
def draw(n,p):
    im=pics[n]; screen.blit(im,im.get_rect(center=(p[0]*T+T//2,p[1]*T+76+T//2)))
starts=[(19,13),(1,13),(19,1),(10,7),(1,9)]
def reset():
    global player,enemies,items,score,lives,boost,slow,grace,elapsed,pt,et,direction
    player=(1,1);enemies=starts.copy();items={(x,y):'blue' for y,row in enumerate(MAP) for x,c in enumerate(row) if c=='.' and (x,y)!=player}
    for p in [(19,3),(1,11),(10,13)]:items[p]='green'
    for p in [(1,3),(19,11)]:items[p]='powerup'
    score=0;lives=3;boost=slow=grace=elapsed=pt=et=0;direction=(0,0)
def save():
    try:
        with connect() as db:
            c = db.cursor()
            c.execute('SELECT id FROM hraci WHERE prezdivka=?',(name,)); row=c.fetchone()
            if not row:return 'Hráč nenalezen – registruj se na webu.'
            c.execute('INSERT INTO vysledky(hrac_id,level_id,skore,cas_hry) VALUES(?,1,?,?)',(row[0],score,int(elapsed)));db.commit()
        return 'Výsledek uložen.'
    except Exception:return 'Databáze nedostupná – výsledek neuložen.'
state='menu';name='host';message='';running=True;reset()
keys={pygame.K_w:(0,-1),pygame.K_UP:(0,-1),pygame.K_s:(0,1),pygame.K_DOWN:(0,1),pygame.K_a:(-1,0),pygame.K_LEFT:(-1,0),pygame.K_d:(1,0),pygame.K_RIGHT:(1,0)}
while running:
    dt=min(clock.tick(60)/1000,.05)
    for e in pygame.event.get():
        if e.type==pygame.QUIT:running=False
        if e.type==pygame.KEYDOWN:
            if state=='menu':
                if e.key==pygame.K_RETURN:state='name'
                elif e.key==pygame.K_ESCAPE:running=False
            elif state=='name':
                if e.key==pygame.K_RETURN and name.strip():reset();state='game'
                elif e.key==pygame.K_BACKSPACE:name=name[:-1]
                elif e.key==pygame.K_ESCAPE:state='menu'
                elif e.unicode.isprintable() and len(name)<32:name+=e.unicode
            elif state=='game':
                if e.key==pygame.K_ESCAPE:state='pause'
                if e.key in keys:direction=keys[e.key]
            elif state=='pause' and e.key==pygame.K_ESCAPE:state='game'
            elif state in ('end','help','rank','settings') and e.key==pygame.K_ESCAPE:state='menu'
        if state=='menu' and e.type==pygame.MOUSEBUTTONDOWN and e.button==1:
            x,y=e.pos
            if (W-H)//2+H*.37<=x<=(W-H)//2+H*.63:
                for i,st in enumerate(['name','rank','settings','help','quit']):
                    if H*(.176+i*.052)<=y<=H*(.225+i*.052):
                        if st=='quit':running=False
                        else:state=st
                        if st=='rank':
                            try:
                                with connect() as db:
                                    c=db.cursor();c.execute('SELECT h.prezdivka,v.skore FROM vysledky v JOIN hraci h ON h.id=v.hrac_id ORDER BY v.skore DESC LIMIT 10');ranking=c.fetchall()
                            except Exception:ranking=[]
    if state=='game':
        elapsed+=dt;boost=max(0,boost-dt);slow=max(0,slow-dt);grace=max(0,grace-dt);pt+=dt;et+=dt
        if pt>=(.11 if boost else .17):
            pt=0;n=(player[0]+direction[0],player[1]+direction[1]);old=player
            if n in neighbors(player):player=n
            item=items.pop(player,None)
            if item:score+= {'blue':10,'green':50,'powerup':100}[item]
            if item=='green':slow=8
            if item=='powerup':boost=10
        if et>=(.43 if slow else .28):
            et=0
            for i,p in enumerate(enemies):enemies[i]=next_step(p,player) if i==0 or random.random()<.55 else random.choice(neighbors(p))
        if player in enemies and not boost and not grace:
            lives-=1;player=(1,1);enemies=starts.copy();grace=2;direction=(0,0)
        if not lives or not items:message=save();state='end'
    screen.fill((18,19,21))
    if state=='menu':screen.blit(menu,((W-H)//2,0))
    elif state in ('game','pause'):
        label(f'SKÓRE {score}     ŽIVOTY {lives}     BONUS {boost:.1f}s',16,18)
        for y,row in enumerate(MAP):
            for x,c in enumerate(row):
                if c=='#':pygame.draw.rect(screen,(48,50,53),(x*T+2,y*T+78,T-4,T-4),border_radius=4)
        for p,n in items.items():draw(n,p)
        for i,p in enumerate(enemies):draw(f'enemy{i+1}',p)
        # Obrys a šipka odlišují hráče od nepřátel.
        cx, cy = player[0]*T+T//2, player[1]*T+76+T//2
        draw('player',player)
        outline = (255,210,85) if boost else (245,245,245)
        pygame.draw.circle(screen,outline,(cx,cy),18,3)
        pygame.draw.polygon(screen,(125,235,150),[(cx-5,cy-25),(cx+5,cy-25),(cx,cy-19)])
        if state=='pause':label('PAUZA – ESC pokračuje',250,48)
    elif state=='name':label('Přezdívka registrovaná na webu:',40,100);label(name+'_',40,145);label('Enter – hrát / ESC – zpět',40,200)
    elif state=='end':label('VÍTĚZSTVÍ' if not items else 'GAME OVER',40,100);label(f'Skóre: {score}',40,145);label(message,40,190);label('ESC – menu',40,240)
    elif state=='rank':
        label('ŽEBŘÍČEK – ESC zpět',40,30)
        for i,(n,s) in enumerate(ranking):label(f'{i+1}. {n} – {s}',40,75+i*35)
        if not ranking:label('Žádné výsledky nebo nedostupná databáze.',40,100)
    elif state=='help':
        for i,s in enumerate(['WASD / šipky – pohyb','Modrá +10, zelená +50, bonus +100','Bonus: 10 sekund ochrany a rychlosti (fiktivní efekt)','Sesbírej všechny předměty. ESC – pauza / zpět']):label(s,30,70+i*45)
    elif state=='settings':label('Nastavení bude doplněno v lednu. ESC – zpět',30,100)
    pygame.display.flip()
pygame.quit()
