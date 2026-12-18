<?php
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: registrace.html');
    exit;
}

$jmeno = trim($_POST['jmeno'] ?? '');
$email = trim($_POST['email'] ?? '');
$heslo = $_POST['heslo'] ?? '';

$chyby = [];
if ($jmeno === '') {
    $chyby[] = 'Vyplň prosím jméno.';
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $chyby[] = 'Zadej platný e-mail.';
}
if (strlen($heslo) < 6) {
    $chyby[] = 'Heslo musí mít alespoň 6 znaků.';
}

if (!empty($chyby)) {
    echo '<h2>Chyba při registraci</h2><ul>';
    foreach ($chyby as $chyba) {
        echo '<li>' . htmlspecialchars($chyba) . '</li>';
    }
    echo '</ul><p><a href="registrace.html">Zpět na registraci</a></p>';
    exit;
}

$heslo_hash = password_hash($heslo, PASSWORD_DEFAULT);

try {
    $sql = "INSERT INTO uzivatele (id_role, jmeno, email, heslo_hash)
            VALUES (:id_role, :jmeno, :email, :heslo_hash)";
    $stmt = $db->prepare($sql);
    $stmt->execute([
        ':id_role' => 1,
        ':jmeno' => $jmeno,
        ':email' => $email,
        ':heslo_hash' => $heslo_hash
    ]);

    echo '<h2>Registrace proběhla úspěšně!</h2>';
    echo '<p><a href="prihlaseni.html">Pokračovat na přihlášení</a></p>';
} catch (PDOException $e) {
    if (str_contains($e->getMessage(), 'UNIQUE')) {
        echo '<h2>Tento e-mail je již zaregistrován.</h2>';
        echo '<p><a href="prihlaseni.html">Přihlásit se</a> | <a href="registrace.html">Zkusit jiný e-mail</a></p>';
    } else {
        echo '<h2>Nepodařilo se uložit uživatele.</h2>';
        echo '<p><strong>Chyba DB:</strong> ' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<p><a href="registrace.html">Zpět na registraci</a></p>';
    }
}

