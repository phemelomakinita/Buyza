<?php
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/settings_requests.php';

function admin_users_count($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return (int) ($row["total"] ?? 0);
    }

    return 0;
}

function admin_users_find($conn, $userId)
{
    $userId = (int) $userId;
    $result = $conn->query("SELECT * FROM users WHERE user_id = $userId LIMIT 1");

    if ($result && $result->num_rows > 0) {
        return $result->fetch_assoc();
    }

    return null;
}

function admin_user_verification_value($value)
{
    return (int) $value === 1 ? "1" : "0";
}

function admin_user_access_value($role)
{
    return $role === "admin" ? "admin" : "buyer";
}

function admin_user_access_label($role)
{
    return $role === "admin" ? "Admin" : "User";
}

function admin_user_access_badge_class($role)
{
    return $role === "admin" ? "role-admin" : "role-user";
}

function admin_user_selling_label($productCount)
{
    return (int) $productCount > 0 ? "Seller" : "Not selling";
}

function admin_user_selling_badge_class($productCount)
{
    return (int) $productCount > 0 ? "selling-yes" : "selling-no";
}

function admin_users_normalize_phone($value)
{
    return preg_replace('/\D+/', '', (string) $value);
}

$pageTitle = "Users";
$activePage = "users";
$pageSubtitle = "Admin access is manual. Seller status is automatic when a user has listings.";
$actionButton = '<a href="users.php?action=add" class="admin-primary-btn"><i class="fa-solid fa-user-plus"></i><span>Add User</span></a>';

$allowedRoles = ["buyer", "admin"];
$roleLabels = [
    "buyer" => "User",
    "admin" => "Admin",
];
$allowedStatuses = ["active", "inactive"];
$noticeMap = [
    "created" => "User created successfully.",
    "updated" => "User details updated successfully.",
    "deleted" => "User deleted successfully.",
];

$noticeMessage = $noticeMap[$_GET["notice"] ?? ""] ?? "";
$errorMessage = "";
$search = trim($_GET["search"] ?? "");
$searchLower = strtolower($search);
$editId = isset($_GET["edit"]) ? (int) $_GET["edit"] : 0;
$showForm = (isset($_GET["action"]) && $_GET["action"] === "add") || $editId > 0;
$formMode = $editId > 0 ? "update" : "create";
$formData = [
    "user_id" => 0,
    "first_name" => "",
    "last_name" => "",
    "email" => "",
    "phone" => "",
    "location" => "",
    "role" => "buyer",
    "status" => "active",
    "seller_verified" => "0",
    "password" => "",
];

if ($editId > 0) {
    $selectedUser = admin_users_find($conn, $editId);

    if ($selectedUser) {
        $formData = [
            "user_id" => $selectedUser["user_id"],
            "first_name" => $selectedUser["first_name"] ?? "",
            "last_name" => $selectedUser["last_name"] ?? "",
            "email" => $selectedUser["email"] ?? "",
            "phone" => $selectedUser["phone"] ?? "",
            "location" => $selectedUser["location"] ?? "",
            "role" => admin_user_access_value($selectedUser["role"] ?? "buyer"),
            "status" => $selectedUser["status"] ?? "active",
            "seller_verified" => admin_user_verification_value($selectedUser["seller_verified"] ?? 0),
            "password" => "",
        ];
    } else {
        $errorMessage = "The selected user could not be found.";
        $showForm = false;
        $formMode = "create";
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $formAction = $_POST["form_action"] ?? "";

    if ($formAction === "delete") {
        $deleteId = (int) ($_POST["user_id"] ?? 0);
        $targetUser = admin_users_find($conn, $deleteId);

        if (!$targetUser) {
            $errorMessage = "That user no longer exists.";
        } elseif ($deleteId === (int) $adminUser["user_id"]) {
            $errorMessage = "You cannot delete your own admin account.";
        } elseif (($targetUser["role"] ?? "") === "admin" && admin_users_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='admin'") <= 1) {
            $errorMessage = "At least one admin account must remain.";
        } elseif (admin_users_count($conn, "SELECT COUNT(*) AS total FROM products WHERE user_id = $deleteId") > 0) {
            $errorMessage = "Delete or move this user's products before removing the account.";
        } elseif ($conn->query("DELETE FROM users WHERE user_id = $deleteId LIMIT 1")) {
            buyza_complete_settings_requests($conn, $deleteId, array_keys(buyza_settings_request_types()));
            header("Location: users.php?notice=deleted");
            exit();
        } else {
            $errorMessage = "The user could not be deleted right now.";
        }
    }

    if ($formAction === "create" || $formAction === "update") {
        $userId = (int) ($_POST["user_id"] ?? 0);
        $firstName = trim($_POST["first_name"] ?? "");
        $lastName = trim($_POST["last_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = preg_replace('/\D+/', '', (string) ($_POST["phone"] ?? ""));
        $location = trim($_POST["location"] ?? "");
        $role = in_array($_POST["role"] ?? "", $allowedRoles, true) ? $_POST["role"] : "buyer";
        $status = in_array($_POST["status"] ?? "", $allowedStatuses, true) ? $_POST["status"] : "active";
        $sellerVerified = ($_POST["seller_verified"] ?? "0") === "1" ? "1" : "0";
        $password = trim($_POST["password"] ?? "");

        $formData = [
            "user_id" => $userId,
            "first_name" => $firstName,
            "last_name" => $lastName,
            "email" => $email,
            "phone" => $phone,
            "location" => $location,
            "role" => $role,
            "status" => $status,
            "seller_verified" => $sellerVerified,
            "password" => "",
        ];
        $showForm = true;
        $formMode = $formAction;

        if ($firstName === "" || $lastName === "" || $email === "") {
            $errorMessage = "First name, last name, and email are required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errorMessage = "Please enter a valid email address.";
        } elseif ($formAction === "create" && $password === "") {
            $errorMessage = "A password is required for new users.";
        } else {
            $safeEmail = $conn->real_escape_string($email);
            $duplicateSql = "SELECT user_id FROM users WHERE email = '$safeEmail'";

            if ($formAction === "update") {
                $duplicateSql .= " AND user_id != $userId";
            }

            $duplicateResult = $conn->query($duplicateSql);
            $existingUser = $formAction === "update" ? admin_users_find($conn, $userId) : null;

            if ($duplicateResult && $duplicateResult->num_rows > 0) {
                $errorMessage = "That email address is already in use.";
            } elseif ($formAction === "update" && !$existingUser) {
                $errorMessage = "The selected user could not be found.";
            } elseif ($formAction === "update" && $userId === (int) $adminUser["user_id"] && $role !== "admin") {
                $errorMessage = "You cannot remove admin access from your own account.";
            } elseif ($formAction === "update" && $userId === (int) $adminUser["user_id"] && $status !== "active") {
                $errorMessage = "You cannot mark your own admin account as inactive.";
            } elseif ($formAction === "update" && ($existingUser["role"] ?? "") === "admin" && $role !== "admin" && admin_users_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='admin'") <= 1) {
                $errorMessage = "At least one admin account must remain.";
            } else {
                $safeFirstName = $conn->real_escape_string($firstName);
                $safeLastName = $conn->real_escape_string($lastName);
                $safeLocation = $conn->real_escape_string($location);
                $phoneValue = $phone === "" ? "NULL" : "'" . $conn->real_escape_string($phone) . "'";

                if ($formAction === "create") {
                    $safePassword = $conn->real_escape_string($password);
                    $query = "
                        INSERT INTO users (first_name, last_name, email, phone, password, role, status, location, profile_pic)
                        VALUES ('$safeFirstName', '$safeLastName', '$safeEmail', $phoneValue, '$safePassword', '$role', '$status', '$safeLocation', 'default.png')
                    ";
                    $successNotice = "created";
                } else {
                    $passwordSql = "";

                    if ($password !== "") {
                        $safePassword = $conn->real_escape_string($password);
                        $passwordSql = ", password='$safePassword'";
                    }

                    $query = "
                        UPDATE users
                        SET first_name='$safeFirstName',
                            last_name='$safeLastName',
                            email='$safeEmail',
                            phone=$phoneValue,
                            role='$role',
                            status='$status',
                            seller_verified=$sellerVerified,
                            location='$safeLocation'
                            $passwordSql
                        WHERE user_id = $userId
                        LIMIT 1
                    ";
                    $successNotice = "updated";
                }

                if ($conn->query($query)) {
                    if ($formAction === "update" && $existingUser) {
                        $completedRequestTypes = [];

                        if (($existingUser["email"] ?? "") !== $email) {
                            $completedRequestTypes[] = "change_email";
                        }

                        if (admin_users_normalize_phone($existingUser["phone"] ?? "") !== $phone) {
                            $completedRequestTypes[] = "update_phone";
                        }

                        if (trim((string) ($existingUser["location"] ?? "")) !== $location) {
                            $completedRequestTypes[] = "update_location";
                        }

                        if ($password !== "") {
                            $completedRequestTypes[] = "change_password";
                        }

                        $hadPendingVerificationRequest = isset(buyza_user_pending_settings_requests($conn, $userId)["request_verification"]);

                        if ($hadPendingVerificationRequest) {
                            $completedRequestTypes[] = "request_verification";
                        }

                        if (count($completedRequestTypes) > 0) {
                            buyza_complete_settings_requests($conn, $userId, $completedRequestTypes);
                        }

                        if ($hadPendingVerificationRequest) {
                            $verificationGranted = $sellerVerified === "1";

                            if ($verificationGranted) {
                                buyza_create_notification($conn, $userId, "verification_completed", "Your seller verification has been approved.");
                            } elseif (!$verificationGranted) {
                                buyza_create_notification($conn, $userId, "verification_completed", "Your seller verification request has been reviewed and not approved.");
                            }
                        }
                    }

                    header("Location: users.php?notice=$successNotice");
                    exit();
                }

                $errorMessage = "The user could not be saved right now.";
            }
        }
    }
}

$totalUsers = admin_users_count($conn, "SELECT COUNT(*) AS total FROM users");
$admins = admin_users_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role='admin'");
$standardUsers = admin_users_count($conn, "SELECT COUNT(*) AS total FROM users WHERE role <> 'admin'");
$sellingUsers = admin_users_count($conn, "SELECT COUNT(DISTINCT user_id) AS total FROM products");
$safeSearch = $conn->real_escape_string($search);
$whereSql = "";

if ($safeSearch !== "") {
    $searchParts = [
        "CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) LIKE '%$safeSearch%'",
        "users.email LIKE '%$safeSearch%'",
        "users.status LIKE '%$safeSearch%'"
    ];

    if ($searchLower === "admin") {
        $searchParts[] = "users.role = 'admin'";
    }

    if (in_array($searchLower, ["user", "buyer", "customer", "member"], true)) {
        $searchParts[] = "users.role <> 'admin'";
    }

    if (in_array($searchLower, ["seller", "selling", "listing", "listings"], true)) {
        $searchParts[] = "COALESCE(seller_stats.product_count, 0) > 0";
    }

    $whereSql = "WHERE " . implode(" OR ", $searchParts);
}

$usersResult = $conn->query("
    SELECT users.user_id, users.first_name, users.last_name, users.email, users.role, users.status, users.created_at,
           COALESCE(seller_stats.product_count, 0) AS product_count
    FROM users
    LEFT JOIN (
        SELECT user_id, COUNT(*) AS product_count
        FROM products
        GROUP BY user_id
    ) AS seller_stats ON seller_stats.user_id = users.user_id
    $whereSql
    ORDER BY users.created_at DESC, users.user_id DESC
");

$recentRequests = $conn->query("
    SELECT account_requests.request_id,
           account_requests.request_label,
           account_requests.request_note,
           account_requests.status,
           account_requests.created_at,
           users.user_id,
           users.email,
           CONCAT(COALESCE(users.first_name, ''), ' ', COALESCE(users.last_name, '')) AS requester_name
    FROM account_requests
    LEFT JOIN users ON users.user_id = account_requests.user_id
    ORDER BY account_requests.created_at DESC, account_requests.request_id DESC
    LIMIT 8
");

include __DIR__ . '/_header.php';
?>

<?php if ($noticeMessage !== ""): ?>
    <div class="admin-notice"><?php echo htmlspecialchars($noticeMessage); ?></div>
<?php endif; ?>

<?php if ($errorMessage !== ""): ?>
    <div class="admin-error"><?php echo htmlspecialchars($errorMessage); ?></div>
<?php endif; ?>

<div class="admin-stat-grid">
    <div class="admin-stat-card">
        <p class="admin-stat-label">Total Users</p>
        <p class="admin-stat-value"><?php echo $totalUsers; ?></p>
        <p class="admin-stat-note">All marketplace accounts</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Standard Users</p>
        <p class="admin-stat-value"><?php echo $standardUsers; ?></p>
        <p class="admin-stat-note">Regular non-admin accounts</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Users With Listings</p>
        <p class="admin-stat-value"><?php echo $sellingUsers; ?></p>
        <p class="admin-stat-note">Seller status is automatic</p>
    </div>

    <div class="admin-stat-card">
        <p class="admin-stat-label">Admins</p>
        <p class="admin-stat-value"><?php echo $admins; ?></p>
        <p class="admin-stat-note">Accounts with admin access</p>
    </div>
</div>

<?php if ($showForm): ?>
    <section class="admin-panel">
        <div class="admin-panel-heading">
            <h3><?php echo $formMode === "update" ? "Edit User" : "Add User"; ?></h3>
        </div>

        <p class="admin-muted-copy">Set admin access here if needed. Seller status does not need to be assigned manually.</p>

        <form method="POST">
            <input type="hidden" name="form_action" value="<?php echo $formMode === "update" ? "update" : "create"; ?>">
            <input type="hidden" name="user_id" value="<?php echo (int) ($formData["user_id"] ?? 0); ?>">

            <div class="admin-form-grid">
                <div class="admin-form-field">
                    <label for="first_name">First Name</label>
                    <input id="first_name" name="first_name" value="<?php echo htmlspecialchars($formData["first_name"] ?? ""); ?>" required>
                </div>

                <div class="admin-form-field">
                    <label for="last_name">Last Name</label>
                    <input id="last_name" name="last_name" value="<?php echo htmlspecialchars($formData["last_name"] ?? ""); ?>" required>
                </div>

                <div class="admin-form-field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" value="<?php echo htmlspecialchars($formData["email"] ?? ""); ?>" required>
                </div>

                <div class="admin-form-field">
                    <label for="phone">Phone</label>
                    <input id="phone" name="phone" value="<?php echo htmlspecialchars((string) ($formData["phone"] ?? "")); ?>">
                </div>

                <div class="admin-form-field">
                    <label for="role">Access Level</label>
                    <select id="role" name="role">
                        <?php foreach ($allowedRoles as $roleOption): ?>
                            <option value="<?php echo htmlspecialchars($roleOption); ?>" <?php echo ($formData["role"] ?? "buyer") === $roleOption ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars($roleLabels[$roleOption]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-form-field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <?php foreach ($allowedStatuses as $statusOption): ?>
                            <option value="<?php echo htmlspecialchars($statusOption); ?>" <?php echo ($formData["status"] ?? "active") === $statusOption ? "selected" : ""; ?>>
                                <?php echo htmlspecialchars(ucfirst($statusOption)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="admin-form-field full">
                    <label for="location">Location</label>
                    <input id="location" name="location" value="<?php echo htmlspecialchars($formData["location"] ?? ""); ?>">
                </div>

                <div class="admin-form-field full">
                    <label>Seller Verification</label>
                    <div class="d-flex gap-4 flex-wrap pt-2">
                        <label class="d-inline-flex align-items-center gap-2">
                            <input type="radio" name="seller_verified" value="1" <?php echo ($formData["seller_verified"] ?? "0") === "1" ? "checked" : ""; ?>>
                            <span>Activate verification</span>
                        </label>
                        <label class="d-inline-flex align-items-center gap-2">
                            <input type="radio" name="seller_verified" value="0" <?php echo ($formData["seller_verified"] ?? "0") !== "1" ? "checked" : ""; ?>>
                            <span>Not verified</span>
                        </label>
                    </div>
                </div>

                <div class="admin-form-field full">
                    <label for="password"><?php echo $formMode === "update" ? "New Password (leave blank to keep the current one)" : "Password"; ?></label>
                    <input id="password" type="password" name="password" <?php echo $formMode === "create" ? "required" : ""; ?>>
                </div>
            </div>

            <div class="admin-form-actions">
                <a href="users.php" class="admin-ghost-btn">Cancel</a>
                <button type="submit" class="admin-primary-btn">
                    <?php echo $formMode === "update" ? "Save Changes" : "Create User"; ?>
                </button>
            </div>
        </form>
    </section>
<?php endif; ?>

<section>
    <div class="admin-toolbar">
        <div class="admin-toolbar-title">
            <h3>Users List</h3>
            <p class="admin-toolbar-copy">Search users by name, email, access level, selling status, or account status.</p>
        </div>

        <form method="GET" class="admin-search-form">
            <input type="text" name="search" class="admin-search-input" placeholder="Search users..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="admin-search-button" aria-label="Search users">
                <i class="fa-solid fa-magnifying-glass"></i>
            </button>
        </form>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User Name</th>
                    <th>Email</th>
                    <th>Access</th>
                    <th>Selling</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($usersResult && $usersResult->num_rows > 0): ?>
                    <?php while ($row = $usersResult->fetch_assoc()): ?>
                        <?php
                        $fullName = trim(($row["first_name"] ?? "") . " " . ($row["last_name"] ?? ""));
                        $accessLabel = admin_user_access_label($row["role"] ?? "buyer");
                        $accessClass = admin_user_access_badge_class($row["role"] ?? "buyer");
                        $sellingLabel = admin_user_selling_label($row["product_count"] ?? 0);
                        $sellingClass = admin_user_selling_badge_class($row["product_count"] ?? 0);

                        if ($fullName === "") {
                            $fullName = "User #" . (int) $row["user_id"];
                        }
                        ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($fullName); ?>
                                <?php if ((int) $row["user_id"] === (int) $adminUser["user_id"]): ?>
                                    <span class="admin-table-subtext">Current admin</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($row["email"] ?? ""); ?></td>
                            <td>
                                <span class="admin-badge <?php echo htmlspecialchars($accessClass); ?>">
                                    <?php echo htmlspecialchars($accessLabel); ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-badge <?php echo htmlspecialchars($sellingClass); ?>">
                                    <?php echo htmlspecialchars($sellingLabel); ?>
                                </span>
                            </td>
                            <td>
                                <span class="admin-badge status-<?php echo htmlspecialchars($row["status"]); ?>">
                                    <?php echo htmlspecialchars($row["status"]); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(date("d M Y", strtotime($row["created_at"]))); ?></td>
                            <td>
                                <div class="admin-table-actions">
                                    <a href="users.php?edit=<?php echo (int) $row["user_id"]; ?>" class="admin-icon-btn" title="Edit user">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>

                                    <form method="POST" class="admin-inline-form" onsubmit="return confirm('Delete this user?');">
                                        <input type="hidden" name="form_action" value="delete">
                                        <input type="hidden" name="user_id" value="<?php echo (int) $row["user_id"]; ?>">
                                        <button type="submit" class="admin-icon-btn is-danger" title="Delete user">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="admin-table-empty">No users match your search.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="admin-panel">
    <div class="admin-panel-heading">
        <h3>Account Requests</h3>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>User</th>
                    <th>Request</th>
                    <th>Status</th>
                    <th>Submitted</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentRequests && $recentRequests->num_rows > 0): ?>
                    <?php while ($row = $recentRequests->fetch_assoc()): ?>
                        <?php
                        $requesterName = trim($row["requester_name"] ?? "");
                        $requestStatus = (string) ($row["status"] ?? "pending");
                        $requestStatusLabel = $requestStatus === "completed" ? "fulfilled" : $requestStatus;

                        if ($requesterName === "") {
                            $requesterName = "User #" . (int) ($row["user_id"] ?? 0);
                        }
                        ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($requesterName); ?>
                                <span class="admin-table-subtext"><?php echo htmlspecialchars($row["email"] ?? ""); ?></span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row["request_label"] ?? "Request"); ?>
                                <span class="admin-table-subtext"><?php echo htmlspecialchars($row["request_note"] ?? ""); ?></span>
                            </td>
                            <td>
                                <span class="admin-badge status-<?php echo htmlspecialchars($requestStatus); ?>">
                                    <?php echo htmlspecialchars($requestStatusLabel); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars(date("d M Y", strtotime($row["created_at"]))); ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="admin-table-empty">No requests have been sent from the settings sidebar yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php include __DIR__ . '/_footer.php'; ?>
