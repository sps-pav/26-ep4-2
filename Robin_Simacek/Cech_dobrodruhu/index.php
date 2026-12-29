<?php
// Úvodní stránka e-shopu Cech dobrodruhů (kódování UTF-8 bez BOM)
if (session_status() !== PHP_SESSION_ACTIVE) {
    // Spustí session pouze pokud ještě není aktivní
    session_start();
}
?>
<!DOCTYPE html>
<!-- Deklarace HTML5 dokumentu v češtině -->
<html lang="cs">
<head>
    <!-- Kódování znaků UTF-8 pro správnou českou diakritiku -->
    <meta charset="UTF-8">
    <!-- Responzivní zobrazení na mobilech a tabletech -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Titulek zobrazený na záložce prohlížeče -->
    <title>Úvod | Cech dobrodruhů</title>
    <!-- Propojení na hlavní CSS stylopis -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- Vložení společné hlavičky a navigace -->
<?php require_once __DIR__ . '/includes/header.php'; ?>

<!-- Hlavní obsah úvodní stránky -->
<main>
    <!-- Uvítací sekce (hero box) -->
    <section class="uvod">
        <h2>Vítejte v Cechu dobrodruhů</h2>
        <p>
            Vybavení pro hráče stolních RPG her — sady kostek, miniatury,
            deníky a další potřeby pro vaše výpravy.
        </p>
        <!-- Hlavní výzva k akci vedoucí do katalogu -->
        <a href="obchod.php" class="tlacitko">Vstoupit do obchodu</a>
    </section>
</main>

<!-- Společná patička webu -->
<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>

</body>
</html>
