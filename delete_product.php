<?php
include("includes/db.php");

$id = $_POST['id'];

$conn->query("DELETE FROM products WHERE product_id=$id");

echo " Product deleted successfully";