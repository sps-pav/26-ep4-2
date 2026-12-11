
<?php

// Připojení k databázi
$db = new PDO('sqlite:' . __DIR__ . '/database/obchod.sqlite');

$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Přijetí údajů z formuláře
$jmeno = $_POST['jmeno'];
$email = $_POST['email'];
$heslo = $_POST['heslo'];

// Zahashování hesla
$heslo_hash = password_hash($heslo, PASSWORD_DEFAULT);

// Uložení uživatele do databáze
$sql = "INSERT INTO uzivatele (jmeno, email, heslo_hash)
        VALUES (:jmeno, :email, :heslo_hash)";

$stmt = $db->prepare($sql);

$stmt->execute([
    ':jmeno' => $jmeno,
    ':email' => $email,
    ':heslo_hash' => $heslo_hash
]);

echo "Registrace proběhla úspěšně!";

?>
