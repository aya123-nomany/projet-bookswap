<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: index.php");
    exit();
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];
$db = getDBConnection();

// Récupérer les détails de la commande
$order_stmt = $db->prepare("
    SELECT o.*, oi.quantity, oi.price, b.title, b.author, b.image 
    FROM orders o 
    JOIN order_items oi ON o.id = oi.order_id 
    JOIN books b ON oi.book_id = b.id 
    WHERE o.id = ? AND o.user_id = ?
");
$order_stmt->execute([$order_id, $user_id]);
$order_items = $order_stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$order_items) {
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
    <title>Commande réussie - BookShare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .success-container {
            max-width: 600px;
            margin: 100px auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .success-icon {
            font-size: 4rem;
            color: #28a745;
            margin-bottom: 1rem;
        }
        
        .order-details {
            text-align: left;
            margin: 2rem 0;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .order-item {
            display: flex;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid #dee2e6;
        }
        
        .order-item:last-child {
            border-bottom: none;
        }
        
        .item-image {
            width: 60px;
            height: 80px;
            border-radius: 5px;
            object-fit: cover;
        }
        
        .actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: #213e5e;
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="success-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        
        <h2>Paiement réussi !</h2>
        <p>Merci pour votre commande. Votre paiement a été traité avec succès.</p>
        
        <div class="order-details">
            <h4>Détails de la commande #<?php echo $order_id; ?></h4>
            
            <?php foreach ($order_items as $item): ?>
                <div class="order-item">
                    <img src="assets/uploads/books/<?php echo htmlspecialchars($item['image']); ?>" 
                         alt="<?php echo htmlspecialchars($item['title']); ?>" 
                         class="item-image"
                         onerror="this.src='assets/img/default_book.jpg'">
                    <div>
                        <strong><?php echo htmlspecialchars($item['title']); ?></strong><br>
                        <small><?php echo htmlspecialchars($item['author']); ?></small><br>
                        <span><?php echo number_format($item['price'], 2); ?> € x <?php echo $item['quantity']; ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="text-align: right; margin-top: 1rem; font-size: 1.2rem; font-weight: bold;">
                Total : <?php echo number_format($order['total_amount'], 2); ?> €
            </div>
        </div>
        
        <div class="actions">
            <a href="index.php" class="btn btn-primary">
                <i class="fas fa-home"></i> Retour à l'accueil
            </a>
            <a href="profile.php?tab=orders" class="btn btn-secondary">
                <i class="fas fa-list"></i> Voir mes commandes
            </a>
        </div>
    </div>
</body>
</html>