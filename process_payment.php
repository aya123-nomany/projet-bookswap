<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$db = getDBConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $payment_method = $_POST['payment_method'] ?? '';
    $amount = $_POST['amount'] ?? 0;
    
    // Récupérer les articles du panier
    $cart_stmt = $db->prepare("
        SELECT c.*, b.title, b.price, b.owner_id 
        FROM cart c 
        JOIN books b ON c.book_id = b.id 
        WHERE c.user_id = ?
    ");
    $cart_stmt->execute([$user_id]);
    $cart_items = $cart_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($cart_items)) {
        $_SESSION['error_message'] = "Votre panier est vide.";
        header("Location: cart.php");
        exit();
    }
    
    try {
        $db->beginTransaction();
        
        // Créer la commande
        $order_stmt = $db->prepare("
            INSERT INTO orders (user_id, total_amount, payment_method, status) 
            VALUES (?, ?, ?, 'completed')
        ");
        $order_stmt->execute([$user_id, $amount, $payment_method]);
        $order_id = $db->lastInsertId();
        
        // Ajouter les articles à la commande
        $order_item_stmt = $db->prepare("
            INSERT INTO order_items (order_id, book_id, quantity, price) 
            VALUES (?, ?, ?, ?)
        ");
        
        foreach ($cart_items as $item) {
            $order_item_stmt->execute([
                $order_id, 
                $item['book_id'], 
                $item['quantity'], 
                $item['price']
            ]);
            
            // Marquer le livre comme vendu
            $update_book_stmt = $db->prepare("
                UPDATE books SET is_available = FALSE WHERE id = ?
            ");
            $update_book_stmt->execute([$item['book_id']]);
        }
        
        // Vider le panier
        $clear_cart_stmt = $db->prepare("DELETE FROM cart WHERE user_id = ?");
        $clear_cart_stmt->execute([$user_id]);
        
        $db->commit();
        
        $_SESSION['success_message'] = "Paiement réussi ! Votre commande a été passée.";
        header("Location: order_success.php?order_id=" . $order_id);
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $_SESSION['error_message'] = "Erreur lors du paiement : " . $e->getMessage();
        header("Location: checkout.php");
        exit();
    }
} else {
    header("Location: checkout.php");
    exit();
}
?>