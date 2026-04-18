<?php
include("includes/db.php");
session_start();

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$user_id = (int)$_SESSION['user_id'];
$product_id = isset($_POST['product_id']) ? (int)$_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$rating = max(1, min(5, $rating));
$comment = trim($_POST['comment'] ?? '');
$comment = $conn->real_escape_string($comment);

if ($product_id > 0 && $comment !== '') {
    $conn->query("
        INSERT INTO reviews (user_id, product_id, rating, comment)
        VALUES ('$user_id', '$product_id', '$rating', '$comment')
    ");

    $sellerQuery = $conn->query("
        SELECT user_id FROM products WHERE product_id='$product_id'
    ");

    $seller = $sellerQuery ? (int)$sellerQuery->fetch_assoc()['user_id'] : 0;

    if ($seller > 0) {
        $avgQuery = $conn->query("
            SELECT AVG(reviews.rating) AS avg_rating
            FROM reviews
            JOIN products ON reviews.product_id = products.product_id
            WHERE products.user_id='$seller'
        ");

        $avg = $avgQuery ? (float)$avgQuery->fetch_assoc()['avg_rating'] : 0;

        $conn->query("
            UPDATE users
            SET rating='$avg'
            WHERE user_id='$seller'
        ");
    }
}

header("Location: index.php?product_id=$product_id");
exit();
