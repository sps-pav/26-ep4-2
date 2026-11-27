INSERT OR IGNORE INTO levely(id,nazev,obtiznost) VALUES(2,'Budouci level 2',2),(3,'Budouci level 3',3);
INSERT OR IGNORE INTO hraci(id,prezdivka,heslo_hash) VALUES(1,'demo1','disabled'),(2,'demo2','disabled'),(3,'demo3','disabled');
INSERT OR IGNORE INTO vysledky(id,hrac_id,level_id,skore,cas_hry) VALUES(-1,1,1,100,30),(-2,2,1,200,40),(-3,3,1,300,50);
