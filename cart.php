<?php
// Configuration de base
define('SITE_URL', 'https://bookswap-platform.great-site.net');

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Variables d'authentification
$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;

// Initialiser le panier s'il n'existe pas
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// TRAITEMENT AJOUT AU PANIER
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $book_data = [
        'id' => $_POST['book_id'],
        'title' => $_POST['book_title'],
        'author' => $_POST['book_author'],
        'price' => floatval($_POST['book_price']),
        'type' => $_POST['book_type'],
        'image' => $_POST['book_image'] ?? 'assets/img/default_book.jpg',
        'quantity' => 1
    ];
    
    // Vérifier si le livre est déjà dans le panier
    $existing_index = -1;
    foreach ($_SESSION['cart'] as $index => $item) {
        if ($item['id'] == $book_data['id']) {
            $existing_index = $index;
            break;
        }
    }
    
    if ($existing_index >= 0) {
        // Augmenter la quantité si déjà présent
        $_SESSION['cart'][$existing_index]['quantity'] += 1;
    } else {
        // Ajouter nouveau livre
        $_SESSION['cart'][] = $book_data;
    }
    
    // Redirection
    $redirect = $_POST['redirect_to'] ?? 'cart.php';
    header("Location: $redirect?added=true");
    exit;
}

// TRAITEMENT SUPPRESSION
if (isset($_GET['remove'])) {
    $index = intval($_GET['remove']);
    if (isset($_SESSION['cart'][$index])) {
        unset($_SESSION['cart'][$index]);
        $_SESSION['cart'] = array_values($_SESSION['cart']);
        header('Location: cart.php?removed=true');
        exit;
    }
}

// TRAITEMENT MISE À JOUR QUANTITÉS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_quantities'])) {
    foreach ($_POST['quantities'] as $index => $quantity) {
        $index = intval($index);
        $quantity = intval($quantity);
        
        if (isset($_SESSION['cart'][$index]) && $quantity > 0) {
            $_SESSION['cart'][$index]['quantity'] = $quantity;
        }
    }
    header('Location: cart.php?updated=true');
    exit;
}

// TRAITEMENT VIDER PANIER
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    header('Location: cart.php?cleared=true');
    exit;
}

// CALCUL DU TOTAL
$total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['price'] * $item['quantity'];
}

$cart_count = count($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes" />
    <title>Panier | BookSwap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <meta name="theme-color" content="#2c3e50">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <style>
        /* RESET ET VARIABLES */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #0f75bc;
            --secondary-color: #f7941d;
            --accent-color: #153a90;
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --text-color: #333;
            --white: #ffffff;
            --shadow: 0 5px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light-color);
            color: var(--text-color);
            line-height: 1.6;
            overflow-x: hidden;
            padding-top: 80px;
        }

        /* NAVIGATION */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            background: var(--dark-color) !important;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            height: 80px;
            transition: var(--transition);
        }

        .navbar.scrolled {
            height: 70px;
            background: rgba(44, 62, 80, 0.98) !important;
            backdrop-filter: blur(10px);
        }

        .logo img {
            height: 40px;
            width: auto;
        }

        .nav-desktop {
            display: flex;
            align-items: center;
            gap: 2rem;
            flex: 1;
            justify-content: space-between;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-links a {
            color: white !important;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            padding: 0.5rem 1rem;
            border-radius: 5px;
            font-size: 0.95rem;
            position: relative;
        }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--secondary-color);
            transition: var(--transition);
            transform: translateX(-50%);
        }

        .nav-links a:hover::after,
        .nav-links a.active::after {
            width: 80%;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: var(--secondary-color) !important;
            background: rgba(255, 255, 255, 0.1);
        }

        .auth-buttons {
            display: flex;
            gap: 1rem;
            align-items: center;
        }

        .sign-in, .sign-up {
            padding: 0.6rem 1.2rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .sign-in {
            background: transparent;
            color: white !important;
            border: 2px solid white;
        }

        .sign-up {
            background: var(--secondary-color);
            color: white;
            border: 2px solid var(--secondary-color);
        }

        .sign-in:hover {
            background: white;
            color: var(--dark-color) !important;
            transform: translateY(-2px);
        }

        .sign-up:hover {
            background: #e6831a;
            border-color: #e6831a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(246, 148, 29, 0.3);
        }

        .auth-buttons span {
            color: white !important;
            font-weight: 500;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        .cart-indicator {
            position: relative;
            color: white !important;
            font-size: 1.2rem;
            text-decoration: none;
        }

        .cart-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: var(--secondary-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 0.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* NAVIGATION MOBILE */
        .nav-mobile {
            display: none;
        }

        .hamburger-btn {
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            min-height: 44px;
            min-width: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mobile-menu {
            position: fixed;
            top: 80px;
            left: 0;
            right: 0;
            background: var(--dark-color);
            padding: 1rem;
            transform: translateY(-100%);
            opacity: 0;
            visibility: hidden;
            transition: var(--transition);
            z-index: 999;
            border-top: 1px solid rgba(255,255,255,0.1);
        }

        .mobile-menu.active {
            transform: translateY(0);
            opacity: 1;
            visibility: visible;
        }

        .mobile-menu a {
            display: block;
            color: white !important;
            padding: 1rem;
            text-decoration: none;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            transition: var(--transition);
            min-height: 44px;
            display: flex;
            align-items: center;
        }

        .mobile-menu a:hover,
        .mobile-menu a.active {
            background: rgba(255,255,255,0.1);
            color: var(--secondary-color) !important;
        }

        .mobile-auth {
            padding: 1rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            margin-top: 1rem;
        }

        .mobile-auth span {
            color: white;
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
        }

        /* CONTENU PRINCIPAL */
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem;
        }

        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }

        .page-title {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--dark-color);
            margin-bottom: 1rem;
        }

        .page-subtitle {
            font-size: 1.2rem;
            color: #666;
        }

        /* MESSAGES D'ALERTE */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            color: #155724;
        }

        .alert-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
        }

        .alert-info {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }

        .alert-added {
            background: #d1edf1;
            border: 1px solid #bee5eb;
            color: #0c5460;
        }

        /* PANIER */
        .cart-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .cart-items {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .cart-header {
            background: var(--primary-color);
            color: white;
            padding: 1.5rem;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 1rem;
            font-weight: 600;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 1rem;
            padding: 1.5rem;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .item-image-container {
            width: 80px;
            height: 100px;
            flex-shrink: 0;
            background: #f5f5f5;
            border-radius: 8px;
            overflow: hidden;
        }

        .item-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            background: #f5f5f5;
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
            font-size: 0.8rem;
            text-align: center;
            border: 1px solid #e0e0e0;
        }

        .item-image-placeholder i {
            font-size: 1.5rem;
            margin-bottom: 0.3rem;
            color: #bbb;
        }

        .item-details {
            flex: 1;
        }

        .item-details h4 {
            font-size: 1.1rem;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
            line-height: 1.3;
        }

        .item-details p {
            color: #666;
            font-size: 0.9rem;
        }

        .item-price {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 1.1rem;
        }

        .quantity-controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
            min-height: 44px;
            font-size: 1rem;
        }

        .remove-btn {
            background: #e74c3c;
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-height: 44px;
            justify-content: center;
        }

        .remove-btn:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .cart-summary {
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 2rem;
            height: fit-content;
        }

        .summary-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            text-align: center;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
        }

        .summary-total {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--primary-color);
        }

        .checkout-btn {
            width: 100%;
            background: var(--secondary-color);
            color: white;
            border: none;
            padding: 1rem;
            border-radius: 8px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            margin-top: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
            min-height: 44px;
        }

        .checkout-btn:hover {
            background: #e6831a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(246, 148, 29, 0.3);
        }

        .cart-actions {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }

        .btn {
            padding: 0.8rem 1.5rem;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            min-height: 44px;
            justify-content: center;
            flex: 1;
        }

        .btn-primary {
            background: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background: #0d5a9d;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #95a5a6;
            color: white;
        }

        .btn-secondary:hover {
            background: #7f8c8d;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: white;
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .empty-cart {
            text-align: center;
            padding: 4rem 2rem;
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .empty-cart i {
            font-size: 4rem;
            color: #bdc3c7;
            margin-bottom: 1.5rem;
        }

        .empty-cart h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }

        .empty-cart p {
            color: #666;
            margin-bottom: 2rem;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 1024px) {
            .cart-container {
                grid-template-columns: 1.5fr 1fr;
                gap: 1.5rem;
            }
        }

        @media (max-width: 768px) {
            .nav-desktop {
                display: none;
            }
            
            .nav-mobile {
                display: block;
            }
            
            .container {
                padding: 1rem;
            }
            
            .cart-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .cart-header {
                display: none;
            }
            
            .cart-item {
                grid-template-columns: 1fr;
                gap: 0.8rem;
                padding: 1rem;
                border: 1px solid #eee;
                border-radius: 10px;
                margin-bottom: 1rem;
                background: white;
                position: relative;
            }
            
            .item-info {
                flex-direction: row;
                text-align: left;
                gap: 0.8rem;
            }
            
            .item-image-container {
                width: 70px;
                height: 90px;
                flex-shrink: 0;
            }
            
            .item-details h4 {
                font-size: 1rem;
            }
            
            .item-price {
                font-size: 1.2rem;
                font-weight: 700;
                color: var(--primary-color);
                margin: 0.5rem 0;
                align-self: flex-start;
            }
            
            .quantity-controls {
                align-self: stretch;
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin: 0.5rem 0;
            }
            
            .quantity-controls label {
                font-weight: 600;
                color: var(--dark-color);
            }
            
            .remove-btn {
                align-self: flex-end;
                margin-top: 0.5rem;
            }
            
            .cart-actions {
                flex-direction: column;
            }
            
            .btn {
                justify-content: center;
                width: 100%;
            }
            
            .page-title {
                font-size: 2rem;
            }
            
            .summary-row {
                padding: 0.8rem 0;
                font-size: 0.9rem;
            }
            
            .summary-total {
                font-size: 1.1rem;
            }
        }

        @media (max-width: 480px) {
            body {
                padding-top: 70px;
            }
            
            .navbar {
                padding: 0.8rem 1rem;
                height: 70px;
            }
            
            .logo img {
                height: 35px;
            }
            
            .page-title {
                font-size: 1.8rem;
            }
            
            .page-subtitle {
                font-size: 1rem;
            }
            
            .item-info {
                flex-direction: column;
                text-align: center;
            }
            
            .item-image-container {
                width: 80px;
                height: 100px;
                margin: 0 auto;
            }
            
            .quantity-input {
                width: 50px;
            }
            
            .checkout-btn {
                padding: 0.8rem;
                font-size: 1rem;
            }
            
            .alert {
                padding: 10px 15px;
                font-size: 0.9rem;
            }
            
            .empty-cart {
                padding: 2rem 1rem;
            }
            
            .empty-cart i {
                font-size: 3rem;
            }
            
            .empty-cart h3 {
                font-size: 1.3rem;
            }
        }

        /* ORIENTATION PAYSAGE */
        @media (max-height: 500px) and (orientation: landscape) {
            .navbar {
                height: 60px;
                padding: 0.5rem 1rem;
            }
            
            body {
                padding-top: 60px;
            }
            
            .mobile-menu {
                top: 60px;
            }
            
            .empty-cart {
                padding: 2rem 1rem;
            }
            
            .cart-item {
                padding: 0.8rem;
            }
        }

        /* TOUCH-FRIENDLY IMPROVEMENTS */
        @media (max-width: 768px) {
            .nav-links a {
                padding: 0.8rem 1rem;
                min-height: 44px;
                display: flex;
                align-items: center;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">
            <img src="assets/img/logo.png" alt="Logo BookSwap" />
        </div>

        <!-- Navigation Desktop -->
        <div class="nav-desktop">
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php">Catalogue</a>
                <a href="messages.php">Messages</a>
                <?php if($isLoggedIn): ?>
                    <a href="profile.php">Profil</a>
                <?php endif; ?>
                <a href="cart.php" class="cart-indicator active">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count"><?php echo $cart_count; ?></span>
                </a>
            </div>

            <div class="auth-buttons">
                <?php if($isLoggedIn): ?>
                    <span>Bienvenue, <?php echo htmlspecialchars($username); ?></span>
                    <?php if($isAdmin): ?>
                        <a href="admin.php" class="sign-in">Admin</a>
                    <?php endif; ?>
                    <a href="dashboard.php" class="sign-in">Dashboard</a>
                    <a href="login.php?action=logout" class="sign-up">Déconnexion</a>
                <?php else: ?>
                    <a href="login.php" class="sign-in">Connexion</a>
                    <a href="login.php?action=register" class="sign-up">Inscription</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Navigation Mobile -->
        <div class="nav-mobile">
            <button class="hamburger-btn">
                <i class="fas fa-bars"></i>
            </button>
            <div class="mobile-menu">
                <a href="index.php">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php">Catalogue</a>
                <a href="messages.php">Messages</a>
                <?php if($isLoggedIn): ?>
                    <a href="profile.php">Profil</a>
                <?php endif; ?>
                <a href="cart.php" class="active">Panier (<?php echo $cart_count; ?>)</a>
                <div class="mobile-auth">
                    <?php if($isLoggedIn): ?>
                        <span>Bienvenue, <?php echo htmlspecialchars($username); ?></span>
                        <?php if($isAdmin): ?>
                            <a href="admin.php" class="sign-in">Admin</a>
                        <?php endif; ?>
                        <a href="dashboard.php" class="sign-in">Dashboard</a>
                        <a href="login.php?action=logout" class="sign-up">Déconnexion</a>
                    <?php else: ?>
                        <a href="login.php" class="sign-in">Connexion</a>
                        <a href="login.php?action=register" class="sign-up">Inscription</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Contenu Principal -->
    <div class="container">
        <div class="page-header">
            <h1 class="page-title">Votre Panier</h1>
            <p class="page-subtitle">Gérez vos livres sélectionnés</p>
        </div>

        <!-- Messages d'alerte -->
        <?php if(isset($_GET['added']) && $_GET['added'] == 'true'): ?>
            <div class="alert alert-added">
                <i class="fas fa-check-circle"></i>
                Article ajouté au panier avec succès.
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['removed']) && $_GET['removed'] == 'true'): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Article supprimé du panier avec succès.
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['updated']) && $_GET['updated'] == 'true'): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle"></i>
                Quantités mises à jour avec succès.
            </div>
        <?php endif; ?>

        <?php if(isset($_GET['cleared']) && $_GET['cleared'] == 'true'): ?>
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                Panier vidé avec succès.
            </div>
        <?php endif; ?>

        <?php if(empty($_SESSION['cart'])): ?>
            <!-- Panier vide -->
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Votre panier est vide</h3>
                <p>Découvrez notre catalogue et ajoutez des livres à votre panier.</p>
                <a href="books.php" class="btn btn-primary">
                    <i class="fas fa-book"></i>
                    Explorer le Catalogue
                </a>
            </div>
        <?php else: ?>
            <!-- Panier avec articles -->
            <form method="POST" action="">
                <div class="cart-container">
                    <div class="cart-items">
                        <div class="cart-header">
                            <div>Produit</div>
                            <div>Prix</div>
                            <div>Quantité</div>
                            <div>Actions</div>
                        </div>

                        <?php foreach($_SESSION['cart'] as $index => $item): ?>
                            <div class="cart-item">
                                <div class="item-info">
                                    <div class="item-image-container">
                                        <?php 
                                        // Gestion des images avec fallback
                                        $imageSrc = $item['image'] ?? 'assets/img/default_book.jpg';
                                        
                                        // Si c'est une URL externe ou un chemin local
                                        if (filter_var($imageSrc, FILTER_VALIDATE_URL)) {
                                            $finalImageSrc = $imageSrc;
                                        } else {
                                            // Chemin local - s'assurer qu'il est correct
                                            $finalImageSrc = $imageSrc;
                                        }
                                        ?>
                                        
                                        <img src="<?php echo $finalImageSrc; ?>" 
                                             alt="<?php echo htmlspecialchars($item['title']); ?>" 
                                             class="item-image"
                                             onerror="this.onerror=null; this.src='assets/img/default_book.jpg'">
                                    </div>
                                    <div class="item-details">
                                        <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                                        <p>par <?php echo htmlspecialchars($item['author']); ?></p>
                                        <p>Type: <?php echo htmlspecialchars($item['type']); ?></p>
                                    </div>
                                </div>
                                <div class="item-price">
                                    <?php if($item['price'] > 0): ?>
                                        <?php echo number_format($item['price'], 2); ?> DH
                                    <?php else: ?>
                                        Gratuit
                                    <?php endif; ?>
                                </div>
                                <div class="quantity-controls">
                                    <label for="quantity-<?php echo $index; ?>">Quantité:</label>
                                    <input type="number" 
                                           id="quantity-<?php echo $index; ?>"
                                           name="quantities[<?php echo $index; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="1" 
                                           max="10" 
                                           class="quantity-input">
                                </div>
                                <div>
                                    <a href="cart.php?remove=<?php echo $index; ?>" class="remove-btn">
                                        <i class="fas fa-trash"></i>
                                        Supprimer
                                    </a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="cart-summary">
                        <h3 class="summary-title">Résumé de la commande</h3>
                        
                        <div class="summary-row">
                            <span>Sous-total:</span>
                            <span data-subtotal><?php echo number_format($total, 2); ?> DH</span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Frais de livraison:</span>
                            <span>20.00 DH</span>
                        </div>
                        
                        <div class="summary-row">
                            <span>Taxes:</span>
                            <span data-taxes><?php echo number_format($total * 0.1, 2); ?> DH</span>
                        </div>
                        
                        <div class="summary-row summary-total">
                            <span>Total:</span>
                            <span data-total><?php echo number_format($total + 20 + ($total * 0.1), 2); ?> DH</span>
                        </div>

                        <button type="submit" name="update_quantities" class="checkout-btn">
                            <i class="fas fa-sync-alt"></i>
                            Mettre à jour le panier
                        </button>

                        <a href="checkout.php" class="checkout-btn" style="background: var(--primary-color);">
                            <i class="fas fa-credit-card"></i>
                            Procéder au paiement
                        </a>

                        <div class="cart-actions">
                            <a href="books.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left"></i>
                                Continuer les achats
                            </a>
                            <a href="cart.php?clear=true" class="btn btn-danger" onclick="return confirm('Êtes-vous sûr de vouloir vider votre panier ?');">
                                <i class="fas fa-trash"></i>
                                Vider le panier
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script>
        // Menu mobile
        const hamburgerBtn = document.querySelector('.hamburger-btn');
        const mobileMenu = document.querySelector('.mobile-menu');

        if (hamburgerBtn && mobileMenu) {
            hamburgerBtn.addEventListener('click', function() {
                mobileMenu.classList.toggle('active');
                const icon = this.querySelector('i');
                if (mobileMenu.classList.contains('active')) {
                    icon.classList.replace('fa-bars', 'fa-times');
                } else {
                    icon.classList.replace('fa-times', 'fa-bars');
                }
            });
            
            // Fermer le menu en cliquant à l'extérieur
            document.addEventListener('click', function(e) {
                if (!hamburgerBtn.contains(e.target) && !mobileMenu.contains(e.target)) {
                    mobileMenu.classList.remove('active');
                    const icon = hamburgerBtn.querySelector('i');
                    if (icon) {
                        icon.classList.replace('fa-times', 'fa-bars');
                    }
                }
            });
        }

        // Gestion des erreurs d'images
        document.querySelectorAll('.item-image').forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'assets/img/default_book.jpg';
                this.alt = 'Image non disponible';
            });
        });

        // Mise à jour automatique des quantités et du total
        function updateCartTotals() {
            let subtotal = 0;
            
            // Calculer le nouveau sous-total
            document.querySelectorAll('.cart-item').forEach((item, index) => {
                const quantityInput = item.querySelector('.quantity-input');
                const priceElement = item.querySelector('.item-price');
                const quantity = parseInt(quantityInput.value) || 1;
                
                // Extraire le prix du texte
                let priceText = priceElement.textContent.trim();
                let price = 0;
                
                if (priceText !== 'Gratuit') {
                    price = parseFloat(priceText.replace(' DH', '').replace(',', '')) || 0;
                }
                
                subtotal += price * quantity;
            });
            
            // Mettre à jour les totaux
            const deliveryFee = 20.00;
            const taxRate = 0.1;
            const taxes = subtotal * taxRate;
            const total = subtotal + deliveryFee + taxes;
            
            // Mettre à jour l'affichage
            const subtotalElement = document.querySelector('[data-subtotal]');
            const taxesElement = document.querySelector('[data-taxes]');
            const totalElement = document.querySelector('[data-total]');
            
            if (subtotalElement) subtotalElement.textContent = subtotal.toFixed(2) + ' DH';
            if (taxesElement) taxesElement.textContent = taxes.toFixed(2) + ' DH';
            if (totalElement) totalElement.textContent = total.toFixed(2) + ' DH';
        }

        // Écouter les changements de quantité
        document.querySelectorAll('.quantity-input').forEach(input => {
            input.addEventListener('change', function() {
                if (this.value < 1) this.value = 1;
                if (this.value > 10) this.value = 10;
                updateCartTotals();
            });
            
            input.addEventListener('input', updateCartTotals);
        });

        // Initialiser au chargement
        document.addEventListener('DOMContentLoaded', updateCartTotals);

        // Confirmation pour la suppression
        document.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                if (!confirm('Êtes-vous sûr de vouloir supprimer cet article ?')) {
                    e.preventDefault();
                }
            });
        });

        // Animation du navbar au scroll optimisée
        let ticking = false;
        window.addEventListener('scroll', function() {
            if (!ticking) {
                requestAnimationFrame(function() {
                    const navbar = document.querySelector('.navbar');
                    if (window.scrollY > 50) {
                        navbar.classList.add('scrolled');
                    } else {
                        navbar.classList.remove('scrolled');
                    }
                    ticking = false;
                });
                ticking = true;
            }
        });

        // Fermer le menu mobile au redimensionnement
        window.addEventListener('resize', function() {
            if (window.innerWidth > 768 && mobileMenu) {
                mobileMenu.classList.remove('active');
                const icon = hamburgerBtn?.querySelector('i');
                if (icon) {
                    icon.classList.replace('fa-times', 'fa-bars');
                }
            }
        });
    </script>
</body>
</html>