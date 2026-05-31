<?php
require_once __DIR__ . '/../includes/admin_auth.php';

function admin_settings_count($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int) ($row["total"] ?? 0);
    }

    return 0;
}

$pageTitle = "Settings";
$activePage = "settings";
$pageSubtitle = "A small reference page for the current admin setup.";
$actionButton = '<a href="users.php?action=add" class="admin-primary-btn"><i class="fa-solid fa-user-plus"></i><span>Add Admin Or User</span></a>';

$totalUsers = admin_settings_count($conn, "SELECT COUNT(*) AS total FROM users");
$activeUsers = admin_settings_count($conn, "SELECT COUNT(*) AS total FROM users WHERE status='active'");
$admins = admin_settings_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='admin'");
$buyers = admin_settings_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='buyer'");
$sellers = admin_settings_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='seller'");
$products = admin_settings_count($conn, "SELECT COUNT(*) AS total FROM products");

$adminName = trim(($adminUser["first_name"] ?? "") . " " . ($adminUser["last_name"] ?? ""));

if ($adminName === "") {
    $adminName = $adminUser["email"] ?? "Admin User";
}

include __DIR__ . '/_header.php';
?>

<div class="admin-stat-grid">
    <div class="admin-stat-card">
        <p class="admin-stat-label">Total Users</p>
        <p class="admin-stat-value"><?php echo $totalUsers; ?></p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Active Accounts</p>
        <p class="admin-stat-value"><?php echo $activeUsers; ?></p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Admin Accounts</p>
        <p class="admin-stat-value"><?php echo $admins; ?></p>
    </div>
</div>

<div class="admin-settings-grid">
    <section class="admin-panel">
        <div class="admin-panel-heading">
            <h3>Current Admin</h3>
        </div>

        <div class="admin-key-value">
            <div class="admin-key-value-row">
                <span>Name</span>
                <strong><?php echo htmlspecialchars($adminName); ?></strong>
            </div>

            <div class="admin-key-value-row">
                <span>Email</span>
                <strong><?php echo htmlspecialchars($adminUser["email"] ?? ""); ?></strong>
            </div>

            <div class="admin-key-value-row">
                <span>Role</span>
                <strong><?php echo htmlspecialchars(ucfirst($adminUser["role"] ?? "admin")); ?></strong>
            </div>

            <div class="admin-key-value-row">
                <span>Status</span>
                <strong><?php echo htmlspecialchars(ucfirst($adminUser["status"] ?? "active")); ?></strong>
            </div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-heading">
            <h3>Role Breakdown</h3>
        </div>

        <div class="admin-summary-list">
            <div class="admin-summary-row">
                <span>Buyers</span>
                <strong><?php echo $buyers; ?></strong>
            </div>

            <div class="admin-summary-row">
                <span>Sellers</span>
                <strong><?php echo $sellers; ?></strong>
            </div>

            <div class="admin-summary-row">
                <span>Admins</span>
                <strong><?php echo $admins; ?></strong>
            </div>

            <div class="admin-summary-row">
                <span>Products</span>
                <strong><?php echo $products; ?></strong>
            </div>
        </div>
    </section>
</div>

<div class="admin-settings-grid">
    <section class="admin-panel">
        <div class="admin-panel-heading">
            <h3>Admin Rules</h3>
        </div>

        <ul class="admin-list">
            <li>Only users with the admin role can open pages inside the <strong>admin</strong> folder.</li>
            <li>You cannot delete your own admin account from the Users page.</li>
            <li>The system blocks removing the last remaining admin account.</li>
            <li>A user with product listings must have those products handled before the user can be deleted.</li>
        </ul>
    </section>

    <section class="admin-panel">
        <div class="admin-panel-heading">
            <h3>Quick Links</h3>
        </div>

        <div class="admin-quick-links">
            <a href="users.php" class="admin-primary-btn">Manage Users</a>
            <a href="products.php" class="admin-secondary-btn">Manage Products</a>
            <a href="../index.php" class="admin-secondary-btn">Open Store</a>
        </div>
    </section>
</div>

<?php include __DIR__ . '/_footer.php'; ?>
