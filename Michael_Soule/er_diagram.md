# ER diagram a vztahy v databázi – AutoBar

Databáze je navržena v 3. normální formě (3NF) a obsahuje celkem **8 tabulek**. Nákupní košík se v databázi neukládá – je řešen v uživatelské `session` na straně serveru a do databáze se zapisuje až závazná objednávka/rezervace.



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
