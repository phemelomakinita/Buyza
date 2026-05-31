<?php
// Make sure the database connection is available.
if (!isset($conn)) {
    require_once __DIR__ . "/db.php";
}

require_once __DIR__ . "/settings_requests.php";

// Some pages include the header after auth.php, but this fallback keeps it safe.
if (!isset($loggedIn)) {
    $loggedIn = !empty($_SESSION['user_id']);
}

// Sidebar notice messages after a settings request is submitted.
$settingsNoticeMap = [
    "sent" => [
        "message" => "Request Sent",
        "class" => "is-success",
    ],
    "exists" => [
        "message" => "Already Pending",
        "class" => "is-muted",
    ],
    "error" => [
        "message" => "Request Failed",
        "class" => "is-error",
    ],
    "invalid" => [
        "message" => "Unavailable",
        "class" => "is-error",
    ],
];

// Reused values for the header and right sidebars.
$settingsNoticeKey = $_GET["settings_notice"] ?? "";
$settingsNotice = $settingsNoticeMap[$settingsNoticeKey] ?? null;
$settingsRedirectTo = $_SERVER["REQUEST_URI"] ?? "index.php";
$searchQuery = trim($_GET["search"] ?? "");
$activeCategory = trim($_GET["category"] ?? "");
$storeCategories = [
    "Electronics",
    "Vehicles",
    "Clothing",
    "Home",
    "Books",
    "Sports",
    "Outdoors",
    "Kids",
    "Pets",
    "Collectibles",
    "Services",
];
$accountRequestItems = [
    [
        "type" => "change_email",
        "icon" => "fa-envelope",
        "title" => "Request Email Change",
    ],
    [
        "type" => "change_password",
        "icon" => "fa-key",
        "title" => "Request Password Change",
    ],
    [
        "type" => "update_phone",
        "icon" => "fa-phone",
        "title" => "Request Phone Update",
    ],
    [
        "type" => "update_location",
        "icon" => "fa-location-dot",
        "title" => "Request Location Update",
    ],
    [
        "type" => "delete_account",
        "icon" => "fa-trash-can",
        "title" => "Request Account Deletion",
    ],
];

$pendingSettingsRequests = [];
$userNotifications = [];
$isAdminViewer = false;
$profileImage = null;

// Load user-specific sidebar data only when someone is logged in.
if ($loggedIn && !empty($user["user_id"])) {
    $currentUserId = (int) $user["user_id"];
    $pendingSettingsRequests = buyza_user_pending_settings_requests($conn, $currentUserId);
    $userNotifications = buyza_fetch_notifications($conn, $currentUserId, 10);

    if (function_exists("buyza_is_admin")) {
        $isAdminViewer = buyza_is_admin($user);
    }

    if (!empty($user["profile_pic"])) {
        $profileImagePath = "assets/images/" . $user["profile_pic"];

        if (file_exists($profileImagePath)) {
            $profileImage = $profileImagePath;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Buyza</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body class="<?php echo !$loggedIn ? 'locked' : ''; ?>">
    <!-- Top navigation -->
    <nav class="navbar navbar-dark bg-dark fixed-top px-3">
        <i class="fas fa-bars text-white" id="menuToggle"></i>

        <a href="index.php" class="btn btn-outline-light btn-sm ms-3 me-2 header-home-btn">
            <i class="fas fa-house me-1"></i>Home
        </a>

        <a href="index.php" class="navbar-brand buyza-logo mb-0">
            <span class="buyza-logo-buy">Buy</span><span class="buyza-logo-za">za</span>
        </a>

        <form method="GET" action="index.php" class="header-search-wrap mx-3">
            <?php if ($activeCategory !== ""): ?>
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($activeCategory); ?>">
            <?php endif; ?>

            <input
                class="form-control header-search-input"
                type="text"
                name="search"
                value="<?php echo htmlspecialchars($searchQuery); ?>"
                placeholder="Search products...">
        </form>

        <a href="add_product.php" class="btn btn-warning mx-2 sell-btn">Sell</a>

        <?php if ($isAdminViewer): ?>
            <a href="admin/index.php" class="btn btn-outline-info mx-2">Admin</a>
        <?php endif; ?>

        <div class="text-white d-flex align-items-center">
            <i class="fas fa-bell mx-2" onclick="toggleNotifications()"></i>
            <i class="fas fa-user mx-2" onclick="toggleProfile()"></i>
            <i class="fas fa-cog mx-2" onclick="toggleSettings()"></i>

            <a href="logout.php" class="text-white">
                <i class="fas fa-sign-out-alt mx-2"></i>
            </a>
        </div>
    </nav>

    <!-- Left category sidebar -->
    <div id="sidebar" class="bg-dark text-white p-3">
        <h4 class="category-title">Categories</h4>

        <?php foreach ($storeCategories as $categoryName): ?>
            <p>
                <a href="index.php?category=<?php echo urlencode($categoryName); ?>" class="category-link">
                    <?php echo htmlspecialchars($categoryName); ?>
                </a>
            </p>
        <?php endforeach; ?>
    </div>

    <?php if ($loggedIn): ?>
        <!-- Notifications sidebar -->
        <div id="notificationsSidebar">
            <div class="settings-sidebar-header">
                <h4 class="settings-sidebar-title">Notifications</h4>
            </div>

            <?php if (!empty($userNotifications)): ?>
                <div class="notifications-list">
                    <?php foreach ($userNotifications as $notification): ?>
                        <div class="notification-item">
                            <p class="notification-message mb-1"><?php echo htmlspecialchars($notification["message"] ?? ""); ?></p>
                            <p class="notification-time mb-0"><?php echo htmlspecialchars(date("d M Y H:i", strtotime($notification["created_at"] ?? "now"))); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="settings-empty-state">
                    <p class="notifications-empty-text">No notifications yet.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Profile sidebar -->
        <div id="profileSidebar">
            <?php if (!empty($user)): ?>
                <h4 class="text-center">Your Profile</h4>

                <?php if ($profileImage): ?>
                    <img src="<?php echo $profileImage; ?>" alt="Profile picture" class="profile-sidebar-pic">
                <?php else: ?>
                    <div class="profile-sidebar-pic profile-sidebar-placeholder">
                        <?php echo strtoupper(substr($user["first_name"] ?? "U", 0, 1)); ?>
                    </div>
                <?php endif; ?>

                <div class="text-center">
                    <p>
                        <strong>
                            <?php echo htmlspecialchars(($user["first_name"] ?: "No name") . " " . ($user["last_name"] ?: "")); ?>
                        </strong>
                    </p>

                    <p class="profile-detail-line">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($user["location"] ?: "No location"); ?></span>
                    </p>

                    <p class="profile-detail-line">
                        <i class="fas fa-phone"></i>
                        <span><?php echo htmlspecialchars($user["phone"] ?: "No phone"); ?></span>
                    </p>

                    <p class="profile-email-line"><?php echo htmlspecialchars($user["email"] ?: ""); ?></p>
                </div>

                <hr>

                <h5>My Products</h5>

                <?php
                $myProducts = $conn->query("SELECT * FROM products WHERE user_id = $currentUserId ORDER BY product_id DESC");
                ?>

                <?php if ($myProducts && $myProducts->num_rows > 0): ?>
                    <?php while ($productRow = $myProducts->fetch_assoc()): ?>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>
                                <?php echo htmlspecialchars($productRow["name"]); ?>
                                <?php if (($productRow["status"] ?? "available") === "sold"): ?>
                                    <span class="badge text-bg-danger ms-1">Sold</span>
                                <?php endif; ?>
                            </span>

                            <button class="btn btn-sm btn-danger" onclick="deleteProduct(<?php echo (int) $productRow["product_id"]; ?>)">
                                x
                            </button>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p>No products</p>
                <?php endif; ?>
            <?php else: ?>
                <p>User data not found. Session ID: <?php echo htmlspecialchars($_SESSION["user_id"] ?? "none"); ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Settings sidebar -->
    <div id="settingsSidebar">
        <div class="settings-sidebar-header">
            <h4 class="settings-sidebar-title">Settings</h4>
        </div>

        <?php if ($settingsNotice): ?>
            <div class="settings-sidebar-notice <?php echo htmlspecialchars($settingsNotice["class"]); ?>">
                <?php echo htmlspecialchars($settingsNotice["message"]); ?>
            </div>
        <?php endif; ?>

        <?php if ($loggedIn): ?>
            <div class="settings-sidebar-sections">
                <div class="settings-section">
                    <p class="settings-section-label">Account</p>

                    <?php foreach ($accountRequestItems as $requestItem): ?>
                        <?php $isPending = isset($pendingSettingsRequests[$requestItem["type"]]); ?>
                        <form method="POST" action="submit_settings_request.php" class="settings-row-form">
                            <input type="hidden" name="request_type" value="<?php echo htmlspecialchars($requestItem["type"]); ?>">
                            <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($settingsRedirectTo); ?>">

                            <button type="submit" class="settings-row" <?php echo $isPending ? "disabled" : ""; ?>>
                                <span class="settings-row-main">
                                    <span class="settings-row-icon"><i class="fa-solid <?php echo htmlspecialchars($requestItem["icon"]); ?>"></i></span>
                                    <span class="settings-row-title"><?php echo htmlspecialchars($requestItem["title"]); ?></span>
                                </span>

                                <?php if ($isPending): ?>
                                    <span class="settings-row-status">Pending</span>
                                <?php endif; ?>
                            </button>
                        </form>
                    <?php endforeach; ?>
                </div>

                <?php $verificationPending = isset($pendingSettingsRequests["request_verification"]); ?>
                <div class="settings-section">
                    <p class="settings-section-label">Seller Tools</p>

                    <a href="add_product.php" class="settings-row settings-row-link">
                        <span class="settings-row-main">
                            <span class="settings-row-icon"><i class="fa-solid fa-plus"></i></span>
                            <span class="settings-row-title">Add Product</span>
                        </span>
                    </a>

                    <form method="POST" action="submit_settings_request.php" class="settings-row-form">
                        <input type="hidden" name="request_type" value="request_verification">
                        <input type="hidden" name="redirect_to" value="<?php echo htmlspecialchars($settingsRedirectTo); ?>">

                        <button type="submit" class="settings-row" <?php echo $verificationPending ? "disabled" : ""; ?>>
                            <span class="settings-row-main">
                                <span class="settings-row-icon"><i class="fa-solid fa-shield-halved"></i></span>
                                <span class="settings-row-title">Request Seller Verification</span>
                            </span>

                            <?php if ($verificationPending): ?>
                                <span class="settings-row-status">Pending</span>
                            <?php endif; ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="settings-empty-state">
                <a href="login.php" class="settings-empty-link">Go to Login</a>
            </div>
        <?php endif; ?>
    </div>
