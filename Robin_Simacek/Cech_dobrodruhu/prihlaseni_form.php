<?php
// Formulář pro přihlášení uživatele (odesílá POST požadavek na prihlaseni.php)
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Spustí session, pokud ještě neběží
    session_start();
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <!-- Kódování UTF-8 a responzivní viewport -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Přihlášení | Cech dobrodruhů</title>
    <!-- Hlavní CSS stylopis -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- Společná hlavička s navigací -->
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <!-- Formulářová karta -->
    <section class="formular">
        <h2>Přihlášení do cechu</h2>

        <!-- Formulář odesílá údaje metodou POST do skriptu prihlaseni.php -->
        <form action="prihlaseni.php" method="POST">
            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" required>

            <label for="heslo">Heslo:</label>
            <input type="password" id="heslo" name="heslo" required>

            <button type="submit">Přihlásit se</button>
        </form>

        <!-- Odkaz na registraci pro nové uživatele -->
        <p>Nemáš účet? <a href="registrace_form.php">Zaregistruj se</a>.</p>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>

</body>
</html>
