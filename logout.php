<?php
require_once __DIR__ . "/includes/auth.php";

// End the current session and return to the home page.
if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
}

header("Location: index.php");
exit();
