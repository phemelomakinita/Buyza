<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Delete the requested product and return a plain response for fetch().
$productId = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($productId > 0) {
    $conn->query("DELETE FROM products WHERE product_id = $productId");
}

echo "Product deleted successfully";
