<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Je uživatel vůbec přihlášený?
if (!isset($_SESSION['id_uzivatele'])) {
    header('Location: /projekt/Cech_dobrodruhu/prihlaseni.html');
    exit;
}

// 2. Má přihlášený uživatel roli admin (id_role = 2)?
if ((int)($_SESSION['id_role'] ?? 0) !== 2) {
    http_response_code(403);
    echo '<h2>Přístup odepřen (403)</h2>';
    echo '<p>Tato stránka je určena pouze pro administrátory.</p>';
    echo '<p><a href="/projekt/Cech_dobrodruhu/index.php">Zpět na úvodní stránku</a></p>';
    exit;
}
