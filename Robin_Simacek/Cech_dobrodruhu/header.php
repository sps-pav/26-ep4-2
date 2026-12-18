<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$jePrihlasen = isset($_SESSION['id_uzivatele']);
$jmeno       = $_SESSION['jmeno'] ?? '';
?>
<header>
    <h1>Cech dobrodruhů</h1>

    <nav>
        <a href="index.php">Domů</a>
        <a href="obchod.php">Obchod</a>
        <a href="o-projektu.php">O projektu</a>
        <a href="prihlaseni.php">Přihlášení</a>
        <a href="registrace.php">Registrace</a>
        <a href="kosik.php">Košík</a>

        <span class="stav-prihlaseni">
            <?php if ($jePrihlasen): ?>
                <span>Přihlášen: <strong><?= htmlspecialchars($jmeno) ?></strong></span>
                <a href="odhlaseni.php" class="tlacitko-odhlaseni">Odhlásit se</a>
            <?php else: ?>
                <span>Nejste přihlášen</span>
            <?php endif; ?>
        </span>
    </nav>
</header>
