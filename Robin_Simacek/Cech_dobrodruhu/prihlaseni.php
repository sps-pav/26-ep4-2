<?php
// Zapne přísnou kontrolu typů (UTF-8 bez BOM)
declare(strict_types=1);

// Spustí session, pokud ještě není aktivní
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Načte připojení k SQLite databázi přes PDO
require_once __DIR__ . '/includes/db.php';

$email = trim((string)($_POST['email'] ?? ''));
$heslo = (string)($_POST['heslo'] ?? '');
$chyba = '';

// Zpracování přihlašovacího formuláře
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($email === '' || $heslo === '') {
        $chyba = 'Vyplň prosím e-mail i heslo.';
    } else {
        // Vyhledá uživatele podle e-mailu
        $stmt = $db->prepare('SELECT id_uzivatele, id_role, jmeno, email, heslo_hash FROM uzivatele WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $uzivatel = $stmt->fetch(PDO::FETCH_ASSOC);

        // Ověří heslo proti uloženému hashi
        if ($uzivatel && password_verify($heslo, (string)$uzivatel['heslo_hash'])) {
            session_regenerate_id(true);
            $_SESSION['id_uzivatele'] = (int)$uzivatel['id_uzivatele'];
            $_SESSION['id_role'] = (int)$uzivatel['id_role'];
            $_SESSION['jmeno'] = (string)$uzivatel['jmeno'];
            $_SESSION['email'] = (string)$uzivatel['email'];

            // Administrátor jde rovnou do admin.php, běžný uživatel na index.php
            if ((int)$uzivatel['id_role'] === 2) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        }

        $chyba = 'Neplatný e-mail nebo heslo.';
    }
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Přihlášení do cechu | Cech dobrodruhů</title>
</head>
<body>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <section class="formular">
        <h2>Přihlášení do cechu</h2>

        <?php if ($chyba !== ''): ?>
            <p><?= htmlspecialchars($chyba, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form method="post" action="prihlaseni.php">
            <label for="email">E-mail:</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                required
            >

            <label for="heslo">Heslo:</label>
            <input type="password" id="heslo" name="heslo" required>

            <button type="submit">Přihlásit se</button>
        </form>

        <p>Nemáš účet? <a href="registrace_form.php">Zaregistruj se.</a></p>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>
</body>
</html>
