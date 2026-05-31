<?php
// Basic database settings for the Buyza project.
$dbHost = "localhost";
$dbUser = "root";
$dbPassword = "";
$dbName = "buyza_db";

// Create one mysqli connection that every page can reuse.
$conn = new mysqli($dbHost, $dbUser, $dbPassword, $dbName);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
