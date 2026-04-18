<?php
include("includes/auth.php");
include("includes/db.php");

$product_id = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

if (!$loggedIn || $product_id <= 0) {
    header("Location: index.php" . ($product_id > 0 ? "?product_id=$product_id" : ""));
    exit();
}

$product = $conn->query("
SELECT products.*, CONCAT(users.first_name, ' ', users.last_name) AS seller_name, users.location
FROM products
JOIN users ON products.user_id = users.user_id
WHERE products.product_id = $product_id
")->fetch_assoc();

if (!$product) {
    header("Location: index.php");
    exit();
}

$backgroundProducts = $conn->query("SELECT * FROM products ORDER BY product_id DESC LIMIT 6");

function checkout_url(array $params): string
{
    return "checkout.php?" . http_build_query($params);
}

$allowedSteps = ["review", "delivery", "confirm", "complete"];
$step = $_GET["step"] ?? "review";
if (!in_array($step, $allowedSteps, true)) {
    $step = "review";
}

$paymentMethod = $_GET["payment_method"] ?? "escrow";
if (!in_array($paymentMethod, ["escrow", "direct"], true)) {
    $paymentMethod = "escrow";
}

$deliveryOption = $_GET["delivery_option"] ?? "collect";
if (!in_array($deliveryOption, ["collect", "delivery"], true)) {
    $deliveryOption = "collect";
}

$meetupPoint = trim($_GET["meetup_point"] ?? "");
$deliveryError = "";

if (($step === "confirm" || $step === "complete") && $deliveryOption === "delivery" && $meetupPoint === "") {
    $step = "delivery";
    $deliveryError = "Please add a meet-up point address before continuing.";
}

$productPrice = (float)$product["price"];
$deliveryFee = $deliveryOption === "delivery" ? 85.00 : 0.00;
$escrowFee = $paymentMethod === "escrow" ? max(35.00, round($productPrice * 0.015, 2)) : 0.00;
$totalHeld = $productPrice + $deliveryFee + $escrowFee;
$paymentLabel = $paymentMethod === "escrow" ? "Escrow Payment" : "Direct Payment";
$deliveryLabel = $deliveryOption === "delivery" ? "Delivery" : "Collection";

$backHref = "index.php?product_id=$product_id";
if ($step === "delivery") {
    $backHref = checkout_url([
        "product_id" => $product_id,
        "step" => "review",
        "payment_method" => $paymentMethod,
    ]);
} elseif ($step === "confirm") {
    $backHref = checkout_url([
        "product_id" => $product_id,
        "step" => "delivery",
        "payment_method" => $paymentMethod,
        "delivery_option" => $deliveryOption,
        "meetup_point" => $meetupPoint,
    ]);
} elseif ($step === "complete") {
    $backHref = checkout_url([
        "product_id" => $product_id,
        "step" => "confirm",
        "payment_method" => $paymentMethod,
        "delivery_option" => $deliveryOption,
        "meetup_point" => $meetupPoint,
    ]);
}

$stepKeys = ["review", "delivery", "confirm", "complete"];
$stepLabels = [
    "review" => "Order Review",
    "delivery" => "Delivery",
    "confirm" => "Confirm",
    "complete" => "Done",
];
$activeIndex = array_search($step, $stepKeys, true);

include("includes/header.php");
?>

<div class="main pb-5">
    <div class="bg-secondary text-white p-5 mb-4 banner">
        <div>
            <h2>Welcome to Buyza</h2>
            <p>Buy and sell safely</p>
        </div>
    </div>

    <h3 class="mb-4 mt-4">Featured Products</h3>

    <div class="row g-3 opacity-50">
        <?php if ($backgroundProducts && $backgroundProducts->num_rows > 0): ?>
            <?php while ($row = $backgroundProducts->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="card h-100">
                        <img src="assets/images/<?php echo htmlspecialchars($row['image']); ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($row['name']); ?>">
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($row['name']); ?></h5>
                            <p class="mb-0">R <?php echo number_format((float)$row['price'], 2); ?></p>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-lg border-0 position-fixed top-50 start-50 translate-middle w-100"
    style="max-width: 720px; width: calc(100% - 24px); max-height: calc(100vh - 110px); overflow-y: auto; z-index: 3500;">
    <div class="card-body p-4">
        <div class="mb-4">
            <a href="<?php echo $backHref; ?>" class="btn btn-link text-dark text-decoration-none px-0">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>

        <div class="d-flex align-items-start justify-content-between gap-2 mb-4 flex-wrap flex-md-nowrap">
            <?php foreach ($stepKeys as $index => $stepKey): ?>
                <?php
                $isActive = $index === $activeIndex;
                $isDone = $index < $activeIndex;
                $circleClass = $isActive || $isDone ? "bg-dark text-white border-dark" : "bg-white text-secondary border-secondary-subtle";
                ?>
                <div class="d-flex align-items-start flex-fill <?php echo $index === array_key_last($stepKeys) ? "" : "me-md-2"; ?>">
                    <div class="text-center w-100">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle border fw-semibold mb-2 <?php echo $circleClass; ?>"
                            style="width: 38px; height: 38px;">
                            <?php echo $index + 1; ?>
                        </div>
                        <div class="small fw-semibold"><?php echo $stepLabels[$stepKey]; ?></div>
                    </div>
                    <?php if ($index < array_key_last($stepKeys)): ?>
                        <div class="d-none d-md-block flex-grow-1 border-top border-secondary-subtle opacity-50 mt-3 ms-2"></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <hr class="text-secondary opacity-25 my-4">

        <?php if ($step === "review"): ?>
            <h4 class="mb-3">Order Summary</h4>

            <div class="border rounded-4 p-3 mb-4">
                <div class="d-flex flex-column flex-md-row gap-3 align-items-md-center">
                    <img src="assets/images/<?php echo htmlspecialchars($product["image"]); ?>"
                        alt="<?php echo htmlspecialchars($product["name"]); ?>"
                        class="rounded-3 border"
                        style="width: 88px; height: 88px; object-fit: cover;">

                    <div class="flex-grow-1">
                        <h5 class="mb-1"><?php echo htmlspecialchars($product["name"]); ?></h5>
                        <p class="text-secondary mb-1">Seller: <?php echo htmlspecialchars($product["seller_name"]); ?></p>
                        <p class="text-secondary mb-0">Location: <?php echo htmlspecialchars($product["location"] ?: "Location not set"); ?></p>
                    </div>

                    <div class="text-md-end">
                        <p class="fs-5 fw-bold mb-0">R <?php echo number_format($productPrice, 2); ?></p>
                    </div>
                </div>
            </div>

            <hr class="text-secondary opacity-25 my-4">

            <div class="mb-4">
                <h5 class="mb-2">What is Escrow?</h5>
                <p class="text-secondary mb-3">
                    Your payment is held securely until the order is collected or delivered and you are satisfied.
                </p>

                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="border rounded-4 h-100 p-3 text-center">
                            <div class="fs-3 mb-2"><i class="fas fa-wallet"></i></div>
                            <h6>1. You Pay</h6>
                            <p class="small text-secondary mb-0">We hold the money safely while the order is in progress.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 h-100 p-3 text-center">
                            <div class="fs-3 mb-2"><i class="fas fa-truck"></i></div>
                            <h6>2. Seller Delivers</h6>
                            <p class="small text-secondary mb-0">The seller arranges delivery or collection with you.</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="border rounded-4 h-100 p-3 text-center">
                            <div class="fs-3 mb-2"><i class="fas fa-shield-halved"></i></div>
                            <h6>3. You Confirm</h6>
                            <p class="small text-secondary mb-0">Once all is good, the seller gets paid.</p>
                        </div>
                    </div>
                </div>
            </div>

            <hr class="text-secondary opacity-25 my-4">

            <form method="GET" action="checkout.php">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" name="step" value="delivery">

                <h5 class="mb-3">Choose Payment Method</h5>

                <label class="form-check border rounded-4 p-3 mb-3 d-block">
                    <input class="form-check-input me-2" type="radio" name="payment_method" value="escrow" <?php echo $paymentMethod === "escrow" ? "checked" : ""; ?>>
                    <span class="fw-semibold">Escrow Payment</span>
                    <span class="badge text-bg-warning ms-2">Recommended</span>
                    <span class="d-block small text-secondary mt-1">Pay securely. We hold your money until the order is completed.</span>
                </label>

                <label class="form-check border rounded-4 p-3 mb-3 d-block">
                    <input class="form-check-input me-2" type="radio" name="payment_method" value="direct" <?php echo $paymentMethod === "direct" ? "checked" : ""; ?>>
                    <span class="fw-semibold">Direct Payment</span>
                    <span class="d-block small text-secondary mt-1">Pay the seller directly without escrow protection.</span>
                </label>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-dark px-4">
                        Continue to Delivery <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </form>
        <?php elseif ($step === "delivery"): ?>
            <h4 class="mb-3">Delivery Details</h4>

            <div class="border rounded-4 p-3 mb-4">
                <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
                    <div>
                        <p class="mb-1 fw-semibold"><?php echo htmlspecialchars($product["name"]); ?></p>
                        <p class="mb-1 text-secondary">Seller: <?php echo htmlspecialchars($product["seller_name"]); ?></p>
                        <p class="mb-0 text-secondary">Payment: <?php echo $paymentLabel; ?></p>
                    </div>
                    <div class="text-md-end">
                        <p class="fs-5 fw-bold mb-0">R <?php echo number_format($productPrice, 2); ?></p>
                    </div>
                </div>
            </div>

            <?php if ($deliveryError): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($deliveryError); ?></div>
            <?php endif; ?>

            <form method="GET" action="checkout.php">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" name="step" value="confirm">
                <input type="hidden" name="payment_method" value="<?php echo htmlspecialchars($paymentMethod); ?>">

                <h5 class="mb-3">Choose Fulfilment</h5>

                <label class="form-check border rounded-4 p-3 mb-3 d-block">
                    <input class="form-check-input me-2" type="radio" name="delivery_option" value="collect" <?php echo $deliveryOption === "collect" ? "checked" : ""; ?>>
                    <span class="fw-semibold">Collection</span>
                    <span class="d-block small text-secondary mt-1">Arrange a safe collection point with the seller.</span>
                </label>

                <label class="form-check border rounded-4 p-3 mb-3 d-block">
                    <input class="form-check-input me-2" type="radio" name="delivery_option" value="delivery" <?php echo $deliveryOption === "delivery" ? "checked" : ""; ?>>
                    <span class="fw-semibold">Delivery</span>
                    <span class="d-block small text-secondary mt-1">Add a meet-up point or delivery address below.</span>
                </label>

                <div class="mb-4">
                    <label for="meetup_point" class="form-label fw-semibold">Meet-up point / delivery address</label>
                    <textarea id="meetup_point" name="meetup_point" class="form-control" rows="3"
                        placeholder="Required only if you choose delivery"><?php echo htmlspecialchars($meetupPoint); ?></textarea>
                </div>

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-dark px-4">
                        Continue to Summary <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </div>
            </form>
        <?php elseif ($step === "confirm"): ?>
            <h4 class="mb-3">Confirm Order</h4>

            <div class="border rounded-4 p-3 mb-4">
                <div class="d-flex flex-column flex-md-row gap-3 align-items-md-center">
                    <img src="assets/images/<?php echo htmlspecialchars($product["image"]); ?>"
                        alt="<?php echo htmlspecialchars($product["name"]); ?>"
                        class="rounded-3 border"
                        style="width: 88px; height: 88px; object-fit: cover;">

                    <div class="flex-grow-1">
                        <h5 class="mb-1"><?php echo htmlspecialchars($product["name"]); ?></h5>
                        <p class="text-secondary mb-1">Seller: <?php echo htmlspecialchars($product["seller_name"]); ?></p>
                        <p class="text-secondary mb-1">Payment: <?php echo $paymentLabel; ?></p>
                        <p class="text-secondary mb-0">Fulfilment: <?php echo $deliveryLabel; ?></p>
                    </div>
                </div>
            </div>

            <div class="border rounded-4 p-3 mb-4">
                <h5 class="mb-3">Order Totals</h5>
                <div class="d-flex justify-content-between mb-2">
                    <span>Product Price</span>
                    <span>R <?php echo number_format($productPrice, 2); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span>Delivery Fee</span>
                    <span>R <?php echo number_format($deliveryFee, 2); ?></span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span><?php echo $paymentMethod === "escrow" ? "Escrow Service Fee" : "Payment Processing Fee"; ?></span>
                    <span>R <?php echo number_format($escrowFee, 2); ?></span>
                </div>
                <hr class="text-secondary opacity-25">
                <div class="d-flex justify-content-between fs-5 fw-bold">
                    <span><?php echo $paymentMethod === "escrow" ? "Total Held in Escrow" : "Total Payable"; ?></span>
                    <span>R <?php echo number_format($totalHeld, 2); ?></span>
                </div>

                <?php if ($deliveryOption === "delivery"): ?>
                    <div class="alert alert-light border mt-3 mb-0">
                        <strong>Meet-up point:</strong>
                        <?php echo htmlspecialchars($meetupPoint); ?>
                    </div>
                <?php endif; ?>
            </div>

            <form method="GET" action="checkout.php">
                <input type="hidden" name="product_id" value="<?php echo $product_id; ?>">
                <input type="hidden" name="step" value="complete">
                <input type="hidden" name="payment_method" value="<?php echo htmlspecialchars($paymentMethod); ?>">
                <input type="hidden" name="delivery_option" value="<?php echo htmlspecialchars($deliveryOption); ?>">
                <input type="hidden" name="meetup_point" value="<?php echo htmlspecialchars($meetupPoint); ?>">

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-dark px-4">
                        Confirm Order <i class="fas fa-check ms-2"></i>
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div class="text-center py-4">
                <div class="display-6 text-success mb-3">
                    <i class="fas fa-circle-check"></i>
                </div>
                <h4 class="mb-2">Order Ready</h4>
                <p class="text-secondary mb-4">
                    Your escrow checkout preview is complete. The summary is ready, and later this can be connected to email and real payments.
                </p>

                <div class="border rounded-4 p-3 text-start mx-auto mb-4" style="max-width: 520px;">
                    <div class="d-flex justify-content-between mb-2">
                        <span>Product</span>
                        <span><?php echo htmlspecialchars($product["name"]); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Seller</span>
                        <span><?php echo htmlspecialchars($product["seller_name"]); ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Payment Method</span>
                        <span><?php echo $paymentLabel; ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span>Fulfilment</span>
                        <span><?php echo $deliveryLabel; ?></span>
                    </div>
                    <hr class="text-secondary opacity-25">
                    <div class="d-flex justify-content-between fw-bold">
                        <span><?php echo $paymentMethod === "escrow" ? "Total Held in Escrow" : "Total Payable"; ?></span>
                        <span>R <?php echo number_format($totalHeld, 2); ?></span>
                    </div>
                </div>

                <a href="index.php?product_id=<?php echo $product_id; ?>" class="btn btn-dark">
                    Back to Product
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include("includes/footer.php"); ?>
