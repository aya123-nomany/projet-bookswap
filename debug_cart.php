<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    die("Veuillez vous connecter");
}

$user_id = $_SESSION['user_id'];
$db = getDBConnection();

echo "<h2>Debug Panier</h2>";

// Vérifier les livres dans la base
$books_stmt = $db->query("SELECT id, title, author, price, book_type FROM books");
$books = $books_stmt->fetchAll();

echo "<h3>Livres dans la base :</h3>";
echo "<pre>";
print_r($books);
echo "</pre>";

// Vérifier le panier de l'utilisateur
$cart_stmt = $db->prepare("
    SELECT c.*, b.title, b.author, b.price 
    FROM cart c 
    JOIN books b ON c.book_id = b.id 
    WHERE c.user_id = ?
");
$cart_stmt->execute([$user_id]);
$cart_items = $cart_stmt->fetchAll();

echo "<h3>Panier de l'utilisateur :</h3>";
echo "<pre>";
print_r($cart_items);
echo "</pre>";
?>