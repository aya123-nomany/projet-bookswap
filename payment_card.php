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

// Traitement du paiement par carte
if (isset($_POST['process_card_payment'])) {
    $card_number = str_replace(' ', '', $_POST['card_number']);
    $expiry_date = $_POST['expiry_date'];
    $cvv = $_POST['cvv'];
    $card_holder = $_POST['card_holder'];
    
    // Validation basique
    $errors = [];
    
    if (strlen($card_number) !== 16 || !is_numeric($card_number)) {
        $errors[] = "Numéro de carte invalide";
    }
    
    if (!preg_match('/^\d{2}\/\d{2}$/', $expiry_date)) {
        $errors[] = "Date d'expiration invalide";
    }
    
    if (strlen($cvv) !== 3 || !is_numeric($cvv)) {
        $errors[] = "CVV invalide";
    }
    
    if (empty($card_holder)) {
        $errors[] = "Nom du titulaire requis";
    }
    
    if (empty($errors)) {
        // Simuler le traitement de la carte
        // En production, utiliser Stripe ou autre processeur de paiement
        
        $update_stmt = $db->prepare("UPDATE orders SET status = 'completed', payment_id = ? WHERE id = ?");
        $update_stmt->execute([uniqid('card_'), $order_id]);
        
        $_SESSION['success_message'] = "Paiement par carte effectué avec succès !";
        header("Location: order_success.php?order_id=" . $order_id);
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement Carte - BookShare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        .payment-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .card-icons {
            display: flex;
            gap: 10px;
            margin-bottom: 1rem;
            font-size: 2rem;
        }
        
        .visa { color: #1a1f71; }
        .mastercard { color: #eb001b; }
        .amex { color: #2e77bc; }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        
        .form-group input {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        .pay-button {
            width: 100%;
            background: #28a745;
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 5px;
            font-size: 1.1rem;
            cursor: pointer;
            margin-top: 1rem;
        }
        
        .pay-button:hover {
            background: #218838;
        }
        
        .error {
            color: #dc3545;
            background: #f8d7da;
            padding: 0.5rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
        
        .order-summary {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="payment-container">
        <h2 style="text-align: center; margin-bottom: 1rem;">Paiement par carte</h2>
        
        <div class="card-icons" style="justify-content: center;">
            <i class="fab fa-cc-visa visa"></i>
            <i class="fab fa-cc-mastercard mastercard"></i>
            <i class="fab fa-cc-amex amex"></i>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="error">
                <?php foreach ($errors as $error): ?>
                    <p><?php echo $error; ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <div class="order-summary">
            <strong>Montant à payer : <?php echo number_format($order['total_amount'], 2); ?> €</strong>
        </div>
        
        <form method="POST">
            <div class="form-group">
                <label for="card_number">Numéro de carte</label>
                <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19" required>
            </div>
            
            <div class="form-row">
                <div class="form-group">
                    <label for="expiry_date">Date d'expiration</label>
                    <input type="text" id="expiry_date" name="expiry_date" placeholder="MM/AA" maxlength="5" required>
                </div>
                <div class="form-group">
                    <label for="cvv">CVV</label>
                    <input type="text" id="cvv" name="cvv" placeholder="123" maxlength="3" required>
                </div>
            </div>
            
            <div class="form-group">
                <label for="card_holder">Nom du titulaire</label>
                <input type="text" id="card_holder" name="card_holder" placeholder="John Doe" required>
            </div>
            
            <button type="submit" name="process_card_payment" class="pay-button">
                <i class="fas fa-lock"></i> Payer <?php echo number_format($order['total_amount'], 2); ?> €
            </button>
        </form>
        
        <p style="text-align: center; margin-top: 1rem; color: #666; font-size: 0.9rem;">
            <i class="fas fa-shield-alt"></i> Paiement sécurisé SSL
        </p>
    </div>

    <script>
        // Formatage du numéro de carte
        document.getElementById('card_number').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ');
            e.target.value = formattedValue || value;
        });

        // Formatage de la date d'expiration
        document.getElementById('expiry_date').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });

        // Validation du CVV
        document.getElementById('cvv').addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });
    </script>
</body>
</html>