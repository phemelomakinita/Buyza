<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Only logged-in users can submit reviews.
if ($_SERVER["REQUEST_METHOD"] !== "POST" || empty($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$userId = (int) $_SESSION['user_id'];
$productId = isset($_POST['product_id']) ? (int) $_POST['product_id'] : 0;
$rating = isset($_POST['rating']) ? (int) $_POST['rating'] : 0;
$comment = trim($_POST['comment'] ?? '');

// Keep rating values inside the allowed range.
$rating = max(1, min(5, $rating));
$safeComment = $conn->real_escape_string($comment);

// Save the review when enough data is present.
if ($productId > 0 && $safeComment !== '') {
    $insertReviewQuery = "
        INSERT INTO reviews (user_id, product_id, rating, comment)
        VALUES ('$userId', '$productId', '$rating', '$safeComment')
    ";
    $conn->query($insertReviewQuery);

    // Recalculate the seller's overall rating.
    $sellerResult = $conn->query("SELECT user_id FROM products WHERE product_id = '$productId'");
    $sellerRow = $sellerResult ? $sellerResult->fetch_assoc() : null;
    $sellerId = $sellerRow ? (int) ($sellerRow['user_id'] ?? 0) : 0;

    if ($sellerId > 0) {
        $averageRatingQuery = "
            SELECT AVG(reviews.rating) AS avg_rating
            FROM reviews
            JOIN products ON reviews.product_id = products.product_id
            WHERE products.user_id = '$sellerId'
        ";
        $averageRatingResult = $conn->query($averageRatingQuery);
        $averageRatingRow = $averageRatingResult ? $averageRatingResult->fetch_assoc() : null;
        $averageRating = $averageRatingRow ? (float) ($averageRatingRow['avg_rating'] ?? 0) : 0;

        $conn->query("UPDATE users SET rating = '$averageRating' WHERE user_id = '$sellerId'");
    }
}

header("Location: index.php?product_id=$productId");
exit();
