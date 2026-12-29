<?php
// Informační stránka o projektu Cech dobrodruhů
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
    <title>O projektu | Cech dobrodruhů</title>
    <!-- Hlavní CSS stylopis -->
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<!-- Společná hlavička s navigací -->
<?php require_once __DIR__ . '/includes/header.php'; ?>

<main>
    <!-- Popis projektu a sortimentu -->
    <h2>O našem cechu</h2>

    <p>
        Cech dobrodruhů je fantasy obchod zaměřený na vybavení
        pro hráče stolních RPG her.
    </p>

    <p>
        V naší nabídce najdete hrací kostky, figurky,
        deníky a další příslušenství pro vaše dobrodružství.
    </p>
</main>

<!-- Společná patička webu -->
<footer>
    <p>Cech dobrodruhů | Fantasy obchod</p>
</footer>

</body>
</html>
