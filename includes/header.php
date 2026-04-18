<?php
if (!isset($conn)) {
    include("db.php");
}

if (!isset($loggedIn)) {
    $loggedIn = isset($_SESSION['user_id']);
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
    <nav class="navbar navbar-dark bg-dark fixed-top px-3">
        <i class="fas fa-bars text-white" id="menuToggle"></i>

        <a href="index.php" class="btn btn-outline-light btn-sm mx-3 header-home-btn">
            <i class="fas fa-house me-1"></i>Home
        </a>

        <input class="form-control w-50 mx-3" type="text" placeholder="Search products...">

        <a href="add_product.php" class="btn btn-warning mx-2 sell-btn">Sell</a>

        <div class="text-white d-flex align-items-center">
            <i class="fas fa-user mx-2" onclick="toggleProfile()"></i>
            <i class="fas fa-cog mx-2" onclick="toggleSettings()"></i>

            <a href="logout.php" class="text-white">
                <i class="fas fa-sign-out-alt mx-2"></i>
            </a>
        </div>
    </nav>

    <div id="sidebar" class="bg-dark text-white p-3">
        <h4 class="category-title">Categories</h4>

        <p><a href="index.php?category=Electronics" class="category-link">Electronics</a></p>
        <p><a href="index.php?category=Vehicles" class="category-link">Vehicles</a></p>
        <p><a href="index.php?category=Clothing" class="category-link">Clothing</a></p>
        <p><a href="index.php?category=Home" class="category-link">Home</a></p>
        <p><a href="index.php?category=Books" class="category-link">Books</a></p>
        <p><a href="index.php?category=Sports" class="category-link">Sports</a></p>
        <p><a href="index.php?category=Outdoors" class="category-link">Outdoors</a></p>
        <p><a href="index.php?category=Kids" class="category-link">Kids</a></p>
        <p><a href="index.php?category=Pets" class="category-link">Pets</a></p>
        <p><a href="index.php?category=Collectibles" class="category-link">Collectibles</a></p>
        <p><a href="index.php?category=Services" class="category-link">Services</a></p>
    </div>

    <?php if ($loggedIn): ?>
        <?php
        $profileImage = null;
        if (!empty($user['profile_pic']) && file_exists("assets/images/" . $user['profile_pic'])) {
            $profileImage = "assets/images/" . $user['profile_pic'];
        }
        ?>

        <div id="profileSidebar">
            <?php if (isset($user) && !empty($user)): ?>
                <h4 class="text-center">Your Profile</h4>

                <?php if ($profileImage): ?>
                    <img src="<?php echo $profileImage; ?>" alt="Profile picture" class="profile-sidebar-pic">
                <?php else: ?>
                    <div class="profile-sidebar-pic profile-sidebar-placeholder">
                        <?php echo strtoupper(substr($user['first_name'] ?? 'U', 0, 1)); ?>
                    </div>
                <?php endif; ?>

                <div class="text-center">
                    <p><strong><?php echo ($user['first_name'] ?: 'No name') . ' ' . ($user['last_name'] ?: ''); ?></strong></p>

                    <p class="profile-detail-line">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo $user['location'] ?: 'No location'; ?></span>
                    </p>

                    <p class="profile-detail-line">
                        <i class="fas fa-phone"></i>
                        <span><?php echo $user['phone'] ?: 'No phone'; ?></span>
                    </p>

                    <p class="profile-email-line"><?php echo $user['email'] ?: ''; ?></p>
                </div>

                <hr>

                <h5>My Products</h5>

                <?php
                if (isset($conn) && isset($_SESSION['user_id'])):
                    $userId = (int)$_SESSION['user_id'];
                    $myProducts = $conn->query("SELECT * FROM products WHERE user_id=$userId");

                    if ($myProducts && $myProducts->num_rows > 0):
                        while ($p = $myProducts->fetch_assoc()):
                ?>
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span><?php echo $p['name']; ?></span>

                                <button class="btn btn-sm btn-danger"
                                    onclick="deleteProduct(<?php echo $p['product_id']; ?>)">
                                    x
                                </button>
                            </div>
                <?php
                        endwhile;
                    else:
                        echo "<p>No products</p>";
                    endif;
                else:
                    echo "<p style='font-size:12px;'>debug: no db</p>";
                endif;
                ?>
            <?php else: ?>
                <p>User data not found. Session ID: <?php echo $_SESSION['user_id'] ?? 'none'; ?></p>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div id="settingsSidebar">
        <h4 class="text-center">Settings</h4>
    </div>
