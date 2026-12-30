<?php

require_once 'db.php';

header('Content-Type: application/json; charset=utf-8');

try {

    // Načtení produktů a kategorií
    $sql = "
        SELECT
            products.id,
            products.name,
            products.description,
            products.price,
            products.accessory_type,
            products.color,
            categories.name AS category
        FROM products
        JOIN categories
            ON products.category_id = categories.id
        ORDER BY products.id DESC
    ";

    $stmt = $pdo->query($sql);
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Připravené dotazy pro fotografie a velikosti
    $imageSql = $pdo->prepare("
        SELECT image_path
        FROM product_images
        WHERE product_id = :product_id
    ");

    $sizeSql = $pdo->prepare("
        SELECT
            sizes.id,
            sizes.name,
            product_sizes.quantity
        FROM product_sizes
        JOIN sizes
            ON product_sizes.size_id = sizes.id
        WHERE product_sizes.product_id = :product_id
        AND product_sizes.quantity > 0
        ORDER BY sizes.id
    ");

    foreach ($products as &$product) {

        // Fotografie
        $imageSql->execute([
            ':product_id' => $product['id']
        ]);

        $product['images'] =
            $imageSql->fetchAll(PDO::FETCH_COLUMN);

        // Velikosti
        $sizeSql->execute([
            ':product_id' => $product['id']
        ]);

        $product['sizes'] =
            $sizeSql->fetchAll(PDO::FETCH_ASSOC);

    }

    unset($product);

    echo json_encode(
        $products,
        JSON_UNESCAPED_UNICODE
    );

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'error' => 'Nepodařilo se načíst produkty.'
    ]);

}

?>
