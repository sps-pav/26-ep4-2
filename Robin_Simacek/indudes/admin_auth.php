<?php
// Spustí session, pokud ještě není aktivní
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Nepřihlášeného uživatele přesměruje na přihlašovací formulář
if (!isset($_SESSION['id_uzivatele'])) {
    header('Location: prihlaseni_form.php');
    exit;
}

// Ověří, že má uživatel roli administrátora (id_role === 2), jinak vrátí HTTP 403
if ((int)($_SESSION['id_role'] ?? 0) !== 2) {
    http_response_code(403);
    echo '<h2>Přístup odepřen (403)</h2>';
    echo '<p>Tato stránka je určena pouze pro administrátory.</p>';
    echo '<p><a href="index.php">Zpět na úvodní stránku</a></p>';
    exit;
}
