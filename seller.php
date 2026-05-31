<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Read seller page inputs.
$sellerId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$fromProductId = isset($_GET['from_product']) ? (int) $_GET['from_product'] : 0;

// Load seller information and active listings.
$sellerResult = $conn->query("SELECT * FROM users WHERE user_id = '$sellerId'");
$seller = $sellerResult ? $sellerResult->fetch_assoc() : null;
$sellerListings = $conn->query("SELECT * FROM products WHERE user_id = '$sellerId'");

// Prepare display values.
$sellerProfileImage = null;
$sellerRating = "0.0";
$sellerLocation = "Location not set";
$sellerSalesCount = buyza_count_seller_sales($conn, $sellerId);
$backLink = $fromProductId > 0 ? 'index.php?product_id=' . $fromProductId : 'index.php';

if ($seller) {
    if (!empty($seller['profile_pic']) && file_exists("assets/images/" . $seller['profile_pic'])) {
        $sellerProfileImage = "assets/images/" . $seller['profile_pic'];
    }

    if (isset($seller['rating'])) {
        $sellerRating = number_format((float) $seller['rating'], 1);
    }

    if (!empty($seller['location'])) {
        $sellerLocation = $seller['location'];
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<a href="<?php echo htmlspecialchars($backLink); ?>" class="close-btnn">&times;</a>

<div class="main">
    <?php if ($seller): ?>
        <div class="seller-header-box">
            <?php if ($sellerProfileImage): ?>
                <img src="<?php echo $sellerProfileImage; ?>" alt="Seller profile picture" class="seller-pic">
            <?php else: ?>
                <div class="seller-pic seller-pic-placeholder">
                    <?php echo strtoupper(substr($seller['first_name'] ?? 'S', 0, 1)); ?>
                </div>
            <?php endif; ?>

            <div class="seller-details">
                <h2>
                    <?php echo htmlspecialchars(trim(($seller['first_name'] ?? '') . ' ' . ($seller['last_name'] ?? ''))); ?>
                    <?php if (buyza_user_is_verified_seller($seller)): ?>
                        <span class="badge bg-success">Verified Seller</span>
                    <?php endif; ?>
                </h2>

                <p class="seller-detail-line">
                    <i class="fas fa-star"></i>
                    Rating: <?php echo $sellerRating; ?>
                    <span class="seller-divider">|</span>
                    <?php echo $sellerSalesCount; ?> Sales
                </p>

                <p class="seller-detail-line">
                    <i class="fas fa-map-marker-alt"></i>
                    <?php echo htmlspecialchars($sellerLocation); ?>
                    <span class="seller-divider">|</span>
                    Joined 2026
                </p>
            </div>

            <div class="seller-actions">
                <button type="button" class="btn btn-primary w-100 mb-2">Message Seller</button>
                <button type="button" class="btn btn-danger w-100">Report Seller</button>
            </div>
        </div>

        <hr>

        <h4>About</h4>
        <p><?php echo !empty($seller['about']) ? htmlspecialchars($seller['about']) : "No description provided."; ?></p>

        <hr>

        <h4>Seller Listings</h4>

        <div class="row">
            <?php if ($sellerListings && $sellerListings->num_rows > 0): ?>
                <?php while ($listingRow = $sellerListings->fetch_assoc()): ?>
                    <div class="col-md-3">
                        <div class="card mb-3">
                            <img src="assets/images/<?php echo htmlspecialchars($listingRow['image']); ?>" class="product-img" alt="<?php echo htmlspecialchars($listingRow['name']); ?>">
                            <div class="card-body">
                                <h6><?php echo htmlspecialchars($listingRow['name']); ?></h6>
                                <p>R <?php echo number_format((float) $listingRow['price'], 2); ?></p>

                                <?php if (($listingRow['status'] ?? 'available') === 'sold'): ?>
                                    <span class="badge text-bg-danger">Sold</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p>No products listed yet.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <p>Seller not found.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
