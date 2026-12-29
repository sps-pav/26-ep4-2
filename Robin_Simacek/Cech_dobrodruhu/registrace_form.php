<?php
// Formulář pro registraci nového člena cechu (odesílá POST na registrace.php)
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Spustí session, pokud ještě není aktivní
    session_start();
}
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <!-- Kódování UTF-8 a responzivní viewport -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrace | Cech dobrodruhů</title>
    <!-- Hlavní CSS stylopis -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- Společná hlavička s navigací -->
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <!-- Formulářová karta pro registraci -->
    <section class="formular">
        <h2>Vstup do cechu</h2>
        <!-- Formulář odesílá data metodou POST do registrace.php -->
        <form action="registrace.php" method="POST">
            <label for="jmeno">Jméno:</label>
            <input type="text" id="jmeno" name="jmeno" required>

            <label for="email">E-mail:</label>
            <input type="email" id="email" name="email" required>

            <label for="heslo">Heslo:</label>
            <!-- Minimální délka hesla 6 znaků (ověřuje se i na serveru) -->
            <input type="password" id="heslo" name="heslo" minlength="6" required>

            <button type="submit">Registrovat se</button>
        </form>

        <!-- Odkaz pro již registrované uživatele -->
        <p>Už máš účet? <a href="prihlaseni_form.php">Přihlas se</a>.</p>
    </section>
</main>

<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>

</body>
</html>
