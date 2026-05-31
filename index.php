<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Read the main page filters.
$showOverlay = !$loggedIn;
$selectedCategory = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : null;
$searchText = trim($_GET['search'] ?? '');
$safeSearchText = $conn->real_escape_string($searchText);
$selectedProductId = isset($_GET['product_id']) ? (int) $_GET['product_id'] : null;

// Registration notices shown inside the modal.
$registerNoticeMap = [
    "exists" => ["text" => "Email already registered.", "color" => "red"],
    "invalid_email" => ["text" => "Please enter a valid email address.", "color" => "red"],
    "invalid_phone" => ["text" => "Please enter a valid phone number using digits only.", "color" => "red"],
    "invalid" => ["text" => "Please complete all required fields.", "color" => "red"],
    "success" => ["text" => "Account created successfully.", "color" => "green"],
];
$registerNoticeKey = $_GET['register'] ?? '';
$registerNotice = $registerNoticeMap[$registerNoticeKey] ?? null;

// Build the main products query.
$productConditions = [];
$productsQuery = "SELECT * FROM products";

if (!empty($selectedCategory)) {
    $productConditions[] = "category = '$selectedCategory'";
}

if ($safeSearchText !== '') {
    $productConditions[] = "(name LIKE '%$safeSearchText%' OR description LIKE '%$safeSearchText%' OR category LIKE '%$safeSearchText%')";
}

if (!empty($productConditions)) {
    $productsQuery .= " WHERE " . implode(" AND ", $productConditions);
}

$productsResult = $conn->query($productsQuery);

if (!$productsResult) {
    die("SQL ERROR: " . $conn->error);
}

// Load the selected product details for the modal, if needed.
$selectedProduct = null;
$reviewsResult = null;
$reviewCount = 0;
$sellerRating = "0.0";
$sellerLocation = "Location not set";
$canReviewProduct = false;
$selectedProductIsSold = false;

if ($selectedProductId) {
    $selectedProductQuery = "
        SELECT products.*, CONCAT(users.first_name, ' ', users.last_name) AS seller_name, users.rating, users.location
        FROM products
        JOIN users ON products.user_id = users.user_id
        WHERE products.product_id = $selectedProductId
    ";
    $selectedProductResult = $conn->query($selectedProductQuery);
    $selectedProduct = $selectedProductResult ? $selectedProductResult->fetch_assoc() : null;

    if ($selectedProduct) {
        $reviewsQuery = "
            SELECT reviews.rating, reviews.comment, users.first_name, users.last_name
            FROM reviews
            JOIN users ON reviews.user_id = users.user_id
            WHERE reviews.product_id = $selectedProductId
            ORDER BY reviews.review_id DESC
        ";
        $reviewsResult = $conn->query($reviewsQuery);
        $reviewCount = $reviewsResult ? $reviewsResult->num_rows : 0;
        $sellerRating = isset($selectedProduct['rating']) ? number_format((float) $selectedProduct['rating'], 1) : "0.0";
        $sellerLocation = !empty($selectedProduct['location']) ? $selectedProduct['location'] : "Location not set";
        $canReviewProduct = $loggedIn && isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] !== (int) $selectedProduct['user_id'];
        $selectedProductIsSold = buyza_product_is_sold($selectedProduct);
    }
}

require_once __DIR__ . "/includes/header.php";
?>

<?php if ($showOverlay): ?>
    <div class="overlay"></div>
<?php endif; ?>

<?php if (!$loggedIn): ?>
    <div class="login-modal">
        <div id="loginForm">
            <h3>Login to Buyza</h3>

            <form method="POST" action="login.php">
                <input type="email" name="email" placeholder="Email" required><br><br>
                <input type="password" name="password" placeholder="Password" required><br><br>
                <button type="submit">Login</button>
            </form>

            <p>
                Dont have an account?
                <a href="javascript:void(0)" onclick="showRegister()">Register</a>
            </p>
        </div>

        <div id="registerForm" style="display:none;">
            <h3>Create Account</h3>

            <?php if ($registerNotice): ?>
                <p style="color:<?php echo htmlspecialchars($registerNotice['color']); ?>;">
                    <?php echo htmlspecialchars($registerNotice['text']); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <input name="first_name" placeholder="First Name" required><br><br>
                <input name="last_name" placeholder="Last Name" required><br><br>
                <input name="location" placeholder="Location" required><br><br>
                <input name="phone" type="tel" inputmode="numeric" pattern="[0-9]{10,15}" maxlength="15" placeholder="Phone Number" required><br><br>
                <input type="email" name="email" placeholder="Email" required><br><br>
                <input type="password" name="password" placeholder="Password" required><br><br>
                <button type="submit">Register</button>

                <p>
                    Already have an account?
                    <a href="javascript:void(0)" onclick="showLogin()">Login</a>
                </p>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="main">
    <?php if ($searchText === ""): ?>
        <div class="banner mb-4" data-slider>
            <div class="banner-track">
                <div class="banner-slide is-active">
                    <img src="assets/images/Banner1.png" alt="Buyza banner 1" class="banner-image-1">
                </div>
                <div class="banner-slide">
                    <img src="assets/images/Banner 2.png" alt="Buyza banner 2" class="banner-image-2">
                </div>
                <div class="banner-slide">
                    <img src="assets/images/Banner 3.png" alt="Buyza banner 3">
                </div>
                <div class="banner-slide">
                    <img src="assets/images/Banner 4.png" alt="Buyza banner 4">
                </div>
            </div>

            <div class="banner-dots" aria-label="Banner navigation">
                <button type="button" class="banner-dot is-active" data-slide="0" aria-label="Show banner 1"></button>
                <button type="button" class="banner-dot" data-slide="1" aria-label="Show banner 2"></button>
                <button type="button" class="banner-dot" data-slide="2" aria-label="Show banner 3"></button>
                <button type="button" class="banner-dot" data-slide="3" aria-label="Show banner 4"></button>
            </div>
        </div>
    <?php endif; ?>

    <h3 class="mb-4 mt-4">
        <?php if ($searchText !== ""): ?>
            Search Results for "<?php echo htmlspecialchars($searchText); ?>"
        <?php else: ?>
            Featured Products
        <?php endif; ?>
    </h3>

    <div class="row">
        <?php if ($productsResult->num_rows > 0): ?>
            <?php while ($productRow = $productsResult->fetch_assoc()): ?>
                <div class="col-md-3">
                    <div class="card mb-3">
                        <img src="assets/images/<?php echo htmlspecialchars($productRow['image']); ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($productRow['name']); ?>">
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($productRow['name']); ?></h5>
                            <p>R <?php echo number_format((float) $productRow['price'], 2); ?></p>
                            <a href="index.php?product_id=<?php echo (int) $productRow['product_id']; ?>" class="btn btn-dark">
                                View
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No products found.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($selectedProduct): ?>
    <div class="product-modal">
        <a href="index.php" class="close-btn">&times;</a>

        <div class="product-modal-body">
            <div class="left">
                <img src="assets/images/<?php echo htmlspecialchars($selectedProduct['image']); ?>" class="modal-img" alt="<?php echo htmlspecialchars($selectedProduct['name']); ?>">
                <h3><?php echo htmlspecialchars($selectedProduct['name']); ?></h3>
                <p><strong>R <?php echo number_format((float) $selectedProduct['price'], 2); ?></strong></p>
                <p><?php echo htmlspecialchars($selectedProduct['description']); ?></p>

                <?php if ($selectedProductIsSold): ?>
                    <button type="button" class="btn btn-sold w-100" disabled>Sold</button>
                <?php else: ?>
                    <a href="checkout.php?product_id=<?php echo (int) $selectedProductId; ?>&step=review" class="btn btn-success w-100">
                        Buy Now
                    </a>
                <?php endif; ?>
            </div>

            <div class="right">
                <div class="seller-info-card">
                    <h5>Seller Info</h5>
                    <p class="seller-name">
                        <strong><?php echo htmlspecialchars($selectedProduct['seller_name']); ?></strong>
                        <?php if (buyza_user_is_verified_seller($selectedProduct)): ?>
                            <span class="badge bg-success ms-2">Verified Seller</span>
                        <?php endif; ?>
                    </p>

                    <p class="seller-meta-line">
                        <i class="fas fa-star"></i>
                        Rating: <?php echo $sellerRating; ?>
                    </p>

                    <p class="seller-meta-line">
                        <i class="fas fa-map-marker-alt"></i>
                        Location: <?php echo htmlspecialchars($sellerLocation); ?>
                    </p>

                    <a href="seller.php?id=<?php echo (int) $selectedProduct['user_id']; ?>&from_product=<?php echo (int) $selectedProductId; ?>" class="btn btn-outline-dark w-100 mt-3">
                        View Seller Profile
                    </a>
                </div>

                <div class="review-card">
                    <div class="review-header">
                        <h5>Reviews</h5>
                        <span class="review-count"><?php echo $reviewCount; ?></span>
                    </div>

                    <?php if ($canReviewProduct): ?>
                        <form method="POST" action="add_review.php" class="review-form">
                            <input type="hidden" name="product_id" value="<?php echo (int) $selectedProductId; ?>">

                            <label for="rating">Rating</label>
                            <select id="rating" name="rating" class="form-select mb-2" required>
                                <option value="">Choose rating</option>
                                <option value="5">5 - Excellent</option>
                                <option value="4">4 - Good</option>
                                <option value="3">3 - Average</option>
                                <option value="2">2 - Poor</option>
                                <option value="1">1 - Bad</option>
                            </select>

                            <label for="comment">Review</label>
                            <textarea id="comment" name="comment" class="form-control mb-3" rows="3" placeholder="Share your experience with this product" required></textarea>

                            <button type="submit" class="btn btn-warning w-100">Submit Review</button>
                        </form>
                    <?php elseif (!$loggedIn): ?>
                        <button type="button" class="btn btn-warning w-100 mb-3" disabled>Review Product</button>
                        <p class="review-note">Log in to leave a review.</p>
                    <?php else: ?>
                        <button type="button" class="btn btn-warning w-100 mb-3" disabled>Review Product</button>
                        <p class="review-note">You cannot review your own product.</p>
                    <?php endif; ?>

                    <div class="review-list">
                        <?php if ($reviewCount > 0): ?>
                            <?php while ($reviewRow = $reviewsResult->fetch_assoc()): ?>
                                <div class="review-item">
                                    <p class="review-author">
                                        <?php echo htmlspecialchars($reviewRow['first_name'] . ' ' . $reviewRow['last_name']); ?>
                                    </p>
                                    <p class="review-stars">
                                        <i class="fas fa-star"></i>
                                        <?php echo (int) $reviewRow['rating']; ?>/5
                                    </p>
                                    <p class="review-comment">
                                        <?php echo nl2br(htmlspecialchars($reviewRow['comment'])); ?>
                                    </p>
                                </div>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <p class="review-note">No reviews yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
