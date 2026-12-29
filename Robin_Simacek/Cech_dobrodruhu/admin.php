<?php
// Zapne přísnou kontrolu typů (musí být úplně první příkaz v souboru, UTF-8 bez BOM)
declare(strict_types=1);

// Spustí session, pokud ještě není aktivní
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Načte připojení k SQLite databázi přes PDO
require_once __DIR__ . '/includes/db.php';

if (!isset($db) && isset($pdo)) {
    $db = $pdo;
}
if (!isset($db) && function_exists('db')) {
    $db = db();
}
if (!isset($db)) {
    http_response_code(500);
    exit('Chyba připojení k databázi.');
}

// Autorizace: přístup má pouze administrátor (id_role === 2)
$jeAdmin = (int)($_SESSION['id_role'] ?? 0) === 2;
if (!$jeAdmin) {
    http_response_code(403);
    exit('Přístup odepřen – správa obchodu je pouze pro administrátora.');
}

// CSRF token pro ochranu POST formulářů
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$chyby = [];
$zprava = '';

// Číselník stavů objednávky
$povoleneStavy = [
    'nova'          => 'Nová',
    'zpracovava_se' => 'Zpracovává se',
    'odeslana'      => 'Odeslaná',
    'dorucena'      => 'Doručená',
    'zrusena'       => 'Zrušená',
];

// Kontrola volitelných sloupců ve schématu databáze
$cols = $db->query('PRAGMA table_info(produkty)')->fetchAll(PDO::FETCH_COLUMN, 1);
$maAktivni = in_array('aktivni', $cols, true);
$maPopis = in_array('popis', $cols, true);
$maObrazek = in_array('obrazek', $cols, true);
$maIdKategorie = in_array('id_kategorie', $cols, true);

$objCols = $db->query('PRAGMA table_info(objednavky)')->fetchAll(PDO::FETCH_COLUMN, 1);
$maSkladOdecten = in_array('sklad_odecten', $objCols, true);

// Načtení kategorií
$kategorie = [];
try {
    $kategorie = $db->query('SELECT id_kategorie, nazev FROM kategorie ORDER BY nazev ASC')->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $chyby[] = 'Upozornění: tabulku kategorií se nepodařilo načíst (' . $e->getMessage() . ').';
}

// Zpracování POST akcí v administraci
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals((string)$_SESSION['csrf_token'], $token)) {
        $chyby[] = 'Neplatný bezpečnostní token. Obnovte stránku a zkuste to znovu.';
    } else {
        $akce = (string)($_POST['akce'] ?? '');

        if ($akce === 'zmenit_stav_objednavky') {
            $idObj = (int)($_POST['id_objednavky'] ?? 0);
            $novyStav = (string)($_POST['stav'] ?? '');

            if ($idObj <= 0 || !array_key_exists($novyStav, $povoleneStavy)) {
                $chyby[] = 'Neplatná objednávka nebo stav.';
            } else {
                try {
                    $db->exec('PRAGMA foreign_keys = ON');
                    $db->beginTransaction();

                    $sqlObj = $maSkladOdecten
                        ? 'SELECT stav, sklad_odecten FROM objednavky WHERE id_objednavky = :id'
                        : 'SELECT stav, 1 AS sklad_odecten FROM objednavky WHERE id_objednavky = :id';
                    $stmtObj = $db->prepare($sqlObj);
                    $stmtObj->execute([':id' => $idObj]);
                    $obj = $stmtObj->fetch(PDO::FETCH_ASSOC);

                    if (!$obj) {
                        throw new RuntimeException('Objednávka #' . $idObj . ' neexistuje.');
                    }

                    $skladOdecten = (int)$obj['sklad_odecten'];

                    $stmtItems = $db->prepare('
                        SELECT po.id_produktu, po.mnozstvi, p.nazev, p.pocet_skladem
                        FROM polozky_objednavky po
                        JOIN produkty p ON p.id_produktu = po.id_produktu
                        WHERE po.id_objednavky = :id
                    ');
                    $stmtItems->execute([':id' => $idObj]);
                    $items = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

                    // Při zrušení vrátí sklad, při obnovení ze zrušené objednávky sklad znovu odečte
                    if ($novyStav === 'zrusena' && $skladOdecten === 1) {
                        $stmtPlus = $db->prepare('
                            UPDATE produkty SET pocet_skladem = pocet_skladem + :qty WHERE id_produktu = :id
                        ');
                        foreach ($items as $item) {
                            $stmtPlus->execute([
                                ':qty' => (int)$item['mnozstvi'],
                                ':id'  => (int)$item['id_produktu'],
                            ]);
                        }
                        $skladOdecten = 0;
                    } elseif ($novyStav !== 'zrusena' && $skladOdecten === 0) {
                        $stmtMinus = $db->prepare('
                            UPDATE produkty
                            SET pocet_skladem = pocet_skladem - :qty
                            WHERE id_produktu = :id AND pocet_skladem >= :qty
                        ');
                        foreach ($items as $item) {
                            $qty = (int)$item['mnozstvi'];
                            $stmtMinus->execute([
                                ':qty' => $qty,
                                ':id'  => (int)$item['id_produktu'],
                            ]);
                            if ($stmtMinus->rowCount() !== 1) {
                                throw new RuntimeException(
                                    'Nedostatek zboží skladem pro obnovení objednávky u „' . (string)$item['nazev'] . '“.'
                                );
                            }
                        }
                        $skladOdecten = 1;
                    }

                    if ($maSkladOdecten) {
                        $stmtUpd = $db->prepare('
                            UPDATE objednavky SET stav = :stav, sklad_odecten = :sklad WHERE id_objednavky = :id
                        ');
                        $stmtUpd->execute([
                            ':stav'  => $novyStav,
                            ':sklad' => $skladOdecten,
                            ':id'    => $idObj,
                        ]);
                    } else {
                        $stmtUpd = $db->prepare('UPDATE objednavky SET stav = :stav WHERE id_objednavky = :id');
                        $stmtUpd->execute([':stav' => $novyStav, ':id' => $idObj]);
                    }

                    $db->commit();
                    $zprava = 'Stav objednávky #' . $idObj . ' byl změněn na „' . $povoleneStavy[$novyStav] . '“.';
                } catch (Throwable $e) {
                    if ($db->inTransaction()) {
                        $db->rollBack();
                    }
                    $chyby[] = $e->getMessage();
                }
            }
        } elseif ($akce === 'smazat') {
            $idProduktu = (int)($_POST['id_produktu'] ?? 0);
            if ($idProduktu <= 0) {
                $chyby[] = 'Chybějící ID produktu pro odebrání.';
            } else {
                try {
                    $stmtDel = $db->prepare('DELETE FROM produkty WHERE id_produktu = :id');
                    $stmtDel->execute([':id' => $idProduktu]);

                    if ($stmtDel->rowCount() > 0) {
                        $zprava = 'Produkt #' . $idProduktu . ' byl odebrán z databáze.';
                    } else {
                        $chyby[] = 'Produkt #' . $idProduktu . ' nebyl nalezen.';
                    }
                } catch (PDOException $e) {
                    if ($maAktivni) {
                        $stmtHide = $db->prepare('UPDATE produkty SET aktivni = 0 WHERE id_produktu = :id');
                        $stmtHide->execute([':id' => $idProduktu]);
                        $zprava = 'Produkt #' . $idProduktu . ' je navázán na objednávky, proto byl skryt z katalogu.';
                    } else {
                        $chyby[] = 'Produkt nelze smazat, protože je navázán na jiné záznamy.';
                    }
                }
            }
        } else {
            $idProduktu = (int)($_POST['id_produktu'] ?? 0);
            $idKategorie = (int)($_POST['id_kategorie'] ?? 0);
            $nazev = trim((string)($_POST['nazev'] ?? ''));
            $cenaKc = (float)str_replace(',', '.', (string)($_POST['cena_kc'] ?? '-1'));
            $cenaHaleru = (int)round($cenaKc * 100);
            $pocetSkladem = (int)($_POST['pocet_skladem'] ?? -1);
            $popis = trim((string)($_POST['popis'] ?? ''));
            $aktivni = isset($_POST['aktivni']) ? 1 : 0;

            if ($maIdKategorie && $idKategorie <= 0) {
                $chyby[] = 'Vyber kategorii produktu.';
            }
            if ($nazev === '') {
                $chyby[] = 'Vyplň název produktu.';
            }
            if ($cenaKc < 0) {
                $chyby[] = 'Cena nesmí být záporná.';
            }
            if ($pocetSkladem < 0) {
                $chyby[] = 'Počet skladem nesmí být záporný.';
            }

            if (empty($chyby)) {
                try {
                    if ($akce === 'pridat') {
                        $fields = ['nazev', 'cena', 'pocet_skladem'];
                        $placeholders = [':nazev', ':cena', ':sklad'];
                        $params = [
                            ':nazev' => $nazev,
                            ':cena'  => $cenaHaleru,
                            ':sklad' => $pocetSkladem,
                        ];

                        if ($maIdKategorie) {
                            $fields[] = 'id_kategorie';
                            $placeholders[] = ':id_kategorie';
                            $params[':id_kategorie'] = $idKategorie;
                        }
                        if ($maPopis) {
                            $fields[] = 'popis';
                            $placeholders[] = ':popis';
                            $params[':popis'] = $popis;
                        }
                        if ($maObrazek) {
                            $fields[] = 'obrazek';
                            $placeholders[] = ':obrazek';
                            $params[':obrazek'] = '';
                        }
                        if ($maAktivni) {
                            $fields[] = 'aktivni';
                            $placeholders[] = ':aktivni';
                            $params[':aktivni'] = $aktivni;
                        }

                        $sql = sprintf(
                            'INSERT INTO produkty (%s) VALUES (%s)',
                            implode(', ', $fields),
                            implode(', ', $placeholders)
                        );
                        $stmt = $db->prepare($sql);
                        $stmt->execute($params);
                        $zprava = 'Nový produkt byl přidán do katalogu.';
                    } elseif ($akce === 'upravit' && $idProduktu > 0) {
                        $set = ['nazev = :nazev', 'cena = :cena', 'pocet_skladem = :sklad'];
                        $params = [
                            ':id'    => $idProduktu,
                            ':nazev' => $nazev,
                            ':cena'  => $cenaHaleru,
                            ':sklad' => $pocetSkladem,
                        ];

                        if ($maIdKategorie) {
                            $set[] = 'id_kategorie = :id_kategorie';
                            $params[':id_kategorie'] = $idKategorie;
                        }
                        if ($maPopis) {
                            $set[] = 'popis = :popis';
                            $params[':popis'] = $popis;
                        }
                        if ($maAktivni) {
                            $set[] = 'aktivni = :aktivni';
                            $params[':aktivni'] = $aktivni;
                        }

                        $sql = 'UPDATE produkty SET ' . implode(', ', $set) . ' WHERE id_produktu = :id';
                        $stmt = $db->prepare($sql);
                        $stmt->execute($params);
                        $zprava = 'Produkt #' . $idProduktu . ' byl upraven.';
                    }
                } catch (PDOException $e) {
                    $chyby[] = 'Chyba při ukládání do databáze: ' . $e->getMessage();
                }
            }
        }
    }
}

// Načtení produktu pro režim úpravy (?edit=ID)
$upravitId = (int)($_GET['edit'] ?? 0);
$editProdukt = null;
if ($upravitId > 0) {
    $stmtEdit = $db->prepare('SELECT * FROM produkty WHERE id_produktu = :id LIMIT 1');
    $stmtEdit->execute([':id' => $upravitId]);
    $editProdukt = $stmtEdit->fetch(PDO::FETCH_ASSOC) ?: null;
}

$vybranaKategorie = (int)($_POST['id_kategorie'] ?? ($editProdukt['id_kategorie'] ?? ($kategorie[0]['id_kategorie'] ?? 0)));

// Statistika 1: tržby podle kategorie (mimo zrušené objednávky)
$trzbyKategorie = $db->query("
    SELECT
        k.nazev AS kategorie,
        COUNT(DISTINCT o.id_objednavky) AS pocet_objednavek,
        COALESCE(SUM(po.mnozstvi * po.cena_v_dobe_objednavky), 0) AS trzby_halere
    FROM kategorie k
    LEFT JOIN produkty p ON p.id_kategorie = k.id_kategorie
    LEFT JOIN polozky_objednavky po ON po.id_produktu = p.id_produktu
    LEFT JOIN objednavky o ON o.id_objednavky = po.id_objednavky AND o.stav != 'zrusena'
    GROUP BY k.id_kategorie, k.nazev
    ORDER BY trzby_halere DESC, k.nazev ASC
")->fetchAll(PDO::FETCH_ASSOC);

// Statistika 2: nejprodávanější produkty
$topProdukty = $db->query("
    SELECT
        p.nazev,
        COALESCE(SUM(po.mnozstvi), 0) AS prodano_ks,
        COALESCE(SUM(po.mnozstvi * po.cena_v_dobe_objednavky), 0) AS trzby_halere
    FROM produkty p
    LEFT JOIN polozky_objednavky po ON po.id_produktu = p.id_produktu
    LEFT JOIN objednavky o ON o.id_objednavky = po.id_objednavky AND o.stav != 'zrusena'
    GROUP BY p.id_produktu, p.nazev
    ORDER BY prodano_ks DESC, p.nazev ASC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Přehled objednávek přes VIEW v_prehled_objednavek
$objednavkyAdmin = $db->query('
    SELECT * FROM v_prehled_objednavek ORDER BY id_objednavky DESC
')->fetchAll(PDO::FETCH_ASSOC);

// Produkty pro správu
$produkty = $db->query('
    SELECT p.*, k.nazev AS kategorie_nazev
    FROM produkty p
    LEFT JOIN kategorie k ON k.id_kategorie = p.id_kategorie
    ORDER BY p.id_produktu DESC
')->fetchAll(PDO::FETCH_ASSOC);

$editCenaKc = isset($editProdukt['cena']) ? ((int)$editProdukt['cena']) / 100 : 0;
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrace | Cech dobrodruhů</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <?php if ($zprava !== ''): ?>
        <div class="zprava-ok"><?= htmlspecialchars($zprava, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if (!empty($chyby)): ?>
        <div class="zprava-chyba">
            <ul>
                <?php foreach ($chyby as $ch): ?>
                    <li><?= htmlspecialchars($ch, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <section class="uvod">
        <h2>Přehled a statistiky</h2>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 20px;">
            <div>
                <h3>Tržby podle kategorie</h3>
                <table>
                    <thead>
                        <tr><th>Kategorie</th><th>Objednávek</th><th>Tržby</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trzbyKategorie as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)$r['kategorie'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int)$r['pocet_objednavek'] ?></td>
                                <td><?= number_format(((int)$r['trzby_halere']) / 100, 2, ',', ' ') ?> Kč</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div>
                <h3>Nejprodávanější produkty</h3>
                <table>
                    <thead>
                        <tr><th>Produkt</th><th>Prodáno</th><th>Tržby</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topProdukty as $r): ?>
                            <tr>
                                <td><?= htmlspecialchars((string)$r['nazev'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= (int)$r['prodano_ks'] ?> ks</td>
                                <td><?= number_format(((int)$r['trzby_halere']) / 100, 2, ',', ' ') ?> Kč</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="uvod">
        <h2>Správa objednávek</h2>
        <?php if (empty($objednavkyAdmin)): ?>
            <p>Zatím nejsou žádné objednávky.</p>
        <?php else: ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Zákazník</th>
                        <th>Datum</th>
                        <th>Částka</th>
                        <th>Stav</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($objednavkyAdmin as $o): ?>
                        <?php $aktStav = (string)$o['stav']; ?>
                        <tr>
                            <td>#<?= (int)$o['id_objednavky'] ?></td>
                            <td><?= htmlspecialchars((string)$o['zakaznik'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)$o['email'], ENT_QUOTES, 'UTF-8') ?>)</td>
                            <td><?= htmlspecialchars((string)$o['datum'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= number_format(((int)$o['vypoctena_cena']) / 100, 2, ',', ' ') ?> Kč</td>
                            <td>
                                <form method="post" action="admin.php" style="display:inline-flex; gap:6px; align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="akce" value="zmenit_stav_objednavky">
                                    <input type="hidden" name="id_objednavky" value="<?= (int)$o['id_objednavky'] ?>">
                                    <select name="stav">
                                        <?php foreach ($povoleneStavy as $kod => $popis): ?>
                                            <option value="<?= htmlspecialchars($kod, ENT_QUOTES, 'UTF-8') ?>" <?= $aktStav === $kod ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($popis, ENT_QUOTES, 'UTF-8') ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Změnit</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <section class="formular">
        <h2><?= $editProdukt ? 'Úprava produktu #' . (int)$editProdukt['id_produktu'] : 'Přidat nový produkt' ?></h2>
        <form method="post" action="admin.php<?= $editProdukt ? '?edit=' . (int)$editProdukt['id_produktu'] : '' ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="akce" value="<?= $editProdukt ? 'upravit' : 'pridat' ?>">
            <?php if ($editProdukt): ?>
                <input type="hidden" name="id_produktu" value="<?= (int)$editProdukt['id_produktu'] ?>">
            <?php endif; ?>

            <?php if ($maIdKategorie && !empty($kategorie)): ?>
                <label for="id_kategorie">Kategorie:</label>
                <select id="id_kategorie" name="id_kategorie" required>
                    <?php foreach ($kategorie as $kat): ?>
                        <?php $katId = (int)$kat['id_kategorie']; ?>
                        <option value="<?= $katId ?>" <?= $vybranaKategorie === $katId ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string)$kat['nazev'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php endif; ?>

            <label for="nazev">Název:</label>
            <input type="text" id="nazev" name="nazev" value="<?= htmlspecialchars((string)($_POST['nazev'] ?? ($editProdukt['nazev'] ?? '')), ENT_QUOTES, 'UTF-8') ?>" required>

            <label for="cena_kc">Cena (Kč):</label>
            <input type="number" step="0.01" min="0" id="cena_kc" name="cena_kc" value="<?= htmlspecialchars((string)($_POST['cena_kc'] ?? $editCenaKc), ENT_QUOTES, 'UTF-8') ?>" required>

            <label for="pocet_skladem">Počet skladem:</label>
            <input type="number" min="0" id="pocet_skladem" name="pocet_skladem" value="<?= (int)($_POST['pocet_skladem'] ?? ($editProdukt['pocet_skladem'] ?? 0)) ?>" required>

            <?php if ($maPopis): ?>
                <label for="popis">Popis:</label>
                <textarea id="popis" name="popis" rows="3"><?= htmlspecialchars((string)($_POST['popis'] ?? ($editProdukt['popis'] ?? '')), ENT_QUOTES, 'UTF-8') ?></textarea>
            <?php endif; ?>

            <?php if ($maAktivni): ?>
                <label>
                    <input type="checkbox" name="aktivni" value="1" <?= ((int)($editProdukt['aktivni'] ?? 1) === 1) ? 'checked' : '' ?>>
                    Aktivní v katalogu
                </label>
            <?php endif; ?>

            <button type="submit"><?= $editProdukt ? 'Uložit změny' : 'Přidat produkt' ?></button>
            <?php if ($editProdukt): ?>
                <a class="btn" href="admin.php">Zrušit úpravu</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="uvod">
        <h2>Existující produkty</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Kategorie</th>
                    <th>Název</th>
                    <th>Cena</th>
                    <th>Skladem</th>
                    <?php if ($maAktivni): ?><th>Stav</th><?php endif; ?>
                    <th>Akce</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($produkty as $p): ?>
                    <tr>
                        <td><?= (int)$p['id_produktu'] ?></td>
                        <td><?= htmlspecialchars((string)($p['kategorie_nazev'] ?? ('#' . (int)$p['id_kategorie'])), ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string)$p['nazev'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= number_format(((int)$p['cena']) / 100, 2, ',', ' ') ?> Kč</td>
                        <td><?= (int)$p['pocet_skladem'] ?> ks</td>
                        <?php if ($maAktivni): ?>
                            <td><?= ((int)$p['aktivni'] === 1) ? 'Aktivní' : 'Skrytý' ?></td>
                        <?php endif; ?>
                        <td>
                            <a href="admin.php?edit=<?= (int)$p['id_produktu'] ?>">Upravit</a>
                            <form method="post" action="admin.php" style="display:inline;" onsubmit="return confirm('Opravdu odebrat tento produkt?');">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string)$_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="akce" value="smazat">
                                <input type="hidden" name="id_produktu" value="<?= (int)$p['id_produktu'] ?>">
                                <button type="submit">Odebrat</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>
</body>
</html>
