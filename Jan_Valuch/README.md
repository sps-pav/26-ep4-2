## ER Diagram databáze

```mermaid
erDiagram
    UZIVATEL ||--o{ OBJEDNAVKA : vytváří
    KATEGORIE ||--o{ PRODUKT : obsahuje
    OBJEDNAVKA ||--|{ POLOZKA_OBJEDNAVKY : obsahuje
    PRODUKT ||--o{ POLOZKA_OBJEDNAVKY : je_v

    UZIVATEL {
        int id PK
        string jmeno
        string email
        string heslo
    }

    KATEGORIE {
        int id PK
        string nazev
    }

    PRODUKT {
        int id PK
        string nazev
        text popis
        real cena
        string obrazek
        int id_kategorie FK
    }

    OBJEDNAVKA {
        int id PK
        int id_uzivatel FK
        string datum
        real celkova_cena
    }

    POLOZKA_OBJEDNAVKY {
        int id PK
        int id_objednavka FK
        int id_produkt FK
        int pocet
        real cena_v_dobe_nakupu
    }
