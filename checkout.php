<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Build a checkout URL while keeping the query string readable.
function checkout_url(array $params)
{
    return "checkout.php?" . http_build_query($params);
}

// Load the product and seller details used by checkout.
function buyza_checkout_product_query($productId)
{
    return "
        SELECT products.*, CONCAT(users.first_name, ' ', users.last_name) AS seller_name, users.location
        FROM products
        JOIN users ON products.user_id = users.user_id
        WHERE products.product_id = $productId
    ";
}

// Read the main checkout inputs.
$productId = isset($_GET['product_id']) ? (int) $_GET['product_id'] : 0;
$transactionId = isset($_GET['transaction_id']) ? (int) $_GET['transaction_id'] : 0;

if (!$loggedIn || $productId <= 0) {
    $redirectUrl = "index.php";

    if ($productId > 0) {
        $redirectUrl .= "?product_id=$productId";
    }

    header("Location: $redirectUrl");
    exit();
}

// Load the selected product.
$productResult = $conn->query(buyza_checkout_product_query($productId));
$product = $productResult ? $productResult->fetch_assoc() : null;

if (!$product) {
    header("Location: index.php");
    exit();
}

// Sellers should not buy their own items.
if ((int) $product["user_id"] === (int) ($_SESSION["user_id"] ?? 0)) {
    header("Location: index.php?product_id=$productId");
    exit();
}

// Background cards behind the checkout modal.
$backgroundProducts = $conn->query("SELECT * FROM products ORDER BY product_id DESC LIMIT 6");

// Allowed steps and selected checkout settings.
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
$checkoutError = "";
$cardErrors = [];

// Keep card form values between submissions.
$cardName = "";
$cardNumber = "";
$cardExpiryMonth = "";
$cardExpiryYear = "";
$cardCvv = "";

// Delivery is required before confirm or complete when delivery is selected.
if (($step === "confirm" || $step === "complete") && $deliveryOption === "delivery" && $meetupPoint === "") {
    $step = "delivery";
    $deliveryError = "Please add a meet-up point address before continuing.";
}

// Price summary values shown across the page.
$productPrice = (float) $product["price"];
$deliveryFee = $deliveryOption === "delivery" ? 85.00 : 0.00;
$serviceFee = $paymentMethod === "escrow" ? max(35.00, round($productPrice * 0.015, 2)) : 0.00;
$totalPayable = $productPrice + $deliveryFee + $serviceFee;
$paymentLabel = $paymentMethod === "escrow" ? "Escrow Payment" : "Direct Payment";
$deliveryLabel = $deliveryOption === "delivery" ? "Delivery" : "Collection";

// Back button target for each step.
$backHref = "index.php?product_id=$productId";

if ($step === "delivery") {
    $backHref = checkout_url([
        "product_id" => $productId,
        "step" => "review",
        "payment_method" => $paymentMethod,
    ]);
} elseif ($step === "confirm") {
    $backHref = checkout_url([
        "product_id" => $productId,
        "step" => "delivery",
        "payment_method" => $paymentMethod,
        "delivery_option" => $deliveryOption,
        "meetup_point" => $meetupPoint,
    ]);
} elseif ($step === "complete") {
    $backHref = checkout_url([
        "product_id" => $productId,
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
$activeStepIndex = array_search($step, $stepKeys, true);

// Stop new checkout steps when the product is already sold.
if ($step !== "complete" && buyza_product_is_sold($product)) {
    $step = "confirm";
    $activeStepIndex = array_search($step, $stepKeys, true);
    $checkoutError = "This product has already been sold.";
}

// Handle the final confirm form with card details.
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["checkout_action"] ?? "") === "place_order") {
    $paymentMethod = $_POST["payment_method"] ?? $paymentMethod;
    $deliveryOption = $_POST["delivery_option"] ?? $deliveryOption;
    $meetupPoint = trim($_POST["meetup_point"] ?? $meetupPoint);
    $cardName = trim($_POST["card_name"] ?? "");
    $cardNumber = preg_replace('/\D+/', '', $_POST["card_number"] ?? "");
    $cardExpiryMonth = trim($_POST["card_expiry_month"] ?? "");
    $cardExpiryYear = trim($_POST["card_expiry_year"] ?? "");
    $cardCvv = preg_replace('/\D+/', '', $_POST["card_cvv"] ?? "");

    $step = "confirm";
    $activeStepIndex = array_search($step, $stepKeys, true);
    $deliveryFee = $deliveryOption === "delivery" ? 85.00 : 0.00;
    $serviceFee = $paymentMethod === "escrow" ? max(35.00, round($productPrice * 0.015, 2)) : 0.00;
    $totalPayable = $productPrice + $deliveryFee + $serviceFee;
    $paymentLabel = $paymentMethod === "escrow" ? "Escrow Payment" : "Direct Payment";
    $deliveryLabel = $deliveryOption === "delivery" ? "Delivery" : "Collection";

    if ($cardName === "") {
        $cardErrors[] = "Cardholder name is required.";
    }

    if (strlen($cardNumber) < 12 || strlen($cardNumber) > 19) {
        $cardErrors[] = "Enter a valid card number.";
    }

    if (!preg_match('/^(0[1-9]|1[0-2])$/', $cardExpiryMonth)) {
        $cardErrors[] = "Choose a valid expiry month.";
    }

    if (!preg_match('/^\d{4}$/', $cardExpiryYear)) {
        $cardErrors[] = "Choose a valid expiry year.";
    }

    if (strlen($cardCvv) < 3 || strlen($cardCvv) > 4) {
        $cardErrors[] = "Enter a valid CVV.";
    }

    if ($deliveryOption === "delivery" && $meetupPoint === "") {
        $cardErrors[] = "Add the delivery address before confirming.";
    }

    if (empty($cardErrors)) {
        $buyerId = (int) ($_SESSION["user_id"] ?? 0);
        $safePaymentMethod = $conn->real_escape_string($paymentMethod);
        $safeDeliveryOption = $conn->real_escape_string($deliveryOption);
        $safeMeetupPoint = $conn->real_escape_string($meetupPoint);
        $safeCardLast4 = $conn->real_escape_string(substr($cardNumber, -4));
        $cardBrand = "Card";

        if (preg_match('/^4/', $cardNumber)) {
            $cardBrand = "Visa";
        } elseif (preg_match('/^5[1-5]/', $cardNumber)) {
            $cardBrand = "Mastercard";
        }

        $safeCardBrand = $conn->real_escape_string($cardBrand);

        $conn->begin_transaction();

        // Lock the product row so two buyers cannot confirm at the same time.
        $freshProductQuery = buyza_checkout_product_query($productId) . " LIMIT 1 FOR UPDATE";
        $freshProductResult = $conn->query($freshProductQuery);
        $freshProduct = $freshProductResult ? $freshProductResult->fetch_assoc() : null;

        if (!$freshProduct || buyza_product_is_sold($freshProduct)) {
            $conn->rollback();
            $checkoutError = "This product has already been sold.";
        } else {
            $sellerId = (int) $freshProduct["user_id"];
            $buyerName = trim(($user["first_name"] ?? "") . " " . ($user["last_name"] ?? ""));

            if ($buyerName === "") {
                $buyerName = $user["email"] ?? "A buyer";
            }

            $safeBuyerNotice = "Your order for " . ($freshProduct["name"] ?? "this item") . " is confirmed.";
            $safeSellerNotice = $buyerName . " bought " . ($freshProduct["name"] ?? "your item") . ".";

            $insertTransactionQuery = "
                INSERT INTO transactions (
                    product_id, buyer_id, seller_id, price, delivery_fee, service_fee, total_amount,
                    payment_method, delivery_option, meetup_point, card_last4, card_brand
                ) VALUES (
                    $productId, $buyerId, $sellerId, '$productPrice', '$deliveryFee', '$serviceFee', '$totalPayable',
                    '$safePaymentMethod', '$safeDeliveryOption', " . ($safeMeetupPoint !== "" ? "'$safeMeetupPoint'" : "NULL") . ", '$safeCardLast4', '$safeCardBrand'
                )
            ";
            $transactionInserted = $conn->query($insertTransactionQuery);
            $newTransactionId = $transactionInserted ? (int) $conn->insert_id : 0;
            $productUpdated = $conn->query("UPDATE products SET status='sold' WHERE product_id = $productId LIMIT 1");
            $buyerNotified = buyza_create_notification($conn, $buyerId, "purchase_confirmed", $safeBuyerNotice, $productId, $newTransactionId);
            $sellerNotified = buyza_create_notification($conn, $sellerId, "product_sold", $safeSellerNotice, $productId, $newTransactionId);

            if ($transactionInserted && $productUpdated && $buyerNotified && $sellerNotified) {
                $conn->commit();

                header("Location: " . checkout_url([
                    "product_id" => $productId,
                    "step" => "complete",
                    "payment_method" => $paymentMethod,
                    "delivery_option" => $deliveryOption,
                    "meetup_point" => $meetupPoint,
                    "transaction_id" => $newTransactionId,
                ]));
                exit();
            }

            $conn->rollback();
            $checkoutError = "We could not confirm the order right now. Please try again.";
        }
    }
}

// Load the finished transaction again for the final summary step.
$completedTransaction = null;

if ($step === "complete" && $transactionId > 0) {
    $buyerId = (int) ($_SESSION["user_id"] ?? 0);
    $completedTransactionQuery = "
        SELECT *
        FROM transactions
        WHERE transaction_id = $transactionId
          AND buyer_id = $buyerId
        LIMIT 1
    ";
    $completedTransactionResult = $conn->query($completedTransactionQuery);
    $completedTransaction = $completedTransactionResult ? $completedTransactionResult->fetch_assoc() : null;

    if ($completedTransaction) {
        $productPrice = (float) $completedTransaction["price"];
        $deliveryFee = (float) $completedTransaction["delivery_fee"];
        $serviceFee = (float) $completedTransaction["service_fee"];
        $totalPayable = (float) $completedTransaction["total_amount"];
        $paymentMethod = $completedTransaction["payment_method"] ?? $paymentMethod;
        $deliveryOption = $completedTransaction["delivery_option"] ?? $deliveryOption;
        $meetupPoint = $completedTransaction["meetup_point"] ?? $meetupPoint;
        $paymentLabel = $paymentMethod === "escrow" ? "Escrow Payment" : "Direct Payment";
        $deliveryLabel = $deliveryOption === "delivery" ? "Delivery" : "Collection";
    }
}

require_once __DIR__ . "/includes/header.php";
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
            <?php while ($backgroundRow = $backgroundProducts->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="card h-100">
                        <img src="assets/images/<?php echo htmlspecialchars($backgroundRow['image']); ?>" class="card-img-top product-img" alt="<?php echo htmlspecialchars($backgroundRow['name']); ?>">
                        <div class="card-body">
                            <h5><?php echo htmlspecialchars($backgroundRow['name']); ?></h5>
                            <p class="mb-0">R <?php echo number_format((float) $backgroundRow['price'], 2); ?></p>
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

        <!-- Step tracker -->
        <div class="d-flex align-items-start justify-content-between gap-2 mb-4 flex-wrap flex-md-nowrap">
            <?php foreach ($stepKeys as $stepIndex => $stepKey): ?>
                <?php
                $isActiveStep = $stepIndex === $activeStepIndex;
                $isFinishedStep = $stepIndex < $activeStepIndex;
                $circleClass = $isActiveStep || $isFinishedStep
                    ? "bg-dark text-white border-dark"
                    : "bg-white text-secondary border-secondary-subtle";
                ?>
                <div class="d-flex align-items-start flex-fill <?php echo $stepIndex === array_key_last($stepKeys) ? "" : "me-md-2"; ?>">
                    <div class="text-center w-100">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle border fw-semibold mb-2 <?php echo $circleClass; ?>"
                            style="width: 38px; height: 38px;">
                            <?php echo $stepIndex + 1; ?>
                        </div>
                        <div class="small fw-semibold"><?php echo $stepLabels[$stepKey]; ?></div>
                    </div>

                    <?php if ($stepIndex < array_key_last($stepKeys)): ?>
                        <div class="d-none d-md-block flex-grow-1 border-top border-secondary-subtle opacity-50 mt-3 ms-2"></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <hr class="text-secondary opacity-25 my-4">

        <?php if ($checkoutError !== ""): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($checkoutError); ?></div>
        <?php endif; ?>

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
                <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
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

            <?php if ($deliveryError !== ""): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($deliveryError); ?></div>
            <?php endif; ?>

            <form method="GET" action="checkout.php">
                <input type="hidden" name="product_id" value="<?php echo $productId; ?>">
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
                    <textarea id="meetup_point" name="meetup_point" class="form-control" rows="3" placeholder="Required only if you choose delivery"><?php echo htmlspecialchars($meetupPoint); ?></textarea>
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
                    <span>R <?php echo number_format($serviceFee, 2); ?></span>
                </div>

                <hr class="text-secondary opacity-25">

                <div class="d-flex justify-content-between fs-5 fw-bold">
                    <span><?php echo $paymentMethod === "escrow" ? "Total Held in Escrow" : "Total Payable"; ?></span>
                    <span>R <?php echo number_format($totalPayable, 2); ?></span>
                </div>

                <?php if ($deliveryOption === "delivery"): ?>
                    <div class="alert alert-light border mt-3 mb-0">
                        <strong>Meet-up point:</strong>
                        <?php echo htmlspecialchars($meetupPoint); ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="border rounded-4 p-3 mb-4">
                <h5 class="mb-3">Add Card</h5>
                <p class="text-secondary small mb-3">Use the card details below to complete your checkout.</p>

                <?php if (!empty($cardErrors)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars(implode(" ", $cardErrors)); ?></div>
                <?php endif; ?>

                <form method="POST" action="checkout.php?product_id=<?php echo $productId; ?>&step=confirm">
                    <input type="hidden" name="checkout_action" value="place_order">
                    <input type="hidden" name="payment_method" value="<?php echo htmlspecialchars($paymentMethod); ?>">
                    <input type="hidden" name="delivery_option" value="<?php echo htmlspecialchars($deliveryOption); ?>">
                    <input type="hidden" name="meetup_point" value="<?php echo htmlspecialchars($meetupPoint); ?>">

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="card_name" class="form-label fw-semibold">Cardholder Name</label>
                            <input type="text" id="card_name" name="card_name" class="form-control" value="<?php echo htmlspecialchars($cardName); ?>" placeholder="Name on card" required>
                        </div>

                        <div class="col-12">
                            <label for="card_number" class="form-label fw-semibold">Card Number</label>
                            <input type="text" id="card_number" name="card_number" class="form-control" value="<?php echo htmlspecialchars($cardNumber); ?>" inputmode="numeric" pattern="[0-9]{12,19}" maxlength="19" placeholder="1234567890123456" oninput="this.value=this.value.replace(/[^0-9]/g,'');" required>
                        </div>

                        <div class="col-md-4">
                            <label for="card_expiry_month" class="form-label fw-semibold">Expiry Month</label>
                            <input type="text" id="card_expiry_month" name="card_expiry_month" class="form-control" value="<?php echo htmlspecialchars($cardExpiryMonth); ?>" inputmode="numeric" pattern="[0-9]{2}" maxlength="2" placeholder="MM" oninput="this.value=this.value.replace(/[^0-9]/g,'');" required>
                        </div>

                        <div class="col-md-4">
                            <label for="card_expiry_year" class="form-label fw-semibold">Expiry Year</label>
                            <input type="text" id="card_expiry_year" name="card_expiry_year" class="form-control" value="<?php echo htmlspecialchars($cardExpiryYear); ?>" inputmode="numeric" pattern="[0-9]{4}" maxlength="4" placeholder="YYYY" oninput="this.value=this.value.replace(/[^0-9]/g,'');" required>
                        </div>

                        <div class="col-md-4">
                            <label for="card_cvv" class="form-label fw-semibold">CVV</label>
                            <input type="password" id="card_cvv" name="card_cvv" class="form-control" value="<?php echo htmlspecialchars($cardCvv); ?>" inputmode="numeric" pattern="[0-9]{3,4}" maxlength="4" placeholder="123" oninput="this.value=this.value.replace(/[^0-9]/g,'');" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-4">
                        <button type="submit" class="btn btn-dark px-4" <?php echo buyza_product_is_sold($product) ? "disabled" : ""; ?>>
                            Confirm Order <i class="fas fa-check ms-2"></i>
                        </button>
                    </div>
                </form>
            </div>
        <?php else: ?>
            <div class="text-center py-4">
                <div class="display-6 text-success mb-3">
                    <i class="fas fa-circle-check"></i>
                </div>

                <h4 class="mb-2">Order Confirmed</h4>
                <p class="text-secondary mb-4">
                    Your order has been confirmed and short notifications were sent to both buyer and seller.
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

                    <?php if ($completedTransaction && !empty($completedTransaction["card_last4"])): ?>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Card</span>
                            <span><?php echo htmlspecialchars(($completedTransaction["card_brand"] ?? "Card") . " ending " . ($completedTransaction["card_last4"] ?? "")); ?></span>
                        </div>
                    <?php endif; ?>

                    <hr class="text-secondary opacity-25">

                    <div class="d-flex justify-content-between fw-bold">
                        <span><?php echo $paymentMethod === "escrow" ? "Total Held in Escrow" : "Total Payable"; ?></span>
                        <span>R <?php echo number_format($totalPayable, 2); ?></span>
                    </div>
                </div>

                <a href="index.php?product_id=<?php echo $productId; ?>" class="btn btn-dark">
                    Back to Product
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
