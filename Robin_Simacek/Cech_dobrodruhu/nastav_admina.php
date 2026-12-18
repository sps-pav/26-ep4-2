<?php
require_once __DIR__ . '/includes/db.php';

// ZDE napiš přesný e-mail svého zaregistrovaného účtu:
$email = 'robin.simacek07@gmail.com';

$stmt = $db->prepare('UPDATE uzivatele SET id_role = 2 WHERE email = :email');
$stmt->execute([':email' => $email]);

if ($stmt->rowCount() > 0) {
    echo '<h2>Hotovo!</h2>';
    echo '<p>Účet <strong>' . htmlspecialchars($email) . '</strong> má nyní roli <strong>admin (id_role = 2)</strong>.</p>';
    echo '<p><a href="prihlaseni.html">Pokračovat na přihlášení</a></p>';
} else {
    echo '<h2>Uživatel nebyl nalezen.</h2>';
    echo '<p>Zkontroluj, jestli jsi v kódu napsal přesný e-mail: <strong>' . htmlspecialchars($email) . '</strong></p>';
}
