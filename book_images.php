<?php
session_start();

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}


require_once 'book_images.php';

$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;
$isLoggedIn = true;

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$cart_items = $_SESSION['cart'];
$cart_count = count($cart_items);

$subtotal = 0;
$shipping = 20.00;
foreach ($cart_items as $item) {
    if ($item['type'] === 'vente') {
        $subtotal += $item['price'] * $item['quantity'];
    }
}
$taxes = $subtotal * 0.1;
$total = $subtotal + $shipping + $taxes;
?>