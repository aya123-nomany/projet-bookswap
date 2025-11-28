<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id']) || !isset($_GET['order_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = $_GET['order_id'];
$user_id = $_SESSION['user_id'];
$db = getDBConnection();

// Récupérer les détails de la commande
$order_stmt = $db->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
$order_stmt->execute([$order_id, $user_id]);
$order = $order_stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header("Location: cart.php");
    exit();
}

// Simuler le traitement PayPal
if (isset($_POST['confirm_paypal'])) {
    // Mettre à jour le statut de la commande
    $update_stmt = $db->prepare("UPDATE orders SET status = 'completed', payment_id = ? WHERE id = ?");
    $update_stmt->execute([uniqid('paypal_'), $order_id]);
    
    $_SESSION['success_message'] = "Paiement PayPal effectué avec succès !";
    header("Location: order_success.php?order_id=" . $order_id);
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement PayPal - BookShare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .payment-container {
            max-width: 500px;
            margin: 100px auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .paypal-logo {
            font-size: 4rem;
            color: #003087;
            margin-bottom: 1rem;
        }
        
        .amount {
            font-size: 2rem;
            font-weight: bold;
            color: #333;
            margin: 1rem 0;
        }
        
        .paypal-button {
            background: #003087;
            color: white;
            border: none;
            padding: 1rem 2rem;
            border-radius: 5px;
            font-size: 1.1rem;
            cursor: pointer;
            margin-top: 1rem;
            width: 100%;
        }
        
        .paypal-button:hover {
            background: #002266;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <div class="paypal-logo">
            <i class="fab fa-paypal"></i>
        </div>
        <h2>Paiement PayPal</h2>
        <p>Vous allez être redirigé vers PayPal pour finaliser votre paiement</p>
        
        <div class="amount"><?php echo number_format($order['total_amount'], 2); ?> €</div>
        
        <form method="POST">
            <button type="submit" name="confirm_paypal" class="paypal-button">
                Payer avec PayPal
            </button>
        </form>
        
        <p style="margin-top: 1rem; color: #666; font-size: 0.9rem;">
            <i class="fas fa-lock"></i> Paiement sécurisé
        </p>
    </div>
</body>
</html>