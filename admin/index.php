<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/settings_requests.php';

function admin_dashboard_count($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int) ($row["total"] ?? 0);
    }

    return 0;
}

$pageTitle = "Dashboard";
$activePage = "dashboard";
$pageSubtitle = "A quick view of your users, products, and admin access.";
$actionButton = '<a href="users.php" class="admin-primary-btn"><i class="fa-solid fa-users"></i><span>Manage Users</span></a>';

$totalUsers = admin_dashboard_count($conn, "SELECT COUNT(*) AS total FROM users");
$buyers = admin_dashboard_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='buyer'");
$sellers = admin_dashboard_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='seller'");
$totalProducts = admin_dashboard_count($conn, "SELECT COUNT(*) AS total FROM products");
$pendingRequests = buyza_settings_request_count($conn, 'pending');

include __DIR__ . '/_header.php';
?>

<div class="admin-stat-grid">
    <div class="admin-stat-card">
        <p class="admin-stat-label">Total Users</p>
        <p class="admin-stat-value"><?php echo $totalUsers; ?></p>
        <p class="admin-stat-note">All registered accounts</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Buyers</p>
        <p class="admin-stat-value"><?php echo $buyers; ?></p>
        <p class="admin-stat-note">Default customer accounts</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Sellers</p>
        <p class="admin-stat-value"><?php echo $sellers; ?></p>
        <p class="admin-stat-note">Users listing products</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Products</p>
        <p class="admin-stat-value"><?php echo $totalProducts; ?></p>
        <p class="admin-stat-note">Active listings in Buyza</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Pending Requests</p>
        <p class="admin-stat-value"><?php echo $pendingRequests; ?></p>
        <p class="admin-stat-note">Settings requests from users</p>
    </div>
</div>

<section class="admin-panel">
    <div class="admin-panel-heading">
        <h3>Quick Actions</h3>
    </div>

    <div class="admin-shortcut-grid admin-shortcut-grid-wide">
        <div class="admin-shortcut-card">
            <h4>Manage User Roles</h4>
            <p>Create users, promote sellers, or keep another admin account ready.</p>
            <a href="users.php" class="admin-primary-btn">Open Users</a>
        </div>

        <div class="admin-shortcut-card">
            <h4>Review Products</h4>
            <p>Check product listings and remove anything that should not stay live.</p>
            <a href="products.php" class="admin-primary-btn">Open Products</a>
        </div>

        <div class="admin-shortcut-card">
            <h4>View Transactions</h4>
            <p>See completed orders and track who bought what from whom.</p>
            <a href="transactions.php" class="admin-primary-btn">Open Transactions</a>
        </div>

        <div class="admin-shortcut-card">
            <h4>Back To Store</h4>
            <p>Jump back to the main Buyza marketplace without leaving your session.</p>
            <a href="../index.php" class="admin-secondary-btn">Open Store</a>
        </div>
    </div>
</section>

<?php include __DIR__ . '/_footer.php'; ?>
