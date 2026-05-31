<?php
// Keep sessions alive for one day.
ini_set('session.gc_maxlifetime', 86400);

// Start the session only once across the whole project.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(86400, '/', '', false, true);
    session_start();
}

// Load the database connection and shared commerce helpers.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/commerce.php';

if (!function_exists('buyza_is_admin')) {
    function buyza_is_admin($userData)
    {
        if (!is_array($userData)) {
            return false;
        }

        return isset($userData['role']) && $userData['role'] === 'admin';
    }
}

if (!function_exists('buyza_get_logged_in_user')) {
    function buyza_get_logged_in_user($conn)
    {
        if (empty($_SESSION['user_id'])) {
            return null;
        }

        $userId = (int) $_SESSION['user_id'];
        $query = "SELECT * FROM users WHERE user_id = $userId LIMIT 1";
        $result = $conn->query($query);

        if ($result && $result->num_rows > 0) {
            return $result->fetch_assoc();
        }

        return null;
    }
}

// These two variables are used throughout the project.
$loggedIn = !empty($_SESSION['user_id']);
$user = null;

if ($loggedIn) {
    $user = buyza_get_logged_in_user($conn);

    // If the session points to a missing user, clear it.
    if (!$user) {
        unset($_SESSION['user_id']);
        $loggedIn = false;
    }
}
