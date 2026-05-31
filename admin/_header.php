<?php
$pageTitle = $pageTitle ?? "Admin";
$activePage = $activePage ?? "dashboard";
$pageSubtitle = $pageSubtitle ?? "Manage Buyza from one simple admin space.";
$actionButton = $actionButton ?? "";
$adminName = trim(($adminUser["first_name"] ?? "") . " " . ($adminUser["last_name"] ?? ""));

if ($adminName === "") {
    $adminName = $adminUser["email"] ?? "Admin User";
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> - Buyza Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="admin.css">
</head>

<body>
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <div>
                <h1 class="admin-brand">Admin Panel</h1>

                <nav class="admin-nav">
                    <a href="index.php" class="admin-nav-link <?php echo $activePage === 'dashboard' ? 'is-active' : ''; ?>">
                        <i class="fa-solid fa-table-columns"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="users.php" class="admin-nav-link <?php echo $activePage === 'users' ? 'is-active' : ''; ?>">
                        <i class="fa-regular fa-user"></i>
                        <span>Users</span>
                    </a>

                    <a href="products.php" class="admin-nav-link <?php echo $activePage === 'products' ? 'is-active' : ''; ?>">
                        <i class="fa-solid fa-box-open"></i>
                        <span>Products</span>
                    </a>

                    <a href="transactions.php" class="admin-nav-link <?php echo $activePage === 'transactions' ? 'is-active' : ''; ?>">
                        <i class="fa-solid fa-receipt"></i>
                        <span>Transactions</span>
                    </a>

                    <a href="settings.php" class="admin-nav-link <?php echo $activePage === 'settings' ? 'is-active' : ''; ?>">
                        <i class="fa-solid fa-gear"></i>
                        <span>Settings</span>
                    </a>

                    <a href="../logout.php" class="admin-nav-link">
                        <i class="fa-solid fa-arrow-right-from-bracket"></i>
                        <span>Logout</span>
                    </a>
                </nav>
            </div>

            <div class="admin-sidebar-footer">
                <p class="admin-sidebar-label">Signed In As</p>
                <p class="admin-sidebar-user"><?php echo htmlspecialchars($adminName); ?></p>
                <p class="admin-sidebar-role">Role: <?php echo htmlspecialchars(ucfirst($adminUser["role"] ?? "admin")); ?></p>
            </div>
        </aside>

        <main class="admin-content">
            <div class="admin-topbar">
                <div>
                    <h2 class="admin-page-title"><?php echo htmlspecialchars($pageTitle); ?></h2>
                    <p class="admin-page-subtitle"><?php echo htmlspecialchars($pageSubtitle); ?></p>
                </div>

                <?php if ($actionButton !== ""): ?>
                    <div><?php echo $actionButton; ?></div>
                <?php endif; ?>
            </div>
