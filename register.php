<?php
include("includes/db.php");

ini_set('session.gc_maxlifetime', 86400);
session_set_cookie_params(86400, '/', '', false, true);
session_start();

$first = $_POST['first_name'];
$last = $_POST['last_name'];
$location = $_POST['location'];
$phone = $_POST['phone'];
$email = $_POST['email'];
$password = $_POST['password'];

// check duplicate email
$check = $conn->query("SELECT * FROM users WHERE email='$email'");

if ($check->num_rows > 0) {
    header("Location: index.php?register=exists");
    exit();
}

// insert user
$result = $conn->query("
INSERT INTO users (first_name, last_name, email, password, location, phone, profile_pic)
VALUES ('$first', '$last', '$email', '$password', '$location', '$phone', 'default.png')
");

if (!$result) {
    die("Registration failed: " . $conn->error);
}

// Get the newly created user's ID and log them in
$new_user = $conn->query("SELECT * FROM users WHERE email='$email'")->fetch_assoc();
$_SESSION['user_id'] = $new_user['user_id'];
session_write_close();

// success
header("Location: index.php?register=success");
exit();
