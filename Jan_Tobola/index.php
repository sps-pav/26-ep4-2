<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

if (!isset($_SESSION['kosik']) || !is_array($_SESSION['kosik'])) {
    $_SESSION['kosik'] = [];
}

$zprava       = '';
$chyba        = false;
$otevritKosik = false;

$typyListku = [
    'normal' => ['nazev' => 'Normál', 'nasobitel' => 1.0],
    'vip'    => ['nazev' => 'VIP',    'nasobitel' => 2.5],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $akce = $_POST['action'] ?? '';

    if ($akce === 'pridat') {
        $idZavodu = (int)($_POST['zavod_id'] ?? 0);
        $kodTypu  = $_POST['typ_listku'] ?? 'normal';
        $pocet    = max(1, min(10, (int)($_POST['pocet'] ?? 1)));

        if (!isset($typyListku[$kodTypu])) {
            $kodTypu = 'normal';
        }

        if (isset($zavody[$idZavodu])) {
            $z           = $zavody[$idZavodu];
            $t           = $typyListku[$kodTypu];
            $kusovaCena  = (int)round($z['cena'] * $t['nasobitel']);
            $celkovaCena = $kusovaCena * $pocet;

            $slouceno = false;
            foreach ($_SESSION['kosik'] as &$polozka) {
                if (($polozka['zavod_id'] ?? 0) === $idZavodu && ($polozka['tribuna_kod'] ?? '') === $kodTypu) {
                    $novyPocet = min(10, (int)$polozka['pocet'] + $pocet);
                    $polozka['pocet'] = $novyPocet;
                    $polozka['cena']  = $kusovaCena * $novyPocet;
                    $slouceno = true;
                    break;
                }
            }
            unset($polozka);

            if (!$slouceno) {
                $_SESSION['kosik'][] = [
                    'zavod_id'    => $idZavodu,
                    'zavod'       => $z['nazev'],
                    'okruh'       => $z['okruh'],
                    'tribuna_kod' => $kodTypu,
                    'tribuna'     => $t['nazev'],
                    'kusova_cena' => $kusovaCena,
                    'pocet'       => $pocet,
                    'cena'        => $celkovaCena,
                ];
            }

            $zprava       = "Přidáno do košíku: {$z['nazev']} – {$t['nazev']} ({$pocet} ks).";
            $otevritKosik = true;
        } else {
            $zprava = "Vybraný závod se nepodařilo rozpoznat.";
            $chyba  = true;
        }
    }

    if ($akce === 'zmenit_pocet') {
        $index        = (int)($_POST['index'] ?? -1);
        $pocet        = (int)($_POST['pocet'] ?? 1);
        $otevritKosik = true;

        if (isset($_SESSION['kosik'][$index])) {
            if ($pocet <= 0) {
                array_splice($_SESSION['kosik'], $index, 1);
                $zprava = "Položka byla odebrána z košíku.";
            } else {
                $pocet = min(10, $pocet);
                $_SESSION['kosik'][$index]['pocet'] = $pocet;
                $_SESSION['kosik'][$index]['cena']  = $_SESSION['kosik'][$index]['kusova_cena'] * $pocet;
                $zprava = "Počet lístků byl upraven.";
            }
        }
    }

    if ($akce === 'odebrat') {
        $index        = (int)($_POST['index'] ?? -1);
        $otevritKosik = true;
        if (isset($_SESSION['kosik'][$index])) {
            array_splice($_SESSION['kosik'], $index, 1);
            $zprava = "Položka byla odebrána z košíku.";
        }
    }

    if ($akce === 'vyprazdnit') {
        $_SESSION['kosik'] = [];
        $zprava       = "Košík byl vyprázdněn.";
        $otevritKosik = true;
    }

    if ($akce === 'objednat') {
        $jmeno        = trim($_POST['jmeno'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $otevritKosik = true;

        if (empty($_SESSION['kosik'])) {
            $zprava = "Před odesláním objednávky vlož alespoň jednu vstupenku do košíku.";
            $chyba  = true;
        } elseif ($jmeno === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $zprava = "Vyplň platné jméno a e-mailovou adresu.";
            $chyba  = true;
        } else {
            $celkem = 0;
            foreach ($_SESSION['kosik'] as $pol) {
                $celkem += $pol['cena'];
            }

            if (isset($pdo) && $pdo !== null) {
                $pdo->beginTransaction();
                try {
                    $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_email, total_price) VALUES (?, ?, ?)");
                    $stmt->execute([$jmeno, $email, $celkem]);
                    $orderId = (int)$pdo->lastInsertId();

                    $stmtPol = $pdo->prepare("INSERT INTO order_items (order_id, race_name, stand_name, quantity, price) VALUES (?, ?, ?, ?, ?)");
                    foreach ($_SESSION['kosik'] as $pol) {
                        $stmtPol->execute([$orderId, $pol['zavod'], $pol['tribuna'], $pol['pocet'], $pol['cena']]);
                    }

                    $pdo->commit();
                    $_SESSION['kosik'] = [];
                    $zprava = "Objednávka č. #{$orderId} na částku " . number_format($celkem, 0, ',', ' ') . " Kč byla uložena.";
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $zprava = "Nepodařilo se uložit objednávku do databáze.";
                    $chyba  = true;
                }
            } else {
                $_SESSION['kosik'] = [];
                $zprava = "Objednávka pro {$jmeno} ({$email}) v hodnotě " . number_format($celkem, 0, ',', ' ') . " Kč byla vytvořena.";
            }
        }
    }
}

$celkemKc   = 0;
$celkemKusu = 0;
foreach ($_SESSION['kosik'] as $pol) {
    $celkemKc   += $pol['cena'];
    $celkemKusu += $pol['pocet'];
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>F1 TICKETS | Cherry GP</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <header id="uvod" class="zahlavi">
        <h1>F1 TICKETS · CHERRY GP</h1>
        <p>Kalendář 24 závodů Formule 1 – kliknutím rozklikneš detail a výběr lístků.</p>
        <nav class="menu">
            <a href="#zavody">Závody (24)</a>
        </nav>

        <details class="kosik-rozbalovaci" <?= $otevritKosik ? 'open' : '' ?>>
            <summary class="kosik-tlacitko">Košík (<?= $celkemKusu ?>)</summary>

            <div class="kosik-rozbaleny-obsah">
                <div class="kosik-zahlavi">
                    <div>
                        <h2>Košík a objednávka</h2>
                        <p class="podtitul-sekce">Vybrané vstupenky se ukládají do košíku a po vyplnění údajů odešlou.</p>
                    </div>
                    <?php if (!empty($_SESSION['kosik'])): ?>
                        <form method="post" action="index.php">
                            <input type="hidden" name="action" value="vyprazdnit">
                            <button type="submit" class="tlacitko-sekundarni">Vyprázdnit košík</button>
                        </form>
                    <?php endif; ?>
                </div>

                <?php if (empty($_SESSION['kosik'])): ?>
                    <div class="prazdny-box">
                        <p>Tvůj košík je zatím prázdný.</p>
                    </div>
                <?php else: ?>
                    <div class="tabulka-obal">
                        <table class="tabulka-kosik">
                            <thead>
                                <tr>
                                    <th>Závod</th>
                                    <th>Typ</th>
                                    <th>Cena / ks</th>
                                    <th>Počet</th>
                                    <th>Mezisoučet</th>
                                    <th>Akce</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['kosik'] as $i => $pol): ?>
                                    <tr>
                                        <td>
                                            <strong><?= htmlspecialchars($pol['zavod']) ?></strong>
                                            <span class="tab-okruh"><?= htmlspecialchars($pol['okruh']) ?></span>
                                        </td>
                                        <td><?= htmlspecialchars($pol['tribuna']) ?></td>
                                        <td><?= number_format($pol['kusova_cena'], 0, ',', ' ') ?> Kč</td>
                                        <td>
                                            <form method="post" action="index.php" class="pocet-form">
                                                <input type="hidden" name="action" value="zmenit_pocet">
                                                <input type="hidden" name="index" value="<?= $i ?>">
                                                <input type="number" name="pocet" min="1" max="10" value="<?= (int)$pol['pocet'] ?>" aria-label="Počet kusů">
                                                <button type="submit" class="tlacitko-maly-svetly">Upravit</button>
                                            </form>
                                        </td>
                                        <td><strong><?= number_format($pol['cena'], 0, ',', ' ') ?> Kč</strong></td>
                                        <td>
                                            <form method="post" action="index.php">
                                                <input type="hidden" name="action" value="odebrat">
                                                <input type="hidden" name="index" value="<?= $i ?>">
                                                <button type="submit" class="tlacitko-maly">Odebrat</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="souhrn-rad">
                        <span>Počet vstupenek: <strong><?= $celkemKusu ?> ks</strong></span>
                        <span class="celkem-cena">Celkem k úhradě: <strong><?= number_format($celkemKc, 0, ',', ' ') ?> Kč</strong></span>
                    </div>
                <?php endif; ?>

                <div class="objednavka-panel">
                    <div class="objednavka-hlavicka">
                        <span class="objednavka-stitek">KROK 2 · ÚDAJE</span>
                        <h3>Dokončení objednávky</h3>
                    </div>

                    <form method="post" action="index.php" class="formular-objednavky">
                        <input type="hidden" name="action" value="objednat">

                        <div class="pole-skupina">
                            <label for="jmeno">Jméno a příjmení</label>
                            <input id="jmeno" type="text" name="jmeno" placeholder="např. Jan Novák" required>
                        </div>

                        <div class="pole-skupina">
                            <label for="email">E-mailová adresa</label>
                            <input id="email" type="email" name="email" placeholder="např. jan.novak@email.cz" required>
                        </div>

                        <div class="akce-skupina">
                            <button type="submit" class="tlacitko-odeslat">Odeslat objednávku</button>
                        </div>
                    </form>
                </div>
            </div>
        </details>
    </header>

    <main class="obal">

        <?php if ($zprava !== ''): ?>
            <div class="oznameni <?= $chyba ? 'oznameni-chyba' : '' ?>">
                <?= htmlspecialchars($zprava) ?>
            </div>
        <?php endif; ?>

        <section id="zavody" class="sekce">
            <h2>Kalendář 24 závodů F1</h2>

            <div class="mrizka-karet">
                <?php foreach ($zavody as $id => $z): ?>
                    <details class="f1-karta">
                        <summary class="karta-nahled">
                            <div class="obrazek-box">
                                <span class="vlajka"><?= htmlspecialchars($z['vlajka']) ?></span>
                                <span class="zavod-stitek">ROUND <?= str_pad((string)$id, 2, '0', STR_PAD_LEFT) ?></span>
                            </div>
                            <h3><?= htmlspecialchars($z['nazev']) ?></h3>
                            <p class="okruh"><?= htmlspecialchars($z['okruh']) ?></p>
                            <p class="datum"><?= htmlspecialchars($z['datum']) ?></p>
                            <span class="tlacitko-akce">SHOP NOW</span>
                        </summary>

                        <div class="karta-detail">
                            <p>Normál: <strong><?= number_format($z['cena'], 0, ',', ' ') ?> Kč</strong> · VIP: <strong><?= number_format((int)round($z['cena'] * 2.5), 0, ',', ' ') ?> Kč</strong></p>
                            <form method="post" action="index.php" class="detail-form">
                                <input type="hidden" name="action" value="pridat">
                                <input type="hidden" name="zavod_id" value="<?= $id ?>">

                                <select name="typ_listku" aria-label="Typ vstupenky">
                                    <option value="normal">Normál</option>
                                    <option value="vip">VIP</option>
                                </select>

                                <input type="number" name="pocet" min="1" max="10" value="1" aria-label="Počet lístků">
                                <button type="submit" class="tlacitko-akce">Přidat</button>
                            </form>
                        </div>
                    </details>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

</body>
</html>
