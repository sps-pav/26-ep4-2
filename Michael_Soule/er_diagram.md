# ER diagram a vztahy v databázi – AutoBar

Databáze je navržena v 3. normální formě (3NF) a obsahuje celkem **8 tabulek**. Nákupní košík se v databázi neukládá – je řešen v uživatelské `session` na straně serveru a do databáze se zapisuje až závazná objednávka/rezervace.

## ER diagram (Mermaid)

```mermaid
erDiagram
    UZIVATELE ||--o{ OBJEDNAVKY : "vytváří"
    OBJEDNAVKY ||--|{ POLOZKY_OBJEDNAVKY : "obsahuje"
    VOZY ||--o{ POLOZKY_OBJEDNAVKY : "je v"
    ZNACKY ||--o{ VOZY : "označuje"
    KAROSERIE ||--o{ VOZY : "kategorizuje"
    VOZY ||--o{ VUZ_VYBAVA : "má"
    VYBAVA ||--o{ VUZ_VYBAVA : "patří k"

    UZIVATELE {
        int id PK
        varchar jmeno
        varchar prijmeni
        varchar email UK
        varchar telefon
        varchar heslo_hash
        enum role
        timestamp vytvoreno
    }

    ZNACKY {
        int id PK
        varchar nazev UK
    }

    KAROSERIE {
        int id PK
        varchar nazev UK
    }

    VOZY {
        int id PK
        int znacka_id FK
        int karoserie_id FK
        varchar nazev
        int rok_vyroby
        int najezd_km
        enum palivo
        enum prevodovka
        varchar vin UK
        int cena_kc
        text popis
        varchar obrazek
        enum stav
        timestamp vytvoreno
    }

    VYBAVA {
        int id PK
        varchar nazev UK
    }

    VUZ_VYBAVA {
        int vuz_id PK,FK
        int vybava_id PK,FK
    }

    OBJEDNAVKY {
        int id PK
        int uzivatel_id FK
        timestamp datum_vytvoreni
        enum zpusob_platby
        enum stav
        text poznamka
    }

    POLOZKY_OBJEDNAVKY {
        int id PK
        int objednavka_id FK
        int vuz_id FK
        int cena_v_dobe_nakupu_kc
    }
```

## Tabulka vztahů

| Tabulka A | Vztah | Tabulka B | Popis vztahu a integritních omezení (`ON DELETE`) |
| :--- | :---: | :--- | :--- |
| `znacky` | **1 : N** | `vozy` | Jedna značka má více vozů. `RESTRICT` brání smazání značky, pokud existují její vozy. |
| `karoserie` | **1 : N** | `vozy` | Jeden typ karoserie je přiřazen více vozům. `RESTRICT` brání smazání používané karoserie. |
| `vozy` | **1 : N** | `vuz_vybava` | Jeden vůz má více prvků výbavy. `CASCADE` smaže vazby při smazání vozu. |
| `vybava` | **1 : N** | `vuz_vybava` | Jeden prvek výbavy je u více vozů (společně s `vozy` tvoří vazbu **M : N**). `RESTRICT` chrání číselník. |
| `uzivatele` | **1 : N** | `objednavky` | Jeden přihlášený uživatel může mít více objednávek. `RESTRICT` brání smazání zákazníka s historií objednávek. |
| `objednavky` | **1 : N** | `polozky_objednavky` | Jedna objednávka obsahuje 1 až N položek. `CASCADE` smaže položky při smazání celé objednávky. |
| `vozy` | **1 : N** | `polozky_objednavky` | Vůz může být v historii objednávek. `RESTRICT` brání smazání vozu, který již byl objednán; cena je fixována v `cena_v_dobe_nakupu_kc`. |
