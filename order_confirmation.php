<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = $_GET['order_id'] ?? null;
if (!$order_id) {
    header("Location: cart.php");
    exit();
}

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Récupérer les détails de la commande
$order_stmt = $db->prepare("
    SELECT o.*, oi.*, b.title, b.author, b.image 
    FROM orders o 
    JOIN order_items oi ON o.id = oi.order_id 
    JOIN books b ON oi.book_id = b.id 
    WHERE o.id = ? AND o.user_id = ?
");
$order_stmt->execute([$order_id, $user_id]);
$order_items = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($order_items)) {
    header("Location: cart.php");
    exit();
}

$order = $order_items[0]; // Première ligne contient les infos de la commande
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirmation - BookShare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        /* Styles pour la page de confirmation */
        body { font-family: 'Segoe UI', sans-serif; background: #f8f9fa; text-align: center; padding: 2rem; }
        .confirmation-container { max-width: 600px; margin: 0 auto; background: white; padding: 3rem; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .success-icon { font-size: 4rem; color: #2ecc71; margin-bottom: 1rem; }
        h1 { color: #2c3e50; margin-bottom: 1rem; }
        .order-number { background: #f8f9fa; padding: 1rem; border-radius: 8px; margin: 1.5rem 0; font-family: monospace; font-size: 1.2rem; }
        .btn { display: inline-block; padding: 1rem 2rem; background: #3498db; color: white; text-decoration: none; border-radius: 8px; margin: 0.5rem; font-weight: 600; transition: background 0.3s; }
        .btn:hover { background: #2980b9; }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <i class="fas fa-check-circle success-icon"></i>
        <h1>Commande Confirmée !</h1>
        <p>Merci pour votre achat. Votre commande a été traitée avec succès.</p>
        
        <div class="order-number">
            <strong>N° de commande :</strong> #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?>
        </div>
        
        <p>Un email de confirmation vous a été envoyé à <?php echo $_SESSION['email']; ?></p>
        
        <div style="margin-top: 2rem;">
            <a href="profile.php" class="btn">
                <i class="fas fa-user"></i> Voir mon profil
            </a>
            <a href="books.php" class="btn" style="background: #2ecc71;">
                <i class="fas fa-book"></i> Continuer mes achats
            </a>
        </div>
    </div>
</body>
</html>