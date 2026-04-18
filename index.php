<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include("includes/auth.php");
include("includes/db.php");
include("includes/header.php");

$showOverlay = !$loggedIn;
$category = isset($_GET['category']) ? $conn->real_escape_string($_GET['category']) : null;
$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : null;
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

            <?php if (isset($_GET['register']) && $_GET['register'] === "exists"): ?>
                <p style="color:red;">Email already registered.</p>
            <?php endif; ?>

            <?php if (isset($_GET['register']) && $_GET['register'] === "success"): ?>
                <p style="color:green;">Account created successfully.</p>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <input name="first_name" placeholder="First Name" required><br><br>
                <input name="last_name" placeholder="Last Name" required><br><br>
                <input name="location" placeholder="Location" required><br><br>
                <input name="phone" placeholder="Phone Number" required><br><br>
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
    <div class="bg-secondary text-white p-5 mb-4 banner">
        <h2>Welcome to Buyza</h2>
        <p>Buy and sell safely</p>
    </div>

    <h3 class="mb-4 mt-4">Featured Products</h3>

    <div class="row">
        <?php
        $query = "SELECT * FROM products";

        if (!empty($category)) {
            $query = "SELECT * FROM products WHERE category='$category'";
        }

        $result = $conn->query($query);

        if (!$result) {
            die("SQL ERROR: " . $conn->error);
        }
        ?>

        <?php if ($result->num_rows > 0): ?>
            <?php while ($row = $result->fetch_assoc()): ?>
                <div class="col-md-3">
                    <div class="card mb-3">
                        <img src="assets/images/<?php echo htmlspecialchars($row['image']); ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($row['name']); ?>">
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($row['name']); ?></h5>
                            <p>R <?php echo number_format((float)$row['price'], 2); ?></p>
                            <a href="index.php?product_id=<?php echo (int)$row['product_id']; ?>" class="btn btn-dark">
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

<?php if ($product_id): ?>
    <?php
    $product = $conn->query("
SELECT products.*, CONCAT(users.first_name, ' ', users.last_name) AS seller_name, users.rating, users.location
FROM products
JOIN users ON products.user_id = users.user_id
WHERE products.product_id = $product_id
")->fetch_assoc();
    ?>

    <?php if ($product): ?>
        <?php
        $reviews = $conn->query("
SELECT reviews.rating, reviews.comment, users.first_name, users.last_name
FROM reviews
JOIN users ON reviews.user_id = users.user_id
WHERE reviews.product_id = $product_id
ORDER BY reviews.review_id DESC
");

        $reviewCount = $reviews ? $reviews->num_rows : 0;
        $sellerRating = isset($product['rating']) ? number_format((float)$product['rating'], 1) : "0.0";
        $sellerLocation = !empty($product['location']) ? $product['location'] : "Location not set";
        $canReview = $loggedIn && isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] !== (int)$product['user_id'];
        ?>

        <div class="product-modal">
            <a href="index.php" class="close-btn">&times;</a>

            <div class="product-modal-body">
                <div class="left">
                    <img src="assets/images/<?php echo htmlspecialchars($product['image']); ?>" class="modal-img" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p><strong>R <?php echo number_format((float)$product['price'], 2); ?></strong></p>
                    <p><?php echo htmlspecialchars($product['description']); ?></p>
                    <a href="checkout.php?product_id=<?php echo (int)$product_id; ?>&step=review"
                        class="btn btn-success w-100">
                        Buy Now
                    </a>
                </div>

                <div class="right">
                    <div class="seller-info-card">
                        <h5>Seller Info</h5>
                        <p class="seller-name"><strong><?php echo htmlspecialchars($product['seller_name']); ?></strong></p>
                        <p class="seller-meta-line">
                            <i class="fas fa-star"></i>
                            Rating: <?php echo $sellerRating; ?>
                        </p>
                        <p class="seller-meta-line">
                            <i class="fas fa-map-marker-alt"></i>
                            Location: <?php echo htmlspecialchars($sellerLocation); ?>
                        </p>
                        <a href="seller.php?id=<?php echo (int)$product['user_id']; ?>&from_product=<?php echo (int)$product_id; ?>"
                            class="btn btn-outline-dark w-100 mt-3">
                            View Seller Profile
                        </a>
                    </div>

                    <div class="review-card">
                        <div class="review-header">
                            <h5>Reviews</h5>
                            <span class="review-count"><?php echo $reviewCount; ?></span>
                        </div>

                        <?php if ($canReview): ?>
                            <form method="POST" action="add_review.php" class="review-form">
                                <input type="hidden" name="product_id" value="<?php echo (int)$product_id; ?>">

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
                                <textarea id="comment" name="comment" class="form-control mb-3" rows="3"
                                    placeholder="Share your experience with this product" required></textarea>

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
                                <?php while ($review = $reviews->fetch_assoc()): ?>
                                    <div class="review-item">
                                        <p class="review-author">
                                            <?php echo htmlspecialchars($review['first_name'] . ' ' . $review['last_name']); ?>
                                        </p>
                                        <p class="review-stars">
                                            <i class="fas fa-star"></i>
                                            <?php echo (int)$review['rating']; ?>/5
                                        </p>
                                        <p class="review-comment">
                                            <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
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
<?php endif; ?>

<?php include("includes/footer.php"); ?>
