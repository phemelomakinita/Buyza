<?php
require_once __DIR__ . '/auth.php';

// Small helper for admin schema checks on the users table.
if (!function_exists('buyza_user_column_exists')) {
    function buyza_user_column_exists($conn, $columnName)
    {
        $safeColumnName = preg_replace('/[^a-zA-Z0-9_]/', '', $columnName);
        $result = $conn->query("SHOW COLUMNS FROM users LIKE '$safeColumnName'");

        return $result && $result->num_rows > 0;
    }
}

// Admin pages rely on these extra user columns.
if (!function_exists('buyza_sync_admin_schema')) {
    function buyza_sync_admin_schema($conn)
    {
        if (!buyza_user_column_exists($conn, 'status')) {
            $conn->query("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER role");
        }

        if (!buyza_user_column_exists($conn, 'created_at')) {
            $conn->query("ALTER TABLE users ADD COLUMN created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER profile_pic");
        }
    }
}

buyza_sync_admin_schema($conn);

// If the system has no admin yet, promote the current signed-in user.
if ($loggedIn && !empty($user['user_id'])) {
    $adminCountResult = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='admin'");
    $adminCountRow = $adminCountResult ? $adminCountResult->fetch_assoc() : null;
    $adminCount = (int) ($adminCountRow['total'] ?? 0);

    if ($adminCount === 0) {
        $bootstrapUserId = (int) $user['user_id'];
        $conn->query("UPDATE users SET role='admin' WHERE user_id = $bootstrapUserId LIMIT 1");
    }

    $freshUser = buyza_get_logged_in_user($conn);

    if ($freshUser) {
        $user = $freshUser;
    }
}

// Block guests from admin pages.
if (!$loggedIn || empty($user)) {
    header("Location: ../login.php");
    exit();
}

// Block regular users from admin pages.
if (!buyza_is_admin($user)) {
    header("Location: ../index.php");
    exit();
}

$adminUser = $user;
