<?php
include("includes/auth.php");
include("includes/db.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$fromProduct = isset($_GET['from_product']) ? (int)$_GET['from_product'] : 0;

$seller = $conn->query("SELECT * FROM users WHERE user_id='$id'")->fetch_assoc();
$listings = $conn->query("SELECT * FROM products WHERE user_id='$id'");
$sellerProfileImage = null;

if (!empty($seller['profile_pic']) && file_exists("assets/images/" . $seller['profile_pic'])) {
    $sellerProfileImage = "assets/images/" . $seller['profile_pic'];
}

$sellerRating = isset($seller['rating']) ? number_format((float)$seller['rating'], 1) : "0.0";
$sellerLocation = !empty($seller['location']) ? $seller['location'] : "Location not set";
$salesCount = $listings ? $listings->num_rows : 0;

include("includes/header.php");
?>

<a href="<?php echo $fromProduct ? 'index.php?product_id=' . $fromProduct : 'index.php'; ?>" class="close-btnn">&times;</a>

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
                    <span class="badge bg-success">Trusted Seller</span>
                </h2>

                <p class="seller-detail-line">
                    <i class="fas fa-star"></i>
                    Rating: <?php echo $sellerRating; ?>
                    <span class="seller-divider">|</span>
                    <?php echo $salesCount; ?> Sales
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
            <?php if ($salesCount > 0): ?>
                <?php while ($p = $listings->fetch_assoc()): ?>
                    <div class="col-md-3">
                        <div class="card mb-3">
                            <img src="assets/images/<?php echo htmlspecialchars($p['image']); ?>" class="product-img" alt="<?php echo htmlspecialchars($p['name']); ?>">
                            <div class="card-body">
                                <h6><?php echo htmlspecialchars($p['name']); ?></h6>
                                <p>R <?php echo number_format((float)$p['price'], 2); ?></p>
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

<?php include("includes/footer.php"); ?>
