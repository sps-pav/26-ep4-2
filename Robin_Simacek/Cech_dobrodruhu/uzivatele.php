<?php
// Přehled registrovaných uživatelů pro administrátora
require_once __DIR__ . '/includes/admin_auth.php';
require_once __DIR__ . '/includes/db.php';

$uzivatele = $db->query("
    SELECT id_uzivatele, id_role, jmeno, email
    FROM uzivatele
    ORDER BY id_uzivatele
")->fetchAll(PDO::FETCH_ASSOC);

echo '<h2>Uložení uživatelé (' . count($uzivatele) . ')</h2>';

if (empty($uzivatele)) {
    echo '<p>Tabulka uzivatele je zatím prázdná.</p>';
} else {
    echo '<table border="1" cellpadding="6">';
    echo '<tr><th>ID</th><th>Role</th><th>Jméno</th><th>E-mail</th></tr>';
    foreach ($uzivatele as $u) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars((string)$u['id_uzivatele'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars((string)$u['id_role'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars((string)$u['jmeno'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '<td>' . htmlspecialchars((string)$u['email'], ENT_QUOTES, 'UTF-8') . '</td>';
        echo '</tr>';
    }
    echo '</table>';
}
