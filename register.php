<?php
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/db.php";

// Read and clean the registration form values.
$firstName = trim($_POST['first_name'] ?? '');
$lastName = trim($_POST['last_name'] ?? '');
$location = trim($_POST['location'] ?? '');
$phoneInput = trim($_POST['phone'] ?? '');
$phoneNumber = preg_replace('/\D+/', '', $phoneInput);
$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Basic form validation.
if ($firstName === '' || $lastName === '' || $location === '' || $phoneNumber === '' || $email === '' || $password === '') {
    header("Location: index.php?register=invalid");
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header("Location: index.php?register=invalid_email");
    exit();
}

if (!preg_match('/^\d{10,15}$/', $phoneNumber)) {
    header("Location: index.php?register=invalid_phone");
    exit();
}

// Escape values before using them in SQL.
$safeFirstName = $conn->real_escape_string($firstName);
$safeLastName = $conn->real_escape_string($lastName);
$safeLocation = $conn->real_escape_string($location);
$safePhoneNumber = $conn->real_escape_string($phoneNumber);
$safeEmail = $conn->real_escape_string($email);
$safePassword = $conn->real_escape_string($password);

// Stop duplicate accounts.
$duplicateEmailResult = $conn->query("SELECT * FROM users WHERE email = '$safeEmail'");

if ($duplicateEmailResult && $duplicateEmailResult->num_rows > 0) {
    header("Location: index.php?register=exists");
    exit();
}

// Create the new user.
$insertUserQuery = "
    INSERT INTO users (first_name, last_name, email, password, location, phone, profile_pic)
    VALUES ('$safeFirstName', '$safeLastName', '$safeEmail', '$safePassword', '$safeLocation', '$safePhoneNumber', 'default.png')
";
$inserted = $conn->query($insertUserQuery);

if (!$inserted) {
    die("Registration failed: " . $conn->error);
}

// Log the new user in right away.
$newUserResult = $conn->query("SELECT * FROM users WHERE email = '$safeEmail' LIMIT 1");
$newUser = $newUserResult ? $newUserResult->fetch_assoc() : null;

if ($newUser) {
    $_SESSION['user_id'] = $newUser['user_id'];
    session_write_close();
}

header("Location: index.php?register=success");
exit();
