<?php
session_start();
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: prihlaseni.html');
    exit;
}

$email = trim($_POST['email'] ?? '');
$heslo = $_POST['heslo'] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $heslo === '') {
    echo '<h2>Zadej prosím platný e-mail a heslo.</h2>';
    echo '<p><a href="prihlaseni.html">Zpět na přihlášení</a></p>';
    exit;
}

$stmt = $db->prepare('SELECT id_uzivatele, id_role, jmeno, heslo_hash FROM uzivatele WHERE email = :email');
$stmt->execute([':email' => $email]);
$uzivatel = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$uzivatel || !password_verify($heslo, $uzivatel['heslo_hash'])) {
    echo '<h2>Neplatný e-mail nebo heslo.</h2>';
    echo '<p><a href="prihlaseni.html">Zkusit znovu</a></p>';
    exit;
}

// Bezpečnostní obnova ID session po přihlášení
session_regenerate_id(true);

$_SESSION['id_uzivatele'] = (int)$uzivatel['id_uzivatele'];
$_SESSION['id_role']      = (int)$uzivatel['id_role'];
$_SESSION['jmeno']        = $uzivatel['jmeno'];

// Rovnou přesměruje zpět na úvodní stránku, kde v hlavičce uvidíš své jméno a roli
header('Location: index.php');
exit;
