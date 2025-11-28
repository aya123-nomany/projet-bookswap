<?php
session_start();

// Configuration de base pour éviter les erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Variables de session
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;
$isLoggedIn = true;

// Initialiser le panier de session s'il n'existe pas
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Récupérer les articles du panier depuis la session
$cart_items = $_SESSION['cart'];
$cart_count = count($cart_items);

// Calculer les totaux
$subtotal = 0;
$shipping = 20.00; // 20 DH pour BookSwap
foreach ($cart_items as $item) {
    if ($item['type'] === 'vente') {
        $subtotal += $item['price'] * $item['quantity'];
    }
}
$taxes = $subtotal * 0.1; // 10% de taxes
$total = $subtotal + $shipping + $taxes;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookSwap - Paiement</title>
    <link rel="icon" href="assets/img/logo.png" type="image/x-icon">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #f8f9ff 0%, #e8f0ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: flex-start;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow: auto;
        }

        body::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('https://images.unsplash.com/photo-1554224155-6726b3ff858f?ixlib=rb-4.0.3&auto=format&fit=crop&w=2000&q=80') center/cover no-repeat;
            filter: blur(5px);
            z-index: -1;
            opacity: 0.1;
        }

        .booking-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(31, 38, 135, 0.2);
            border: 1px solid rgba(255, 255, 255, 0.3);
            width: 100%;
            max-width: 900px;
            padding: 40px;
            margin: 40px 0;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .booking-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 45px rgba(31, 38, 135, 0.25);
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .logo {
            font-size: 32px;
            font-weight: 700;
            color: #213e5e;
            margin-bottom: 25px;
            letter-spacing: 1px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .logo img {
            height: 50px;
            width: auto;
        }

        .progress-steps {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 16px;
            background: #e4e6eb;
            color: #65676b;
            transition: all 0.3s ease;
            position: relative;
        }

        .step.completed, .step.active {
            background: #213e5e;
            color: white;
            box-shadow: 0 6px 15px rgba(33, 62, 94, 0.4);
        }

        .step.completed::after {
            content: '✓';
            font-size: 18px;
        }

        .step-line {
            width: 80px;
            height: 4px;
            background: #e4e6eb;
            border-radius: 2px;
            transition: all 0.3s ease;
        }

        .step-line.completed {
            background: #213e5e;
        }

        .main-title {
            font-size: 28px;
            color: #1c1e21;
            margin-bottom: 8px;
            font-weight: 600;
        }

        .subtitle {
            color: #65676b;
            font-size: 16px;
            line-height: 1.5;
        }

        .content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            padding: 20px 0;
        }

        @media (max-width: 768px) {
            .content {
                grid-template-columns: 1fr;
            }
        }

        .payment-section, .summary-section {
            background: rgba(247, 248, 250, 0.7);
            border-radius: 15px;
            padding: 25px;
            border: 1px solid rgba(0, 0, 0, 0.05);
        }

        .section-title {
            font-size: 20px;
            font-weight: 600;
            color: #213e5e;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e4e6eb;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .section-title i {
            color: #f7941d;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #1c1e21;
            font-weight: 500;
            font-size: 14px;
        }

        .form-input {
            width: 100%;
            padding: 14px 16px;
            border: 2px solid #dddfe2;
            border-radius: 10px;
            font-size: 15px;
            background: rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
        }

        .form-input:focus {
            outline: none;
            border-color: #213e5e;
            box-shadow: 0 0 0 4px rgba(33, 62, 94, 0.15);
            background: white;
            transform: translateY(-1px);
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .payment-methods {
            display: flex;
            flex-direction: column;
            gap: 15px;
            margin: 25px 0;
        }

        .payment-method {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border: 2px solid #e4e6eb;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s ease;
            background: white;
        }

        .payment-method:hover {
            border-color: #213e5e;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(33, 62, 94, 0.1);
        }

        .payment-method.selected {
            border-color: #f7941d;
            background: linear-gradient(135deg, #fff9f5, #fff0e8);
        }

        .payment-method input {
            display: none;
        }

        .payment-icon {
            font-size: 24px;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            background: #f8f9fa;
        }

        .payment-info h4 {
            margin-bottom: 4px;
            color: #1c1e21;
        }

        .payment-info p {
            color: #65676b;
            font-size: 13px;
        }

        .paypal-icon { color: #003087; }
        .card-icon { color: #28a745; }

        .order-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
            padding-right: 10px;
        }

        .order-items::-webkit-scrollbar {
            width: 6px;
        }

        .order-items::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .order-items::-webkit-scrollbar-thumb {
            background: #c1c1c1;
            border-radius: 10px;
        }

        .order-items::-webkit-scrollbar-thumb:hover {
            background: #a8a8a8;
        }

        .order-item {
            display: flex;
            gap: 15px;
            padding: 15px;
            border-bottom: 1px solid #e4e6eb;
            transition: all 0.3s ease;
        }

        .order-item:hover {
            background: rgba(255, 255, 255, 0.7);
            border-radius: 8px;
        }

        .item-image-container {
            width: 70px;
            height: 90px;
            flex-shrink: 0;
            position: relative;
        }

        .item-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            display: block;
        }

        .item-image-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #f5f5f5, #e0e0e0);
            border-radius: 8px;
            color: #999;
            font-size: 0.7rem;
            text-align: center;
            border: 1px solid #e0e0e0;
        }

        .item-image-placeholder i {
            font-size: 1.8rem;
            margin-bottom: 0.3rem;
            color: #bbb;
        }

        .item-details {
            flex: 1;
            min-width: 0; /* Important pour éviter le débordement */
        }

        .item-title {
            font-weight: 600;
            color: #1c1e21;
            margin-bottom: 5px;
            font-size: 14px;
            line-height: 1.3;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .item-type {
            color: #65676b;
            font-size: 12px;
            margin-bottom: 5px;
            background: #f0f0f0;
            padding: 2px 8px;
            border-radius: 12px;
            display: inline-block;
        }

        .item-quantity {
            color: #666;
            font-size: 12px;
            margin-bottom: 5px;
        }

        .item-price {
            font-weight: 600;
            color: #f7941d;
            font-size: 14px;
        }

        .summary-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e4e6eb;
            color: #1c1e21;
        }

        .summary-total {
            font-weight: bold;
            font-size: 18px;
            color: #213e5e;
            border-bottom: none;
            padding-top: 15px;
            border-top: 2px solid #e4e6eb;
        }

        .summary-total span:last-child {
            color: #f7941d;
            font-size: 20px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            grid-column: 1 / -1;
        }

        .btn-pay {
            background: linear-gradient(135deg, #213e5e, #1a3149);
            color: white;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            flex: 1;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(33, 62, 94, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-pay:hover {
            background: linear-gradient(135deg, #1a3149, #15253a);
            box-shadow: 0 8px 25px rgba(33, 62, 94, 0.4);
            transform: translateY(-3px);
        }

        .btn-pay:disabled {
            background: #95a5a6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-cancel {
            background: #e4e6eb;
            color: #1c1e21;
            border: none;
            padding: 16px 32px;
            border-radius: 12px;
            font-weight: 500;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-cancel:hover {
            background: #d8dadf;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .secure-info {
            text-align: center;
            color: #65676b;
            font-size: 14px;
            margin-top: 20px;
            grid-column: 1 / -1;
            padding: 15px;
            background: rgba(33, 62, 94, 0.05);
            border-radius: 10px;
            border: 1px solid rgba(33, 62, 94, 0.1);
        }

        .secure-info i {
            color: #28a745;
            margin-right: 5px;
        }

        .loading-spinner {
            display: none;
            width: 18px;
            height: 18px;
            border: 2px solid #ffffff;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .card-form {
            margin-top: 20px;
            padding: 20px;
            background: white;
            border-radius: 10px;
            border-left: 4px solid #213e5e;
            display: none;
        }

        .card-form.active {
            display: block;
            animation: slideDown 0.3s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Style pour les messages d'alerte personnalisés */
        .custom-alert {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            text-align: center;
            z-index: 1000;
            display: none;
            border: 3px solid #28a745;
            max-width: 400px;
            width: 90%;
        }

        .custom-alert.success {
            border-color: #28a745;
        }

        .custom-alert.error {
            border-color: #dc3545;
        }

        .custom-alert h3 {
            margin-bottom: 15px;
            font-size: 24px;
        }

        .custom-alert.success h3 {
            color: #28a745;
        }

        .custom-alert.error h3 {
            color: #dc3545;
        }

        .custom-alert p {
            margin-bottom: 20px;
            color: #333;
            font-size: 16px;
            line-height: 1.5;
        }

        .custom-alert button {
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: background 0.3s ease;
        }

        .custom-alert.error button {
            background: #dc3545;
        }

        .custom-alert button:hover {
            background: #218838;
        }

        .custom-alert.error button:hover {
            background: #c82333;
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            display: none;
        }

        @media (max-width: 768px) {
            .booking-container {
                padding: 25px;
                margin: 10px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }

            .action-buttons {
                flex-direction: column;
            }

            .logo {
                font-size: 28px;
            }

            .main-title {
                font-size: 24px;
            }

            .item-image-container {
                width: 60px;
                height: 80px;
            }
        }

        .error-message {
            color: #dc3545;
            font-size: 14px;
            margin-top: 5px;
            display: none;
        }

        .empty-cart-message {
            text-align: center;
            padding: 2rem;
            color: #666;
        }

        .empty-cart-message i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #bdc3c7;
        }
    </style>
</head>

<body>
    <!-- Overlay pour les alertes -->
    <div class="overlay" id="overlay"></div>

    <!-- Alerte personnalisée de succès -->
    <div class="custom-alert success" id="successAlert">
        <h3>✅ Paiement effectué avec succès</h3>
        <p>Votre commande a été traitée avec succès. Vous allez être redirigé vers la page de confirmation.</p>
        <button id="alertOkButton">OK</button>
    </div>

    <!-- Alerte personnalisée d'erreur -->
    <div class="custom-alert error" id="errorAlert">
        <h3>❌ Méthode de paiement requise</h3>
        <p id="errorMessage">Veuillez sélectionner une méthode de paiement avant de continuer.</p>
        <button id="errorOkButton">Compris</button>
    </div>

    <div class="booking-container">
        <div class="header">
            <div class="logo">
                <img src="assets/img/logo.png" alt="Logo BookSwap" />
            </div>
            <div class="progress-steps">
                <div class="step completed">1</div>
                <div class="step-line completed"></div>
                <div class="step completed">2</div>
                <div class="step-line completed"></div>
                <div class="step active">3</div>
            </div>
            <h1 class="main-title">Finaliser votre paiement</h1>
            <p class="subtitle">Choisissez votre mode de paiement sécurisé pour compléter votre commande</p>
        </div>

        <div class="content">
            <!-- Section Paiement -->
            <div class="payment-section">
                <h3 class="section-title">
                    <i class="fas fa-credit-card"></i>
                    Mode de paiement
                </h3>

                <div class="payment-methods">
                    <div class="payment-method" onclick="selectPaymentMethod('paypal')">
                        <input type="radio" name="payment_method" value="paypal" id="paypal" required>
                        <div class="payment-icon paypal-icon">
                            <i class="fab fa-paypal"></i>
                        </div>
                        <div class="payment-info">
                            <h4>PayPal</h4>
                            <p>Paiement sécurisé et rapide</p>
                        </div>
                    </div>

                    <div class="payment-method" onclick="selectPaymentMethod('card')">
                        <input type="radio" name="payment_method" value="card" id="card">
                        <div class="payment-icon card-icon">
                            <i class="far fa-credit-card"></i>
                        </div>
                        <div class="payment-info">
                            <h4>Carte bancaire</h4>
                            <p>Visa, Mastercard, etc.</p>
                        </div>
                    </div>
                </div>

                <!-- Message d'erreur pour méthode de paiement -->
                <div class="error-message" id="paymentMethodError">
                    <i class="fas fa-exclamation-circle"></i> Veuillez sélectionner une méthode de paiement
                </div>

                <!-- Formulaire Carte -->
                <div class="card-form" id="cardForm">
                    <h4 style="margin-bottom: 15px; color: #213e5e;">
                        <i class="fas fa-credit-card"></i> Informations de carte
                    </h4>
                    <div class="form-group">
                        <label class="form-label" for="card_number">Numéro de carte</label>
                        <input type="text" class="form-input" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" maxlength="19">
                        <div class="error-message" id="cardNumberError">
                            <i class="fas fa-exclamation-circle"></i> Numéro de carte requis
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="expiry_date">Date d'expiration</label>
                            <input type="text" class="form-input" id="expiry_date" name="expiry_date" placeholder="MM/AA" maxlength="5">
                            <div class="error-message" id="expiryDateError">
                                <i class="fas fa-exclamation-circle"></i> Date d'expiration requise
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="form-label" for="cvv">Code de sécurité</label>
                            <input type="text" class="form-input" id="cvv" name="cvv" placeholder="123" maxlength="3">
                            <div class="error-message" id="cvvError">
                                <i class="fas fa-exclamation-circle"></i> Code de sécurité requis
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="card_holder">Nom du titulaire</label>
                        <input type="text" class="form-input" id="card_holder" name="card_holder" placeholder="John Doe">
                        <div class="error-message" id="cardHolderError">
                            <i class="fas fa-exclamation-circle"></i> Nom du titulaire requis
                        </div>
                    </div>
                </div>
            </div>

            <!-- Section Résumé -->
            <div class="summary-section">
                <h3 class="section-title">
                    <i class="fas fa-receipt"></i>
                    Récapitulatif de commande
                </h3>

                <div class="order-items" id="orderItems">
                    <?php if (empty($cart_items)): ?>
                        <div class="empty-cart-message">
                            <i class="fas fa-shopping-cart"></i>
                            <p>Votre panier est vide</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($cart_items as $index => $item): ?>
                            <div class="order-item">
                                <div class="item-image-container">
                                    <?php 
                                    $imagePath = htmlspecialchars($item['image']);
                                    $imageExists = !empty($item['image']) && $item['image'] !== 'default_book.jpg';
                                    ?>
                                    
                                    <?php if ($imageExists): ?>
                                        <img src="<?php echo $imagePath; ?>" 
                                             alt="<?php echo htmlspecialchars($item['title']); ?>"
                                             class="item-image"
                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                        <div class="item-image-placeholder" style="display:none;">
                                            <i class="fas fa-book"></i>
                                            <span>Image</span>
                                        </div>
                                    <?php else: ?>
                                        <div class="item-image-placeholder">
                                            <i class="fas fa-book"></i>
                                            <span>Image</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="item-details">
                                    <div class="item-title" title="<?php echo htmlspecialchars($item['title']); ?>">
                                        <?php echo htmlspecialchars($item['title']); ?>
                                    </div>
                                    <div class="item-type">Type: <?php echo htmlspecialchars($item['type']); ?></div>
                                    <div class="item-quantity">Quantité: <?php echo $item['quantity']; ?></div>
                                    <div class="item-price">
                                        <?php if ($item['type'] === 'vente'): ?>
                                            <?php echo number_format($item['price'] * $item['quantity'], 2); ?> DH
                                        <?php else: ?>
                                            Gratuit
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="summary-line">
                    <span>Sous-total :</span>
                    <span id="subtotal"><?php echo number_format($subtotal, 2); ?> DH</span>
                </div>
                <div class="summary-line">
                    <span>Frais de livraison :</span>
                    <span id="shipping"><?php echo number_format($shipping, 2); ?> DH</span>
                </div>
                <div class="summary-line">
                    <span>Taxes (10%) :</span>
                    <span id="taxes"><?php echo number_format($taxes, 2); ?> DH</span>
                </div>
                <div class="summary-line summary-total">
                    <span>Total :</span>
                    <span id="total"><?php echo number_format($total, 2); ?> DH</span>
                </div>
            </div>

            <!-- Boutons d'action -->
            <div class="action-buttons">
                <button type="button" class="btn-cancel" onclick="cancelPayment()">
                    <i class="fas fa-arrow-left"></i>
                    Retour au panier
                </button>
                <button type="button" id="payBtn" class="btn-pay" onclick="processPayment()" <?php echo empty($cart_items) ? 'disabled' : ''; ?>>
                    <span id="loadingSpinner" class="loading-spinner"></span>
                    <span id="payBtnText">
                        Payer <span id="totalAmount"><?php echo number_format($total, 2); ?></span> DH
                    </span>
                </button>
            </div>

            <!-- Information de sécurité -->
            <div class="secure-info">
                <i class="fas fa-lock"></i>
                Paiement 100% sécurisé - Vos informations sont cryptées et protégées
            </div>
        </div>
    </div>

    <script>
        let selectedPaymentMethod = null;

        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            
            // Mettre à jour les boutons radio
            document.getElementById(method).checked = true;
            
            // Mettre à jour l'apparence
            document.querySelectorAll('.payment-method').forEach(pm => {
                pm.classList.remove('selected');
            });
            event.currentTarget.classList.add('selected');
            
            // Afficher/masquer le formulaire carte
            const cardForm = document.getElementById('cardForm');
            if (method === 'card') {
                cardForm.classList.add('active');
            } else {
                cardForm.classList.remove('active');
            }

            // Cacher les messages d'erreur
            hidePaymentMethodError();
        }

        function validatePaymentForm() {
            let isValid = true;

            // Vérifier si une méthode de paiement est sélectionnée
            if (!selectedPaymentMethod) {
                showPaymentMethodError();
                isValid = false;
            } else {
                hidePaymentMethodError();
            }

            // Si la méthode est "carte", valider les champs de carte
            if (selectedPaymentMethod === 'card') {
                const cardNumber = document.getElementById('card_number').value.trim();
                const expiryDate = document.getElementById('expiry_date').value.trim();
                const cvv = document.getElementById('cvv').value.trim();
                const cardHolder = document.getElementById('card_holder').value.trim();

                if (!cardNumber) {
                    showError('cardNumberError');
                    isValid = false;
                } else {
                    hideError('cardNumberError');
                }

                if (!expiryDate) {
                    showError('expiryDateError');
                    isValid = false;
                } else {
                    hideError('expiryDateError');
                }

                if (!cvv) {
                    showError('cvvError');
                    isValid = false;
                } else {
                    hideError('cvvError');
                }

                if (!cardHolder) {
                    showError('cardHolderError');
                    isValid = false;
                } else {
                    hideError('cardHolderError');
                }
            }

            return isValid;
        }

        function showPaymentMethodError() {
            document.getElementById('paymentMethodError').style.display = 'block';
        }

        function hidePaymentMethodError() {
            document.getElementById('paymentMethodError').style.display = 'none';
        }

        function showError(errorId) {
            document.getElementById(errorId).style.display = 'block';
        }

        function hideError(errorId) {
            document.getElementById(errorId).style.display = 'none';
        }

        function processPayment() {
            // Vérifier si le panier est vide
            <?php if (empty($cart_items)): ?>
                showErrorAlert('Votre panier est vide. Veuillez ajouter des articles avant de procéder au paiement.');
                return;
            <?php endif; ?>

            // Valider le formulaire
            if (!validatePaymentForm()) {
                showErrorAlert('Veuillez sélectionner une méthode de paiement et remplir tous les champs obligatoires.');
                return;
            }

            const payBtn = document.getElementById('payBtn');
            const spinner = document.getElementById('loadingSpinner');
            const btnText = document.getElementById('payBtnText');
            
            // Désactiver le bouton
            payBtn.disabled = true;
            spinner.style.display = 'inline-block';
            btnText.innerHTML = 'Traitement en cours...';
            
            // Simuler le traitement du paiement (2 secondes)
            setTimeout(() => {
                // Afficher l'alerte personnalisée
                showSuccessAlert();
            }, 2000);
        }

        function showSuccessAlert() {
            document.getElementById('overlay').style.display = 'block';
            document.getElementById('successAlert').style.display = 'block';
        }

        function showErrorAlert(message) {
            document.getElementById('errorMessage').textContent = message;
            document.getElementById('overlay').style.display = 'block';
            document.getElementById('errorAlert').style.display = 'block';
        }

        function closeAlert() {
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('successAlert').style.display = 'none';
            document.getElementById('errorAlert').style.display = 'none';
            
            // Réactiver le bouton de paiement
            const payBtn = document.getElementById('payBtn');
            const spinner = document.getElementById('loadingSpinner');
            const btnText = document.getElementById('payBtnText');
            
            payBtn.disabled = false;
            spinner.style.display = 'none';
            btnText.innerHTML = 'Payer <span id="totalAmount"><?php echo number_format($total, 2); ?></span> DH';
        }

        function closeSuccessAlert() {
            document.getElementById('overlay').style.display = 'none';
            document.getElementById('successAlert').style.display = 'none';
            
            // Redirection vers la page de succès après fermeture de l'alerte
            window.location.href = 'order_success.php';
        }

        function cancelPayment() {
            if (confirm('Êtes-vous sûr de vouloir retourner au panier ?')) {
                window.location.href = 'cart.php';
            }
        }

        // Formatage de la carte
        document.getElementById('card_number')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\s+/g, '').replace(/[^0-9]/gi, '');
            let formattedValue = value.match(/.{1,4}/g)?.join(' ');
            e.target.value = formattedValue || value;
        });

        // Formatage de la date
        document.getElementById('expiry_date')?.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 2) {
                value = value.substring(0, 2) + '/' + value.substring(2, 4);
            }
            e.target.value = value;
        });

        // Validation du CVV
        document.getElementById('cvv')?.addEventListener('input', function(e) {
            e.target.value = e.target.value.replace(/\D/g, '');
        });

        // Initialisation
        document.addEventListener('DOMContentLoaded', function() {
            // Animation d'entrée
            const container = document.querySelector('.booking-container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(30px)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.6s ease';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0)';
            }, 100);
            
            // Ajouter les écouteurs d'événement pour les boutons d'alerte
            document.getElementById('alertOkButton').addEventListener('click', closeSuccessAlert);
            document.getElementById('errorOkButton').addEventListener('click', closeAlert);
        });

        // Fermer l'alerte en cliquant sur l'overlay
        document.getElementById('overlay').addEventListener('click', closeAlert);
    </script>
</body>
</html>