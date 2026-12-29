<?php
// Spustí session, pokud ještě není aktivní
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Načte připojení k SQLite databázi přes PDO
require_once __DIR__ . '/includes/db.php';

// Ověří ID produktu z URL (?id=...)
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    die('Neplatné ID produktu. <a href="obchod.php">Zpět do obchodu</a>');
}

// Načte detail produktu včetně názvu kategorie
$stmt = $db->prepare('
    SELECT p.id_produktu, p.nazev, p.popis, p.cena, p.obrazek, p.pocet_skladem, k.nazev AS kategorie_nazev
    FROM produkty p
    JOIN kategorie k ON p.id_kategorie = k.id_kategorie
    WHERE p.id_produktu = :id
');
$stmt->execute([':id' => $id]);
$produkt = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produkt) {
    http_response_code(404);
    die('Produkt nebyl nalezen. <a href="obchod.php">Zpět do obchodu</a>');
}

// Příprava hodnot pro zobrazení
$obrazek = $produkt['obrazek'] ?: 'images/kostky.jpg';
$cenaKc  = number_format(((int)$produkt['cena']) / 100, 2, ',', ' ');
$skladem = (int)$produkt['pocet_skladem'];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produkt['nazev'], ENT_QUOTES, 'UTF-8') ?> | Cech dobrodruhů</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <p><a href="obchod.php">← Zpět do obchodu</a></p>

    <article class="detail-produktu">
        <img src="<?= htmlspecialchars($obrazek, ENT_QUOTES, 'UTF-8') ?>"
             alt="<?= htmlspecialchars($produkt['nazev'], ENT_QUOTES, 'UTF-8') ?>"
             <?= strpos($obrazek, 'figurky.jpg') !== false ? 'style="object-position: center top;"' : '' ?>>

        <div>
            <p><small><?= htmlspecialchars($produkt['kategorie_nazev'], ENT_QUOTES, 'UTF-8') ?></small></p>
            <h2><?= htmlspecialchars($produkt['nazev'], ENT_QUOTES, 'UTF-8') ?></h2>
            <p><?= nl2br(htmlspecialchars($produkt['popis'], ENT_QUOTES, 'UTF-8')) ?></p>
            <p><strong><?= $cenaKc ?> Kč</strong></p>
            <p><?= $skladem > 0 ? 'Skladem: ' . $skladem . ' ks' : 'Vyprodáno' ?></p>

            <?php if (!isset($_SESSION['id_uzivatele'])): ?>
                <p>Pro vložení do košíku se prosím <a href="prihlaseni_form.php">přihlas</a>.</p>
            <?php elseif ($skladem > 0): ?>
                <form method="POST" action="kosik.php">
                    <input type="hidden" name="akce" value="pridat">
                    <input type="hidden" name="id_produktu" value="<?= (int)$produkt['id_produktu'] ?>">
                    <label for="mnozstvi">Počet kusů:</label>
                    <input type="number" id="mnozstvi" name="mnozstvi" value="1" min="1" max="<?= $skladem ?>" required>
                    <button type="submit" class="tlacitko">Přidat do košíku</button>
                </form>
            <?php endif; ?>
        </div>
    </article>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>
</body>
</html>
