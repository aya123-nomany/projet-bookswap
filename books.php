<?php
define('SITE_URL', 'https://bookswap-platform.great-site.net');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;

require_once 'config.php';
$db = getDBConnection();

try {
    $books_query = "SELECT b.*, u.username as owner_username, u.email as owner_email, u.created_at as owner_since 
                   FROM books b 
                   LEFT JOIN users u ON b.owner_id = u.id 
                   WHERE b.is_available = 1 
                   ORDER BY b.created_at DESC";
    $books_stmt = $db->prepare($books_query);
    $books_stmt->execute();
    $books = $books_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des livres: " . $e->getMessage());
    $books = [];
}

function getBookImage($book) {
  
    if (!empty($book['image'])) {
        $imagePath = $book['image'];
        
        if (strpos($imagePath, 'http') === 0) {
            return $imagePath;
        }
        
        
        if (file_exists($imagePath)) {
            return $imagePath;
        }
        
        if (file_exists('assets/img/' . $imagePath)) {
            return 'assets/img/' . $imagePath;
        }
        
       
        if (file_exists('assets/img/' . basename($imagePath))) {
            return 'assets/img/' . basename($imagePath);
        }
    }
    
    $defaultImages = [
        'literature' => 'assets/img/default-literature.jpg',
        'science' => 'assets/img/default-science.jpg',
        'history' => 'assets/img/default-history.jpg',
        'youth' => 'assets/img/default-youth.jpg'
    ];
    
    $category = $book['category'] ?? 'literature';
    $defaultImage = $defaultImages[$category] ?? 'assets/img/default-book.jpg';
    
    
    if (file_exists($defaultImage)) {
        return $defaultImage;
    }
  
    return 'assets/img/default-book.jpg';
}

function generateColorFromTitle($title) {
    $colors = [
        '#3498db', '#e74c3c', '#2ecc71', '#f39c12', '#9b59b6',
        '#1abc9c', '#d35400', '#c0392b', '#16a085', '#8e44ad'
    ];
    $hash = crc32($title);
    return $colors[abs($hash) % count($colors)];
}

function generateInitials($title) {
    $words = explode(' ', $title);
    $initials = '';
    
    foreach ($words as $word) {
        if (strlen($word) > 0) {
            $initials .= strtoupper($word[0]);
        }
        if (strlen($initials) >= 2) {
            break;
        }
    }
    
    return $initials ?: 'BK';
}

ini_set('display_errors', 0);
ini_set('log_errors', 1);
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catalogue Complet | BookSwap</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #213e5e;
            --secondary-color: #c7581c;
            --accent-color: #f5d9b8;
            --light-color: #f6f9fc;
            --dark-color: #0b2239;
            --text-color: #333;
            --white: #ffffff;
            --shadow: 0 6px 12px rgba(0,0,0,0.08);
            --transition: all 0.3s ease;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: "Poppins", sans-serif;
            background: var(--light-color);
            color: var(--text-color);
            direction: ltr;
            text-align: left;
            line-height: 1.6;
            padding-top: 80px;
        }
        
        h1, h2, h3, h4, h5, h6 {
            margin: 0;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        a {
            text-decoration: none;
            color: inherit;
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .section {
            padding: 80px 0;
        }
        
        .section-title {
            font-size: 36px;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 15px;
            text-align: center;
            position: relative;
        }
        
        .section-title::after {
            content: '';
            display: block;
            width: 80px;
            height: 4px;
            background: var(--secondary-color);
            margin: 15px auto 30px;
            border-radius: 2px;
        }
        
        .section-subtitle {
            font-size: 18px;
            color: #666;
            text-align: center;
            max-width: 700px;
            margin: 0 auto 50px;
        }
        
        /* Navigation */
        .navbar {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            background: var(--white);
            box-shadow: 0 2px 15px rgba(0,0,0,0.1);
            z-index: 1000;
            padding: 15px 0;
            transition: var(--transition);
        }
        
        .navbar.scrolled {
            padding: 10px 0;
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo img {
            height: 40px;
        }
        
        .nav-links {
            display: flex;
            gap: 30px;
        }
        
        .nav-links a {
            font-weight: 500;
            color: var(--dark-color);
            position: relative;
            padding: 5px 0;
            transition: var(--transition);
        }
        
        .nav-links a:hover,
        .nav-links a.active {
            color: var(--secondary-color);
        }
        
        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--secondary-color);
            transition: var(--transition);
        }
        
        .nav-links a:hover::after,
        .nav-links a.active::after {
            width: 100%;
        }
        
        .auth-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
        }
        
        .sign-in, .sign-up {
            padding: 8px 20px;
            border-radius: 30px;
            font-weight: 500;
            transition: var(--transition);
        }
        
        .sign-in {
            color: var(--dark-color);
        }
        
        .sign-up {
            background: var(--secondary-color);
            color: var(--white);
        }
        
        .sign-up:hover {
            background: #a24513;
        }
        
        /* Hero Section Catalogue */
        .catalog-hero {
            background: linear-gradient(135deg, rgba(33, 62, 94, 0.9), rgba(199, 88, 28, 0.8)), url('assets/img/cover1.webp');
            background-size: cover;
            background-position: center;
            color: var(--white);
            padding: 120px 0 60px;
            text-align: center;
        }
        
        .catalog-hero-content {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .catalog-hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--white);
        }
        
        .catalog-hero p {
            font-size: 20px;
            margin-bottom: 30px;
            opacity: 0.9;
        }
        
        /* Filtres et Recherche */
        .filters-section {
            background: var(--white);
            padding: 40px 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .filters-container {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            align-items: center;
            justify-content: space-between;
        }
        
        .search-box {
            flex: 1;
            min-width: 300px;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 30px;
            font-family: "Poppins", sans-serif;
            font-size: 16px;
            transition: var(--transition);
        }
        
        .search-box input:focus {
            border-color: var(--secondary-color);
            outline: none;
        }
        
        .filter-group {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .filter-select {
            padding: 12px 20px;
            border: 2px solid #e0e0e0;
            border-radius: 30px;
            font-family: "Poppins", sans-serif;
            font-size: 14px;
            background: var(--white);
            cursor: pointer;
            transition: var(--transition);
        }
        
        .filter-select:focus {
            border-color: var(--secondary-color);
            outline: none;
        }
        
        .stats-info {
            text-align: center;
            margin: 20px 0;
            color: #666;
            font-weight: 500;
        }
        
        /* Grille de livres */
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 30px;
            padding: 40px 0;
        }
        
        .book-card {
            background: var(--white);
            border-radius: 12px;
            box-shadow: var(--shadow);
            padding: 20px;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }
        
        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .book-img {
            position: relative;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 15px;
            height: 250px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .book-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 8px;
            transition: var(--transition);
        }
        
        .book-card:hover .book-img img {
            transform: scale(1.05);
        }
        
        /* Placeholder pour les images manquantes */
        .book-placeholder {
            width: 100%;
            height: 100%;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            border-radius: 8px;
        }
        
        .placeholder-initials {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .placeholder-text {
            font-size: 0.8rem;
            opacity: 0.9;
        }
        
        .book-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: var(--secondary-color);
            color: var(--white);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 50px;
            z-index: 2;
        }
        
        .type-badge {
            position: absolute;
            top: 10px;
            left: 10px;
            background: var(--primary-color);
            color: var(--white);
            font-size: 12px;
            font-weight: 700;
            padding: 4px 8px;
            border-radius: 4px;
            z-index: 2;
        }
        
        .stars {
            color: #ffc107;
            margin: 8px 0;
            font-size: 14px;
        }
        
        .book-title {
            font-size: 16px;
            font-weight: 600;
            color: var(--dark-color);
            margin: 5px 0;
            height: 45px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .author {
            font-size: 14px;
            color: #666;
            margin-bottom: 10px;
        }
        
        .book-description {
            font-size: 14px;
            color: #777;
            margin-bottom: 15px;
            line-height: 1.4;
            height: 40px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .price {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 15px;
        }
        
        .current-price {
            color: #d64a2a;
            font-size: 20px;
            font-weight: 700;
        }
        
        .original-price {
            color: #999;
            font-size: 16px;
            text-decoration: line-through;
        }
        
        .book-actions {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }
        
        .btn-action {
            flex: 1;
            padding: 10px;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            text-align: center;
            font-size: 14px;
        }
        
        .btn-cart {
            background: var(--primary-color);
            color: var(--white);
        }
        
        .btn-cart:hover {
            background: #1a2f4a;
        }
        
        .btn-contact {
            background: var(--secondary-color);
            color: var(--white);
        }
        
        .btn-contact:hover {
            background: #a24513;
        }
        
        .btn-login {
            background: #666;
            color: var(--white);
        }
        
        .btn-login:hover {
            background: #555;
        }
        
        .btn-details {
            background: #27ae60;
            color: var(--white);
        }
        
        .btn-details:hover {
            background: #219653;
        }
        
        .no-books {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }
        
        .no-books i {
            font-size: 64px;
            margin-bottom: 20px;
            color: #ccc;
        }
        
        .no-books h3 {
            font-size: 24px;
            margin-bottom: 10px;
            color: #666;
        }
        
        /* Modal pour les détails du livre */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 2000;
            backdrop-filter: blur(5px);
        }
        
        .modal-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: white;
            border-radius: 15px;
            max-width: 800px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.3);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 2rem 2rem 1rem;
            border-bottom: 1px solid #eee;
        }
        
        .modal-title {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--dark-color);
        }
        
        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
            transition: var(--transition);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .close-modal:hover {
            background: #f5f5f5;
            color: var(--dark-color);
        }
        
        .modal-body {
            padding: 2rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }
        
        .modal-book-image {
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            height: 300px;
            background: #f8f9fa;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .modal-book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .modal-book-details h3 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }
        
        .modal-book-info {
            margin-bottom: 1.5rem;
        }
        
        .modal-book-info p {
            margin-bottom: 0.5rem;
            color: #666;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .modal-book-info strong {
            color: var(--dark-color);
            min-width: 120px;
            display: inline-block;
        }
        
        .owner-info {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 10px;
            margin: 1.5rem 0;
            border-left: 4px solid var(--secondary-color);
        }
        
        .owner-info h4 {
            color: var(--primary-color);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .owner-details p {
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .modal-book-description {
            line-height: 1.6;
            color: #555;
            margin-bottom: 2rem;
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .modal-actions .btn-action {
            flex: 1;
            min-width: 120px;
        }
        
        /* Footer */
        .footer {
            background: #34495e;
            backdrop-filter: blur(6px);
            color: #f0f0f0;
            padding: 60px 0 20px;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            border-top: 1px solid rgba(255,255,255,0.05);
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            justify-content: space-between;
            margin-bottom: 40px;
        }
        
        .footer-column {
            flex: 1;
            min-width: 200px;
        }
        
        .footer-column h3 {
            margin-bottom: 16px;
            font-size: 22px;
            letter-spacing: 1px;
            color: #fff;
        }
        
        .footer-column h4 {
            margin-bottom: 16px;
            font-size: 18px;
            color: #fff;
        }
        
        .footer-column p {
            font-size: 14px;
            line-height: 1.6;
            color: #dcdcdc;
        }
        
        .footer-links {
            list-style: none;
            padding: 0;
        }
        
        .footer-links li {
            margin-bottom: 8px;
        }
        
        .footer-links a {
            color: #dcdcdc;
            text-decoration: none;
            transition: color .2s;
        }
        
        .footer-links a:hover {
            color: var(--secondary-color);
        }
        
        .social-links {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }
        
        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transition: var(--transition);
            color: #ffffff;
            font-size: 18px;
        }
        
        .social-links a:hover {
            background: var(--secondary-color);
            transform: translateY(-3px);
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 12px;
            color: #999;
        }
        
        /* Back-to-top */
        #backTop {
            position: fixed;
            bottom: 24px;
            right: 24px;
            width: 44px;
            height: 44px;
            background: var(--secondary-color);
            color: var(--white);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0,0,0,.15);
            transition: var(--transition);
            z-index: 999;
            cursor: pointer;
            opacity: 0;
            visibility: hidden;
        }
        
        #backTop.show {
            opacity: 1;
            visibility: visible;
        }
        
        #backTop:hover {
            background: #a24513;
            transform: translateY(-3px);
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }
            
            .nav-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .nav-links {
                gap: 20px;
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .catalog-hero {
                padding: 100px 0 40px;
            }
            
            .catalog-hero h1 {
                font-size: 36px;
            }
            
            .catalog-hero p {
                font-size: 18px;
            }
            
            .filters-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .search-box {
                min-width: 100%;
            }
            
            .filter-group {
                justify-content: center;
            }
            
            .books-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 20px;
            }
            
            .modal-body {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            
            .modal-book-image {
                height: 250px;
            }
        }
        
        @media (max-width: 480px) {
            .books-grid {
                grid-template-columns: 1fr;
            }
            
            .book-actions {
                flex-direction: column;
            }
            
            .modal-content {
                width: 95%;
                max-height: 95vh;
            }
            
            .modal-header {
                padding: 1.5rem 1rem 1rem;
            }
            
            .modal-body {
                padding: 1rem;
            }
            
            .modal-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="container nav-container">
            <div class="logo">
                <img src="assets/img/logo.png" alt="BookSwap Logo">
            </div>

            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php" class="active">Catalogue</a>
                <a href="messages.php">Messages</a>
                <?php if($isLoggedIn): ?>
                    <a href="profile.php">Profil</a>
                <?php endif; ?>
            </div>

            <div class="auth-buttons">
                <?php if($isLoggedIn): ?>
                    <span>Bienvenue, <?php echo htmlspecialchars($username); ?></span>
                    <?php if($isAdmin): ?>
                        <a href="admin.php" class="sign-in">Admin</a>
                    <?php endif; ?>
                    <a href="login.php?action=logout" class="sign-up">Déconnexion</a>
                <?php else: ?>
                    <a href="login.php" class="sign-in">Connexion</a>
                    <a href="login.php?action=register" class="sign-up">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <section class="catalog-hero">
        <div class="container catalog-hero-content">
            <h1>Notre Catalogue Complet</h1>
            <p>Découvrez tous les livres disponibles partagés par notre communauté étudiante</p>
        </div>
    </section>

    <section class="filters-section">
        <div class="container">
            <div class="filters-container">
                <div class="search-box">
                    <input type="text" id="searchInput" placeholder="Rechercher un livre, auteur, catégorie...">
                </div>
                
                <div class="filter-group">
                    <select class="filter-select" id="categoryFilter">
                        <option value="all">Toutes les catégories</option>
                        <option value="literature">Littérature</option>
                        <option value="science">Sciences</option>
                        <option value="history">Histoire</option>
                        <option value="youth">Jeunesse</option>
                    </select>
                    
                    <select class="filter-select" id="typeFilter">
                        <option value="all">Tous les types</option>
                        <option value="vente">À vendre</option>
                        <option value="prêt">Prêt</option>
                        <option value="échange">Échange</option>
                        <option value="don">Don</option>
                    </select>
                    
                    <select class="filter-select" id="sortFilter">
                        <option value="newest">Plus récents</option>
                        <option value="oldest">Plus anciens</option>
                        <option value="price-low">Prix croissant</option>
                        <option value="price-high">Prix décroissant</option>
                    </select>
                </div>
            </div>
            
            <div class="stats-info">
                <span id="booksCount"><?php echo count($books); ?> livres disponibles</span>
            </div>
        </div>
    </section>
    <section class="section">
        <div class="container">
            <!-- Message connexion requise pour utilisateurs non connectés -->
            <?php if(!$isLoggedIn): ?>
                <div style="background: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 8px; margin: 20px 0; text-align: center;">
                    <i class="fas fa-info-circle"></i>
                    Vous devez être <a href="login.php" style="color: var(--primary-color); font-weight: 600;">connecté</a> pour pouvoir acheter, échanger ou demander un prêt de livre.
                </div>
            <?php endif; ?>

            <div class="books-grid" id="booksGrid">
                <?php if(count($books) > 0): ?>
                    <?php foreach($books as $book): ?>
                        <?php
                        $bookImage = getBookImage($book);
                        $initials = generateInitials($book['title']);
                        $color = generateColorFromTitle($book['title']);
                        ?>
                        <div class="book-card" 
                             data-category="<?php echo htmlspecialchars($book['category']); ?>" 
                             data-type="<?php echo htmlspecialchars($book['type']); ?>" 
                             data-price="<?php echo htmlspecialchars($book['price'] ?? 0); ?>" 
                             data-date="<?php echo htmlspecialchars($book['created_at']); ?>">
                            
                            <?php if($book['type'] === 'vente' && isset($book['price']) && $book['price'] > 50): ?>
                                <div class="book-badge">Bestseller</div>
                            <?php elseif($book['type'] === 'prêt'): ?>
                                <div class="book-badge">Populaire</div>
                            <?php elseif($book['type'] === 'échange'): ?>
                                <div class="book-badge">Nouveau</div>
                            <?php endif; ?>
                            
                            <div class="type-badge"><?php echo htmlspecialchars($book['type']); ?></div>
                            
                            <div class="book-img">
                                <img src="<?php echo htmlspecialchars($bookImage); ?>" 
                                     alt="<?php echo htmlspecialchars($book['title']); ?>"
                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="book-placeholder" style="background: <?php echo $color; ?>; display: none;">
                                    <div class="placeholder-initials"><?php echo $initials; ?></div>
                                    <div class="placeholder-text"><?php echo htmlspecialchars($book['title']); ?></div>
                                </div>
                            </div>
                            
                            <div class="stars">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star-half-alt"></i>
                                <span>(<?php echo rand(5, 50); ?>)</span>
                            </div>
                            
                            <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                            <p class="author"><?php echo htmlspecialchars($book['author']); ?></p>
                            
                            <p class="book-description">
                                <?php 
                                $description = !empty($book['description']) ? $book['description'] : 'Un livre intéressant qui mérite d\'être découvert.';
                                echo htmlspecialchars(substr($description, 0, 100) . '...'); 
                                ?>
                            </p>
                            
                            <div class="price">
                                <span class="current-price">
                                    <?php 
                                    if($book['type'] === 'vente' && !empty($book['price'])) {
                                        echo htmlspecialchars($book['price']) . ' DH';
                                    } elseif($book['type'] === 'prêt') {
                                        echo 'Gratuit';
                                    } elseif($book['type'] === 'échange') {
                                        echo 'Échange';
                                    } elseif($book['type'] === 'don') {
                                        echo 'Don';
                                    } else {
                                        echo 'Gratuit';
                                    }
                                    ?>
                                </span>
                            </div>
                            
                            <div class="book-actions">
                                <button class="btn-action btn-details" onclick="showBookDetails(<?php echo htmlspecialchars(json_encode($book)); ?>)">
                                    <i class="fas fa-info-circle"></i> Détails
                                </button>
                                
                                <?php if($isLoggedIn): ?>
                                    <?php if($book['type'] === 'vente'): ?>
                                        <form method="POST" action="cart.php" style="flex: 1;">
                                            <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                            <input type="hidden" name="book_title" value="<?php echo htmlspecialchars($book['title']); ?>">
                                            <input type="hidden" name="book_author" value="<?php echo htmlspecialchars($book['author']); ?>">
                                            <input type="hidden" name="book_price" value="<?php echo htmlspecialchars($book['price']); ?>">
                                            <input type="hidden" name="book_type" value="<?php echo htmlspecialchars($book['type']); ?>">
                                            <input type="hidden" name="book_image" value="<?php echo htmlspecialchars($bookImage); ?>">
                                            <button type="submit" name="add_to_cart" class="btn-action btn-cart">
                                                <i class="fas fa-shopping-cart"></i> Panier
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <a href="messages.php?user_id=<?php echo $book['owner_id']; ?>" class="btn-action btn-contact">
                                            <i class="fas fa-envelope"></i> Contacter
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="login.php" class="btn-action btn-login">
                                        <i class="fas fa-sign-in-alt"></i> Se connecter
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-books">
                        <i class="fas fa-book-open"></i>
                        <h3>Aucun livre disponible pour le moment</h3>
                        <p>Revenez plus tard pour découvrir de nouveaux livres partagés par notre communauté.</p>
                        <a href="index.php" style="display: inline-block; margin-top: 20px; padding: 12px 30px; background: var(--secondary-color); color: white; border-radius: 30px; text-decoration: none;">
                            Retour à l'accueil
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <div class="modal" id="bookModal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title" id="modalBookTitle">Détails du Livre</h2>
                <button class="close-modal" id="closeModal">&times;</button>
            </div>
            <div class="modal-body" id="modalBody">
            </div>
        </div>
    </div>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-column">
                    <h3>BookSwap</h3>
                    <p>
                        La plateforme étudiante pour partager, découvrir et redonner vie aux livres.
                        Ensemble, cultivons la lecture sans contraintes.
                    </p>
                </div>

                <div class="footer-column">
                    <h4>Navigation</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Accueil</a></li>
                        <li><a href="about.php">À propos</a></li>
                        <li><a href="books.php">Catalogue</a></li>
                        <li><a href="messages.php">Messages</a></li>
                    </ul>
                </div>

                <div class="footer-column">
                    <h4>Moyens de paiement</h4>
                    <div style="display:flex; gap:12px; align-items:center; margin-bottom: 15px; justify-content: center;">
                        <img src="https://www.workker.fr/img/cms/logo-stripe%20(1).png" alt="Stripe" style="height:35px; opacity:0.9;">
                    </div>
                    <p style="font-size:12px; color:#999;">Paiement sécurisé & crypté SSL 256-bit</p>
                </div>

                <div class="footer-column">
                    <h4>Suivez-nous</h4>
                    <div class="social-links">
                        <a href="#" aria-label="Facebook"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fa-brands fa-twitter"></i></a>
                        <a href="#" aria-label="LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
                    </div>
                    <ul class="footer-links" style="font-size:12px;">
                        <li><a href="/terms.php">Conditions d'utilisation</a></li>
                        <li><a href="/privacy.php">Politique de confidentialité</a></li>
                        <li><a href="/cookies.php">Gestion des cookies</a></li>
                    </ul>
                </div>
            </div>

            <div class="footer-bottom">
                © <?php echo date('Y'); ?> BookSwap . Tous droits réservés.
            </div>
        </div>
    </footer>

    <div id="backTop">
        <i class="fas fa-arrow-up"></i>
    </div>

    <script>
        function showBookDetails(book) {
            const modal = document.getElementById('bookModal');
            const modalBody = document.getElementById('modalBody');
            const modalTitle = document.getElementById('modalBookTitle');
            
            const imagePath = book.image && book.image !== '' ? 
                (book.image.startsWith('http') ? book.image : 
                (book.image.includes('assets/') ? book.image : 'assets/img/' + book.image)) : 
                'assets/img/default-book.jpg';
            
          
            const initials = book.title ? book.title.split(' ').map(word => word[0]).join('').substring(0, 2).toUpperCase() : 'BK';
            const color = generateColorFromTitle(book.title);
            
          
            const bookDate = new Date(book.created_at).toLocaleDateString('fr-FR');
            const ownerSince = book.owner_since ? new Date(book.owner_since).toLocaleDateString('fr-FR') : 'Non spécifié';
            
            
            modalBody.innerHTML = `
                <div class="modal-book-image">
                    <img src="${imagePath}" alt="${book.title}" onerror="this.style.display='none'; showModalPlaceholder(this, '${initials}', '${book.title}', '${color}');">
                    <div id="modalPlaceholder" style="display: none; width: 100%; height: 100%; background: ${color}; border-radius: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center; color: white; font-weight: bold;">
                        <div style="font-size: 3rem; margin-bottom: 1rem;">${initials}</div>
                        <div style="font-size: 1rem; opacity: 0.9; text-align: center; padding: 0 1rem;">${book.title}</div>
                    </div>
                </div>
                <div class="modal-book-details">
                    <h3>${book.title}</h3>
                    <div class="modal-book-info">
                        <p><strong><i class="fas fa-user"></i> Auteur:</strong> ${book.author}</p>
                        <p><strong><i class="fas fa-tag"></i> Catégorie:</strong> ${book.category || 'Non spécifiée'}</p>
                        <p><strong><i class="fas fa-exchange-alt"></i> Type:</strong> ${book.type}</p>
                        <p><strong><i class="fas fa-money-bill-wave"></i> Prix:</strong> 
                            ${book.type === 'vente' && book.price ? book.price + ' DH' : 
                              book.type === 'prêt' ? 'Gratuit (Prêt)' :
                              book.type === 'échange' ? 'Échange' : 'Don'}
                        </p>
                        <p><strong><i class="fas fa-calendar"></i> Date d'ajout:</strong> ${bookDate}</p>
                        <p><strong><i class="fas fa-barcode"></i> ISBN:</strong> ${book.isbn || 'Non spécifié'}</p>
                        <p><strong><i class="fas fa-language"></i> Langue:</strong> ${book.language || 'Français'}</p>
                        <p><strong><i class="fas fa-layer-group"></i> État:</strong> ${book.condition || 'Bon état'}</p>
                    </div>
                    
                    <div class="owner-info">
                        <h4><i class="fas fa-user-circle"></i> Informations du propriétaire</h4>
                        <div class="owner-details">
                            <p><strong><i class="fas fa-user"></i> Nom d'utilisateur:</strong> ${book.owner_username || 'Utilisateur BookSwap'}</p>
                            <p><strong><i class="fas fa-envelope"></i> Email:</strong> ${book.owner_email || 'Non disponible'}</p>
                            <p><strong><i class="fas fa-calendar-plus"></i> Membre depuis:</strong> ${ownerSince}</p>
                        </div>
                    </div>
                    
                    <div class="modal-book-description">
                        <h4><i class="fas fa-align-left"></i> Description</h4>
                        <p>${book.description || 'Aucune description disponible pour ce livre.'}</p>
                    </div>
                    
                    <div class="modal-actions">
                        ${<?php echo $isLoggedIn ? 'true' : 'false'; ?> ? 
                            (book.type === 'vente' ? 
                                `<form method="POST" action="cart.php" style="flex: 1;">
                                    <input type="hidden" name="book_id" value="${book.id}">
                                    <input type="hidden" name="book_title" value="${book.title}">
                                    <input type="hidden" name="book_author" value="${book.author}">
                                    <input type="hidden" name="book_price" value="${book.price}">
                                    <input type="hidden" name="book_type" value="${book.type}">
                                    <input type="hidden" name="book_image" value="${book.image}">
                                    <button type="submit" name="add_to_cart" class="btn-action btn-cart">
                                        <i class="fas fa-shopping-cart"></i> Ajouter au panier
                                    </button>
                                </form>` : 
                                `<a href="messages.php?user_id=${book.owner_id}" class="btn-action btn-contact">
                                    <i class="fas fa-envelope"></i> Contacter le propriétaire
                                </a>`
                            ) : 
                            `<a href="login.php" class="btn-action btn-login">
                                <i class="fas fa-sign-in-alt"></i> Se connecter pour agir
                            </a>`
                        }
                        <button class="btn-action btn-details" onclick="closeBookModal()">
                            <i class="fas fa-times"></i> Fermer
                        </button>
                    </div>
                </div>
            `;
            
            modalTitle.textContent = book.title;
            modal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        }

        function showModalPlaceholder(imgElement, initials, title, color) {
            const placeholder = document.getElementById('modalPlaceholder');
            if (placeholder) {
                placeholder.style.display = 'flex';
            }
        }

       
        function generateColorFromTitle(title) {
            const colors = [
                '#3498db', '#e74c3c', '#2ecc71', '#f39c12', '#9b59b6',
                '#1abc9c', '#d35400', '#c0392b', '#16a085', '#8e44ad'
            ];
            let hash = 0;
            for (let i = 0; i < title.length; i++) {
                hash = title.charCodeAt(i) + ((hash << 5) - hash);
            }
            return colors[Math.abs(hash) % colors.length];
        }

       
        function closeBookModal() {
            const modal = document.getElementById('bookModal');
            modal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }

        
        document.getElementById('bookModal').addEventListener('click', function(event) {
            if (event.target === this) {
                closeBookModal();
            }
        });

       
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeBookModal();
            }
        });

     
    </script>
</body>
</html>