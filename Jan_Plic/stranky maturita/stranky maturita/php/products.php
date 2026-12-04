
<?php

require_once 'db.php';

// Načtení všech produktů včetně jejich kategorií
$sql = "
    SELECT
        products.id,
        products.name,
        products.description,
        products.price,
        categories.name AS category
    FROM products
    JOIN categories
        ON products.category_id = categories.id
    ORDER BY products.id DESC
";

$stmt = $pdo->query($sql);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Odeslání produktů ve formátu JSON
header('Content-Type: application/json; charset=utf-8');

echo json_encode(
    $products,
    JSON_UNESCAPED_UNICODE
);

?>
