
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

require_once 'db.php';

// Vytvoření prázdného košíku
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Zjištění požadované akce
$action = $_POST['action'] ?? 'show';


// PŘIDÁNÍ PRODUKTU
if ($action === 'add') {

    $productId = (int)($_POST['product_id'] ?? 0);
    $sizeId = (int)($_POST['size_id'] ?? 0);

    if ($productId <= 0 || $sizeId <= 0) {
        echo json_encode(['error' => 'Neplatný produkt nebo velikost']);
        exit;
    }

    $key = $productId . '_' . $sizeId;

    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]++;
    } else {
        $_SESSION['cart'][$key] = 1;
    }
}


// ODEBRÁNÍ PRODUKTU
if ($action === 'remove') {

    $productId = (int)($_POST['product_id'] ?? 0);
    $sizeId = (int)($_POST['size_id'] ?? 0);

    $key = $productId . '_' . $sizeId;

    unset($_SESSION['cart'][$key]);
}


// ZMĚNA POČTU KUSŮ
if ($action === 'update') {

    $productId = (int)($_POST['product_id'] ?? 0);
    $sizeId = (int)($_POST['size_id'] ?? 0);
    $quantity = (int)($_POST['quantity'] ?? 1);

    $key = $productId . '_' . $sizeId;

    if ($quantity > 0 && isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key] = $quantity;
    } elseif ($quantity <= 0) {
        unset($_SESSION['cart'][$key]);
    }
}


// ZOBRAZENÍ KOŠÍKU
$cartItems = [];
$totalPrice = 0;

foreach ($_SESSION['cart'] as $key => $quantity) {

    [$productId, $sizeId] = explode('_', $key);

    $stmt = $pdo->prepare("
        SELECT products.name, products.price, sizes.name AS size
        FROM products
        JOIN sizes ON sizes.id = ?
        WHERE products.id = ?
    ");

    $stmt->execute([$sizeId, $productId]);

    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($product) {

        $subtotal = $product['price'] * $quantity;
        $totalPrice += $subtotal;

        $cartItems[] = [
            'name' => $product['name'],
            'price' => $product['price'],
            'size' => $product['size'],
            'quantity' => $quantity,
            'subtotal' => $subtotal
        ];
    }
}

echo json_encode([
    'items' => $cartItems,
    'total' => $totalPrice
], JSON_UNESCAPED_UNICODE);

?>
