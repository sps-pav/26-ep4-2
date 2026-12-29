<?php
// Zapne přísnou kontrolu typů (UTF-8 bez BOM)
declare(strict_types=1);

// Načte připojení k SQLite databázi přes PDO
require_once __DIR__ . '/includes/db.php';

// Přímý GET přístup přesměruje na registrační formulář
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registrace_form.php');
    exit;
}

$jmeno = trim((string)($_POST['jmeno'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$heslo = (string)($_POST['heslo'] ?? '');

$chyby = [];
$uspech = false;
$dbDetail = '';

// Serverová validace vstupů
if ($jmeno === '') {
    $chyby[] = 'Vyplň prosím jméno.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $chyby[] = 'Zadej platný e-mail.';
}
if (strlen($heslo) < 6) {
    $chyby[] = 'Heslo musí mít alespoň 6 znaků.';
}

if (empty($chyby)) {
    // Bezpečné zahashování hesla před uložením do DB
    $heslo_hash = password_hash($heslo, PASSWORD_DEFAULT);

    try {
        $sql = 'INSERT INTO uzivatele (id_role, jmeno, email, heslo_hash)
                VALUES (:id_role, :jmeno, :email, :heslo_hash)';
        $stmt = $db->prepare($sql);
        $stmt->execute([
            ':id_role'    => 1,
            ':jmeno'      => $jmeno,
            ':email'      => $email,
            ':heslo_hash' => $heslo_hash,
        ]);

        $uspech = true;
    } catch (PDOException $e) {
        // Rozliší duplicitní e-mail (UNIQUE constraint) od ostatních chyb DB
        if (str_contains($e->getMessage(), 'UNIQUE')) {
            $chyby[] = 'Tento e-mail je již zaregistrován.';
        } else {
            $chyby[] = 'Nepodařilo se uložit uživatele.';
            $dbDetail = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrace | Cech dobrodruhů</title>
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="formular">
        <?php if ($uspech): ?>
            <h2>Registrace proběhla úspěšně!</h2>
            <p><a href="prihlaseni_form.php">Pokračovat na přihlášení</a></p>
        <?php else: ?>
            <h2>Chyba při registraci</h2>

            <?php if (count($chyby) === 1 && $chyby[0] === 'Tento e-mail je již zaregistrován.'): ?>
                <p><?= htmlspecialchars($chyby[0], ENT_QUOTES, 'UTF-8') ?></p>
                <p>
                    <a href="prihlaseni_form.php">Přihlásit se</a> |
                    <a href="registrace_form.php">Zkusit jiný e-mail</a>
                </p>
            <?php else: ?>
                <ul>
                    <?php foreach ($chyby as $chyba): ?>
                        <li><?= htmlspecialchars($chyba, ENT_QUOTES, 'UTF-8') ?></li>
                    <?php endforeach; ?>
                </ul>

                <?php if ($dbDetail !== ''): ?>
                    <p><strong>Chyba DB:</strong> <?= htmlspecialchars($dbDetail, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>

                <p><a href="registrace_form.php">Zpět na registraci</a></p>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>
</body>
</html>
