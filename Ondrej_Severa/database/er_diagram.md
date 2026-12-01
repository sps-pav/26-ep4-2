# ER diagram databáze

```mermaid
erDiagram
    UZIVATELE ||--o{ SCOREBOARD : zapisuje_vysledek
    ODZNAKY ||--o{ UZIVATELE_ODZNAKY : ma_odznak
    UZIVATELE ||--o{ UZIVATELE_ODZNAKY : ziskava

    UZIVATELE {
        int id PK "unikátní číslo hráče"
        text jmeno UK "jméno uživatele zadané po dohrání"
        text vytvoreno_dne "datum vytvoření"
    }
    SCOREBOARD {
        int id PK "unikátní číslo záznamu výsledku"
        int uzivatel_id FK "odkaz na konkrétního hráče"
        int skore "dosažené body ze hry"
        int chyceno_kachen "kolik kachen pes sebral"
        text odehrano_dne "kdy byla hra dohraná"
    }
    ODZNAKY {
        int id PK "unikátní číslo odznaku"
        text nazev UK "název odznaku"
    }
    UZIVATELE_ODZNAKY {
        int uzivatel_id FK "odkaz na hráče"
        int odznak_id FK "odkaz na odznak"
        text ziskano_dne "kdy hráč odznak získal"
    }
