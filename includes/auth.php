<?php
ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400, '/', '', false, true);
session_start();

$loggedIn = isset($_SESSION['user_id']);
$user = null;

if ($loggedIn) {
    include("db.php");

    $userId = (int) $_SESSION['user_id'];

    $result = $conn->query("SELECT * FROM users WHERE user_id = $userId");

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
    }
}
