SELECT h.prezdivka,l.nazev,v.skore FROM vysledky v JOIN hraci h ON h.id=v.hrac_id JOIN levely l ON l.id=v.level_id WHERE v.level_id=1 ORDER BY v.skore DESC;
