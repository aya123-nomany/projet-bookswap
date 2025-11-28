<?php
// Configuration de base
define('SITE_URL', 'https://bookswap-platform.great-site.net');

// Démarrer la session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Variables d'authentification simulées
$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;

// Initialiser le panier s'il n'existe pas
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Traitement de l'ajout au panier
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    if (!$isLoggedIn) {
        header('Location: login.php');
        exit;
    }
    
    $book_id = $_POST['book_id'];
    $book_title = $_POST['book_title'];
    $book_price = floatval($_POST['book_price']);
    $book_type = $_POST['book_type'];
    $book_image = $_POST['book_image'];
    
    // Vérifier si le livre est déjà dans le panier
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['id'] == $book_id) {
            $item['quantity'] += 1;
            $found = true;
            break;
        }
    }
    
    // Si non trouvé, ajouter un nouvel élément
    if (!$found) {
        $_SESSION['cart'][] = [
            'id' => $book_id,
            'title' => $book_title,
            'price' => $book_price,
            'type' => $book_type,
            'image' => $book_image,
            'quantity' => 1
        ];
    }
    
    header('Location: cart.php?added=true');
    exit;
}

// Compter les articles du panier
$cart_count = count($_SESSION['cart']);

// Désactiver l'affichage des erreurs en production
ini_set('display_errors', 0);
ini_set('log_errors', 1);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>BookSwap | Échange de livres entre étudiants</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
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
            padding-top: 80px; /* Compensation pour navbar fixe */
        }

        /* NAVIGATION TRANSPARENTE */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            background: rgba(15, 23, 42, 0.3) !important;
            backdrop-filter: blur(15px);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            transition: var(--transition);
            height: 80px;
        }

        .navbar.scrolled {
            background: rgba(44, 62, 80, 0.98) !important;
            backdrop-filter: blur(10px);
            height: 70px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .logo img {
            height: 40px;
            width: auto;
        }

        /* NAVIGATION DESKTOP */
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
            position: relative;
            font-size: 0.95rem;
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

        /* MENU BURGER MOBILE */
        .menu-toggle {
            display: none;
            flex-direction: column;
            cursor: pointer;
            gap: 4px;
            background: none;
            border: none;
            padding: 5px;
        }

        .menu-toggle span {
            width: 25px;
            height: 3px;
            background: white;
            transition: var(--transition);
            border-radius: 2px;
        }

        /* MENU MOBILE */
        .mobile-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: rgba(44, 62, 80, 0.98);
            backdrop-filter: blur(15px);
            flex-direction: column;
            padding: 1rem 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 1001;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }

        .mobile-menu.active {
            display: flex;
        }

        .mobile-menu a,
        .mobile-menu span {
            color: white;
            text-decoration: none;
            padding: 1rem 5%;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            transition: var(--transition);
            display: block;
        }

        .mobile-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--secondary-color);
        }

        .mobile-menu .auth-section {
            padding: 1rem 5%;
            border-top: 1px solid rgba(255,255,255,0.2);
            margin-top: 0.5rem;
        }

        .mobile-auth-buttons {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .mobile-auth-buttons .sign-in,
        .mobile-auth-buttons .sign-up {
            width: 100%;
            text-align: center;
            margin: 0.2rem 0;
        }

        /* HEADER HERO */
        .hero {
            position: relative;
            height: 100vh;
            min-height: 700px;
            overflow: hidden;
            margin-top: -80px; /* Compensation pour navbar fixe */
        }

        .hero-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: 1;
        }

        .overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(
                to bottom,
                rgba(15, 23, 42, 0.8) 0%,
                rgba(15, 23, 42, 0.6) 50%,
                rgba(15, 23, 42, 0.9) 100%
            );
            z-index: 2;
            display: flex;
            flex-direction: column;
        }

        /* HERO CONTENT */
        .hero-content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            color: white;
            padding: 0 5%;
            z-index: 3;
            position: relative;
        }

        .hero-content h1 {
            font-size: 4.5rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 10px rgba(0,0,0,0.5);
        }

        .hero-content p {
            font-size: 1.5rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            max-width: 600px;
        }

        /* CARTES HEADER CORRIGÉES - VISIBLES */
        .cardsheader {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 2rem;
            padding: 0 5% 5%;
            z-index: 10; /* Z-index augmenté */
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
        }

        .cardheader {
            background: rgba(255, 255, 255, 0.15); /* Plus visible */
            border-radius: 20px;
            padding: 2rem;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            transition: var(--transition);
            cursor: pointer;
            box-shadow: 0 8px 25px rgba(0,0,0,0.3); /* Ombre plus prononcée */
            backdrop-filter: blur(15px); /* Effet de flou augmenté */
            border: 1px solid rgba(255, 255, 255, 0.3); /* Bordure plus visible */
            position: relative;
            z-index: 11;
        }

        .cardheader:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.4);
            background: rgba(255, 255, 255, 0.25); /* Plus visible au hover */
            border-color: rgba(255, 255, 255, 0.5);
        }

        .card-icon {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
            color: white;
        }

        .economisez .card-icon { background: var(--primary-color); }
        .partagez .card-icon { background: #27ae60; }
        .echangez .card-icon { background: #9b59b6; }

        .card-content {
            flex: 1;
        }

        .card-title {
            font-size: 1.4rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: white;
        }

        .card-text {
            color: rgba(255, 255, 255, 0.9);
            line-height: 1.5;
        }

        .card-arrow {
            color: var(--secondary-color);
            font-size: 1.2rem;
            transition: var(--transition);
        }

        .cardheader:hover .card-arrow {
            transform: translateX(5px);
        }

        /* SECTIONS PRINCIPALES */
        .about-section, .books-catalog, .stats-section, .categories-section {
            padding: 100px 5%;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .section-header {
            text-align: center;
            margin-bottom: 60px;
        }

        .section-title {
            font-size: 3rem;
            font-weight: 800;
            color: var(--dark-color);
            margin-bottom: 1rem;
            position: relative;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            border-radius: 2px;
        }

        .section-subtitle {
            font-size: 1.3rem;
            color: #666;
            max-width: 600px;
            margin: 0 auto;
        }

        /* À PROPOS */
        .about-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4rem;
            align-items: center;
        }

        .about-text h2 {
            font-size: 2.5rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
        }

        .about-text p {
            margin-bottom: 1.5rem;
            font-size: 1.1rem;
            line-height: 1.7;
        }

        .highlight {
            color: var(--primary-color);
            font-weight: 700;
        }

        .btn-learn-more {
            display: inline-block;
            padding: 1rem 2rem;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: var(--transition);
        }

        .btn-learn-more:hover {
            background: #0d5a9d;
            transform: translateY(-2px);
        }

        .about-media {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .about-media img {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-radius: 10px;
            transition: var(--transition);
        }

        .about-media img:hover {
            transform: scale(1.05);
        }

        /* SECTION CATALOGUE */
        .books-catalog {
            background: var(--white);
        }

        .filters-bar {
            background: var(--white);
            padding: 2rem;
            border-radius: 15px;
            box-shadow: var(--shadow);
            margin-bottom: 2rem;
        }

        .filters-group {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 2rem;
            margin-bottom: 1.5rem;
        }

        .filter-category, .filter-type, .filter-sort {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .filters-group h4 {
            color: var(--dark-color);
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .category-filters, .type-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .filter-btn {
            background: var(--light-color);
            border: 2px solid transparent;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-size: 0.9rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            color: var(--text-color);
        }

        .filter-btn:hover {
            background: var(--accent-color);
            border-color: var(--secondary-color);
        }

        .filter-btn.active {
            background: var(--secondary-color);
            color: var(--white);
            border-color: var(--secondary-color);
        }

        .sort-select {
            padding: 0.8rem;
            border: 2px solid var(--light-color);
            border-radius: 8px;
            font-size: 1rem;
            background: var(--white);
            color: var(--text-color);
            cursor: pointer;
            transition: var(--transition);
        }

        .sort-select:focus {
            outline: none;
            border-color: var(--secondary-color);
        }

        .search-box {
            margin-top: 1rem;
        }

        .search-input {
            display: flex;
            align-items: center;
            background: var(--white);
            border: 2px solid var(--light-color);
            border-radius: 50px;
            padding: 0.5rem 1rem;
            transition: var(--transition);
        }

        .search-input:focus-within {
            border-color: var(--secondary-color);
        }

        .search-input i {
            color: #666;
            margin-right: 0.5rem;
        }

        .search-input input {
            flex: 1;
            border: none;
            outline: none;
            font-size: 1rem;
            padding: 0.5rem;
            background: transparent;
        }

        .search-btn {
            background: var(--secondary-color);
            color: var(--white);
            border: none;
            padding: 0.5rem 1.5rem;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .search-btn:hover {
            background: #a24513;
        }

        .filter-stats {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
            margin-bottom: 2rem;
        }

        .filter-stats span {
            font-weight: 600;
            color: var(--dark-color);
        }

        .clear-filters {
            background: transparent;
            border: 1px solid #e74c3c;
            color: #e74c3c;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            transition: var(--transition);
        }

        .clear-filters:hover {
            background: #e74c3c;
            color: var(--white);
        }

        /* GRILLE DE LIVRES */
        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
        }

        .book-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
            overflow: hidden;
            transition: all 0.4s ease;
            position: relative;
            border: 1px solid #e2e8f0;
        }

        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 30px 60px rgba(15, 23, 42, 0.15);
            border-color: var(--primary-color);
        }

        .book-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            z-index: 2;
        }

        .book-badge.bestseller {
            background: linear-gradient(135deg, #fbbf24, #f59e0b);
            color: #000;
        }

        .book-badge.discount {
            background: linear-gradient(135deg, #ef4444, #dc2626);
            color: white;
        }

        .book-badge.new {
            background: linear-gradient(135deg, #10b981, #059669);
            color: white;
        }

        .book-badge.trending {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
            color: white;
        }

        .book-image {
            position: relative;
            height: 250px;
            overflow: hidden;
        }

        .book-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.4s ease;
        }

        .book-card:hover .book-image img {
            transform: scale(1.1);
        }

        .book-overlay {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(15, 23, 42, 0.9);
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .book-card:hover .book-overlay {
            opacity: 1;
        }

        .quick-view-btn {
            background: white;
            color: var(--dark-color);
            border: none;
            padding: 12px 20px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .quick-view-btn:hover {
            background: var(--primary-color);
            color: white;
            transform: scale(1.05);
        }

        .book-content {
            padding: 25px;
        }

        .book-header {
            margin-bottom: 15px;
        }

        .book-title {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 5px;
            line-height: 1.3;
        }

        .book-author {
            color: #64748b;
            font-size: 0.95rem;
        }

        .book-rating {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }

        .stars {
            display: flex;
            gap: 2px;
        }

        .stars i {
            color: #fbbf24;
            font-size: 0.9rem;
        }

        .rating-count {
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .book-description {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.5;
            margin-bottom: 20px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .book-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .price-section {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .current-price {
            font-size: 1.5rem;
            font-weight: 700;
            color: #059669;
        }

        .original-price {
            font-size: 1rem;
            color: #94a3b8;
            text-decoration: line-through;
        }

        .book-type {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            margin-left: 0.5rem;
        }

        .book-type.prêt {
            background: #3498db;
            color: white;
        }

        .book-type.échange {
            background: #9b59b6;
            color: white;
        }

        .add-to-cart-btn, .request-loan-btn, .exchange-btn {
            width: 100%;
            background: var(--primary-color);
            color: var(--white);
            border: none;
            padding: 0.8rem;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .add-to-cart-btn:hover, .request-loan-btn:hover {
            background: #1a2f4a;
            transform: translateY(-2px);
        }

        .exchange-btn {
            background: #9b59b6;
        }

        .exchange-btn:hover {
            background: #8e44ad;
            transform: translateY(-2px);
        }

        /* SECTION STATISTIQUES */
        .stats-section {
            background: var(--white);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 30px;
            margin-bottom: 60px;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(15, 23, 42, 0.15);
            border-color: var(--primary-color);
        }

        .stat-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .stat-content {
            color: var(--dark-color);
        }

        .stat-number {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 10px;
            color: var(--dark-color);
        }

        .stat-label {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: #475569;
        }

        .stat-trend {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            font-size: 0.9rem;
            color: #059669;
        }

        /* SECTION CATÉGORIES */
        .categories-section {
            background: var(--light-color);
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin-top: 50px;
        }

        .category-card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }

        .category-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }

        .category-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .category-name {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 15px;
        }

        .category-stats {
            margin-bottom: 20px;
        }

        .category-percentage {
            font-size: 2.5rem;
            font-weight: 800;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .category-label {
            color: #64748b;
            font-size: 0.9rem;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-color), var(--accent-color));
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        /* MESSAGE CONNEXION REQUISE */
        .login-required {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 15px;
            border-radius: 8px;
            margin: 10px 0;
            text-align: center;
            font-weight: 500;
        }

        .login-required a {
            color: var(--primary-color);
            font-weight: 600;
            text-decoration: none;
        }

        .login-required a:hover {
            text-decoration: underline;
        }

        /* FOOTER */
        footer {
            background: var(--dark-color);
            color: white;
            padding: 50px 5% 30px;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            flex-wrap: wrap;
            gap: 40px;
            justify-content: space-between;
        }

        .footer-section {
            flex: 1 1 250px;
        }

        .footer-section h3 {
            margin-bottom: 16px;
            font-size: 1.3rem;
            color: #fff;
        }

        .footer-section h4 {
            margin-bottom: 16px;
            font-size: 1.1rem;
            color: #fff;
        }

        .footer-section p {
            font-size: 0.9rem;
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
            transition: var(--transition);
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
            color: #ffffff;
            font-size: 1.1rem;
            transition: var(--transition);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255, 255, 255, 0.1);
        }

        .social-links a:hover {
            color: var(--secondary-color);
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-2px);
        }

        .footer-bottom {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid rgba(255,255,255,0.1);
            font-size: 0.8rem;
            color: #999;
        }

        /* BOUTON RETOUR EN HAUT */
        .back-to-top {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 45px;
            height: 45px;
            background: var(--secondary-color);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            transition: var(--transition);
            z-index: 999;
            opacity: 0;
            visibility: hidden;
            border: none;
            cursor: pointer;
        }

        .back-to-top.show {
            opacity: 1;
            visibility: visible;
        }

        .back-to-top:hover {
            background: #e6831a;
            transform: translateY(-2px);
        }

        /* RESPONSIVE DESIGN - 7 BREAKPOINTS */
        /* Grands écrans (Desktop) */
        @media (max-width: 1920px) {
            .container {
                max-width: 1400px;
            }
            
            .hero-content h1 {
                font-size: 4rem;
            }
            
            .cardsheader {
                grid-template-columns: repeat(3, 1fr);
                max-width: 1200px;
            }
        }

        /* Écrans larges (Laptop L) */
        @media (max-width: 1440px) {
            .container {
                max-width: 1200px;
            }
            
            .hero-content h1 {
                font-size: 3.5rem;
            }
            
            .cardsheader {
                grid-template-columns: repeat(3, 1fr);
                gap: 1.5rem;
                max-width: 1000px;
            }
            
            .section-title {
                font-size: 2.8rem;
            }
        }

        /* Écrans moyens (Laptop) */
        @media (max-width: 1200px) {
            .container {
                max-width: 1000px;
                padding: 0 15px;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .nav-links a {
                font-size: 0.9rem;
                padding: 0.4rem 0.8rem;
            }
            
            .auth-buttons {
                gap: 0.8rem;
            }
            
            .sign-in, .sign-up {
                padding: 0.5rem 1rem;
                font-size: 0.85rem;
            }

            .hero-content h1 {
                font-size: 3rem;
            }
            
            .hero-content p {
                font-size: 1.3rem;
            }
            
            .cardsheader {
                grid-template-columns: repeat(3, 1fr);
                gap: 1.2rem;
                padding: 0 3% 5%;
            }
            
            .cardheader {
                padding: 1.5rem;
                gap: 1rem;
            }
            
            .card-icon {
                width: 60px;
                height: 60px;
                font-size: 1.5rem;
            }
            
            .card-title {
                font-size: 1.2rem;
            }
            
            .about-container {
                grid-template-columns: 1fr;
                gap: 3rem;
            }
            
            .filters-group {
                grid-template-columns: 2fr 1fr 1fr;
                gap: 1.5rem;
            }
            
            .books-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
            
            .categories-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 25px;
            }
        }

        /* Tablettes paysage (Tablet Landscape) */
        @media (max-width: 1024px) {
            body {
                padding-top: 75px;
            }
            
            .navbar {
                padding: 0.9rem 4%;
                height: 75px;
            }
            
            .container {
                max-width: 900px;
            }
            
            .hero-content h1 {
                font-size: 2.8rem;
            }
            
            .hero-content p {
                font-size: 1.2rem;
            }
            
            .cardsheader {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
                max-width: 800px;
            }
            
            .section-title {
                font-size: 2.5rem;
            }
            
            .section-subtitle {
                font-size: 1.2rem;
            }
            
            .about-text h2 {
                font-size: 2.2rem;
            }
            
            .filters-group {
                grid-template-columns: 1fr 1fr;
                gap: 1.5rem;
            }
            
            .books-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .book-card {
                margin-bottom: 20px;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 20px;
            }
            
            .stat-card {
                padding: 30px 20px;
            }
            
            .stat-number {
                font-size: 3rem;
            }
        }

        /* Tablettes portrait (Tablet Portrait) */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.8rem 4%;
                height: 70px;
                background: rgba(15, 23, 42, 0.3) !important;
            }

            .navbar.scrolled {
                background: rgba(44, 62, 80, 0.98) !important;
            }

            /* CACHER LA NAVIGATION DESKTOP SUR MOBILE */
            .nav-desktop {
                display: none;
            }

            /* AFFICHER LE MENU BURGER SUR MOBILE */
            .menu-toggle {
                display: flex;
            }

            .container {
                max-width: 100%;
                padding: 0 15px;
            }

            .hero {
                min-height: 600px;
            }

            .hero-content h1 {
                font-size: 2.5rem;
                margin-bottom: 0.8rem;
            }

            .hero-content p {
                font-size: 1.1rem;
                margin-bottom: 1.5rem;
            }

            .cardsheader {
                grid-template-columns: 1fr;
                gap: 1.2rem;
                padding: 0 4% 8%;
            }
            
            .cardheader {
                padding: 1.5rem;
                flex-direction: row;
                text-align: left;
            }
            
            .card-icon {
                width: 50px;
                height: 50px;
                font-size: 1.3rem;
                flex-shrink: 0;
            }

            .section-title {
                font-size: 2.2rem;
                margin-bottom: 0.8rem;
            }
            
            .section-subtitle {
                font-size: 1.1rem;
            }

            .about-section, .books-catalog, .stats-section, .categories-section {
                padding: 80px 4%;
            }
            
            .about-text h2 {
                font-size: 2rem;
            }
            
            .about-media {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }
            
            .about-media img {
                height: 180px;
            }

            .books-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .filters-bar {
                padding: 1.5rem;
            }
            
            .filters-group {
                grid-template-columns: 1fr;
                gap: 1.2rem;
            }
            
            .category-filters, .type-filters {
                justify-content: center;
            }
            
            .filter-btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.85rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 15px;
            }
            
            .stat-card {
                padding: 25px 15px;
            }
            
            .stat-number {
                font-size: 2.5rem;
            }
            
            .stat-icon {
                font-size: 2.5rem;
            }

            .categories-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }
            
            .category-card {
                padding: 25px 20px;
            }

            .book-footer {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }
            
            .add-to-cart-btn, .request-loan-btn, .exchange-btn {
                justify-content: center;
            }
            
            .footer-content {
                flex-direction: column;
                gap: 2rem;
                text-align: center;
            }
            
            .social-links {
                justify-content: center;
            }
        }

        /* Mobiles larges (Mobile Landscape) */
        @media (max-width: 640px) {
            body {
                padding-top: 65px;
            }
            
            .navbar {
                padding: 0.7rem 3%;
                height: 65px;
            }
            
            .hero {
                min-height: 500px;
            }
            
            .hero-content h1 {
                font-size: 2.2rem;
            }
            
            .hero-content p {
                font-size: 1rem;
            }
            
            .cardsheader {
                padding: 0 3% 10%;
            }
            
            .cardheader {
                padding: 1.2rem;
                gap: 0.8rem;
            }
            
            .card-icon {
                width: 45px;
                height: 45px;
                font-size: 1.2rem;
            }
            
            .card-title {
                font-size: 1.1rem;
            }
            
            .card-text {
                font-size: 0.9rem;
            }
            
            .section-title {
                font-size: 2rem;
            }
            
            .section-subtitle {
                font-size: 1rem;
            }
            
            .about-section, .books-catalog, .stats-section, .categories-section {
                padding: 60px 3%;
            }
            
            .about-text h2 {
                font-size: 1.8rem;
            }
            
            .about-media {
                grid-template-columns: 1fr;
            }
            
            .about-media img {
                height: 200px;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .book-content {
                padding: 20px;
            }
            
            .book-title {
                font-size: 1.2rem;
            }
            
            .footer-content {
                gap: 1.5rem;
            }
        }

        /* Mobiles moyens (Mobile Portrait) */
        @media (max-width: 480px) {
            body {
                padding-top: 60px;
            }
            
            .navbar {
                padding: 0.6rem 2%;
                height: 60px;
            }
            
            .logo img {
                height: 35px;
            }
            
            .hero {
                min-height: 450px;
            }
            
            .hero-content h1 {
                font-size: 1.8rem;
            }
            
            .hero-content p {
                font-size: 0.9rem;
                margin-bottom: 1rem;
            }
            
            .cardsheader {
                padding: 0 2% 12%;
                gap: 1rem;
            }
            
            .cardheader {
                padding: 1rem;
                flex-direction: column;
                text-align: center;
                gap: 0.8rem;
            }
            
            .card-icon {
                width: 50px;
                height: 50px;
                font-size: 1.3rem;
            }
            
            .card-content {
                text-align: center;
            }

            .about-text h2,
            .section-title {
                font-size: 1.6rem;
            }
            
            .section-subtitle {
                font-size: 0.9rem;
            }
            
            .about-section, .books-catalog, .stats-section, .categories-section {
                padding: 50px 2%;
            }
            
            .filters-bar {
                padding: 1rem;
            }
            
            .category-filters, .type-filters {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .filter-btn {
                padding: 0.3rem 0.6rem;
                font-size: 0.8rem;
                margin: 0.2rem;
            }
            
            .search-input {
                flex-direction: column;
                gap: 0.5rem;
                border-radius: 10px;
                padding: 0.8rem;
            }
            
            .search-btn {
                width: 100%;
                border-radius: 8px;
            }
            
            .book-image {
                height: 200px;
            }
            
            .book-content {
                padding: 15px;
            }
            
            .book-title {
                font-size: 1.1rem;
            }
            
            .current-price {
                font-size: 1.3rem;
            }
            
            .stat-card {
                padding: 20px 15px;
            }
            
            .stat-number {
                font-size: 2.2rem;
            }
            
            .stat-icon {
                font-size: 2rem;
            }
            
            .category-card {
                padding: 20px 15px;
            }
            
            .category-percentage {
                font-size: 2rem;
            }
            
            .footer-content {
                gap: 1rem;
            }
            
            .footer-section {
                flex: 1 1 100%;
            }
            
            .back-to-top {
                width: 40px;
                height: 40px;
                bottom: 15px;
                right: 15px;
            }
        }

        /* Petits mobiles (Small Mobile) */
        @media (max-width: 360px) {
            body {
                padding-top: 55px;
            }
            
            .navbar {
                padding: 0.5rem 2%;
                height: 55px;
            }
            
            .logo img {
                height: 30px;
            }
            
            .hero {
                min-height: 400px;
            }
            
            .hero-content h1 {
                font-size: 1.5rem;
            }
            
            .hero-content p {
                font-size: 0.8rem;
            }
            
            .cardsheader {
                padding: 0 2% 15%;
            }
            
            .cardheader {
                padding: 0.8rem;
            }
            
            .card-icon {
                width: 40px;
                height: 40px;
                font-size: 1.1rem;
            }
            
            .card-title {
                font-size: 1rem;
            }
            
            .card-text {
                font-size: 0.8rem;
            }
            
            .section-title {
                font-size: 1.4rem;
            }
            
            .section-subtitle {
                font-size: 0.8rem;
            }
            
            .about-text h2 {
                font-size: 1.3rem;
            }
            
            .about-text p {
                font-size: 0.9rem;
            }
            
            .btn-learn-more {
                padding: 0.8rem 1.5rem;
                font-size: 0.9rem;
            }
            
            .filter-stats {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .book-card {
                margin-bottom: 15px;
            }
            
            .book-image {
                height: 180px;
            }
            
            .book-content {
                padding: 12px;
            }
            
            .book-title {
                font-size: 1rem;
            }
            
            .book-author {
                font-size: 0.8rem;
            }
            
            .book-description {
                font-size: 0.8rem;
            }
            
            .stat-number {
                font-size: 1.8rem;
            }
            
            .stat-label {
                font-size: 1rem;
            }
            
            .footer-bottom {
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Transparente -->
    <nav class="navbar">
        <div class="logo">
            <img src="assets/img/logo.png" alt="Logo BookSwap" />
        </div>

        <!-- Navigation Desktop -->
        <div class="nav-desktop">
            <div class="nav-links">
                <a href="index.php" class="active">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php">Catalogue</a>
                <a href="messages.php">Messages</a>
                <?php if($isLoggedIn): ?>
                    <a href="profile.php">Profil</a>
                <?php endif; ?>
                <a href="cart.php" class="cart-indicator">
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

        <!-- Menu Burger Mobile -->
        <button class="menu-toggle" id="menuToggle">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <!-- Menu Mobile -->
        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php" class="active">Accueil</a>
            <a href="about.php">À propos</a>
            <a href="books.php">Catalogue</a>
            <a href="messages.php">Messages</a>
            <?php if($isLoggedIn): ?>
                <a href="profile.php">Profil</a>
            <?php endif; ?>
            <a href="cart.php" class="cart-indicator">
                <i class="fas fa-shopping-cart"></i> Panier <span class="cart-count"><?php echo $cart_count; ?></span>
            </a>

            <div class="auth-section">
                <?php if($isLoggedIn): ?>
                    <span>Bienvenue, <?php echo htmlspecialchars($username); ?></span>
                    <div class="mobile-auth-buttons">
                        <?php if($isAdmin): ?>
                            <a href="admin.php" class="sign-in">Admin</a>
                        <?php endif; ?>
                        <a href="dashboard.php" class="sign-in">Dashboard</a>
                        <a href="login.php?action=logout" class="sign-up">Déconnexion</a>
                    </div>
                <?php else: ?>
                    <div class="mobile-auth-buttons">
                        <a href="login.php" class="sign-in">Connexion</a>
                        <a href="login.php?action=register" class="sign-up">Inscription</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <!-- Header et Navigation -->
    <header class="hero">
        <div class="hero-image">
           <video autoplay muted loop class="hero-bg">
                <source src="assets/video/1.mp4" type="video/mp4">
                Votre navigateur ne supporte pas la vidéo.
            </video>
        </div>

        <div class="overlay">
            <section class="hero-content">
                <h1 style="color:#0f75bc">BOOK<span style="color:#f7941d">SWAP</span></h1>
                <p>Échangez, prêtez et vendez vos livres entre étudiants !</p>
            </section>

            <!-- Cartes Économisez, Partagez, Échangez - MAINTENANT VISIBLES -->
            <section class="cardsheader">
                <div class="cardheader economisez">
                    <div class="card-icon">
                        <i class="fas fa-piggy-bank"></i>
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Économisez</h3>
                        <p class="card-text">Obtenez des livres à petit prix ou gratuitement grâce au prêt entre étudiants.</p>
                    </div>
                    <div class="card-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <div class="cardheader partagez">
                    <div class="card-icon">
                        <i class="fas fa-share-alt"></i>
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Partagez</h3>
                        <p class="card-text">Donnez une seconde vie à vos livres en les partageant avec d'autres étudiants.</p>
                    </div>
                    <div class="card-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>

                <div class="cardheader echangez">
                    <div class="card-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="card-content">
                        <h3 class="card-title">Échangez</h3>
                        <p class="card-text">Trouvez les livres dont vous avez besoin et proposez les vôtres en échange.</p>
                    </div>
                    <div class="card-arrow">
                        <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </section>
        </div>
    </header>

    <!-- Le reste du contenu -->
    <main>
        <!-- À propos -->
        <section id="about-us" class="about-section">
            <div class="container">
                <div class="about-container">
                    <div class="about-text">
                        <h2>À propos de BookSwap</h2>
                        <p>
                            <span class="highlight">BookSwap</span> est une plateforme créée par des étudiants pour des étudiants. Notre mission est de faciliter l'échange, le prêt et la vente de livres universitaires entre étudiants.
                        </p>
                        <p>
                            Nous croyons en une économie circulaire qui permet à chacun d'accéder aux ressources nécessaires à ses études sans se ruiner, tout en réduisant le gaspillage.
                        </p>
                        <a href="about.php" class="btn-learn-more">En savoir plus</a>
                    </div>
                    <div class="about-media">
                        <img src="assets/img/student1.jpg" alt="Étudiant lisant" />
                        <img src="assets/img/student2.jpg" alt="Étudiants en bibliothèque" />
                        <img src="assets/img/student3.jpg" alt="Échange de livres" />
                        <img src="assets/img/student4.jpg" alt="Groupe d'étudiants" />
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Catalogue de Livres -->
        <section class="books-catalog">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Notre Catalogue</h2>
                    <p class="section-subtitle">Découvrez notre collection de livres soigneusement sélectionnés</p>
                </div>

                <!-- Barre de filtres -->
                <div class="filters-bar">
                    <div class="filters-group">
                        <div class="filter-category">
                            <h4>Catégories</h4>
                            <div class="category-filters">
                                <button class="filter-btn active" data-category="all">Tous les livres</button>
                                <button class="filter-btn" data-category="literature">Littérature</button>
                                <button class="filter-btn" data-category="science">Sciences</button>
                                <button class="filter-btn" data-category="history">Histoire</button>
                                <button class="filter-btn" data-category="youth">Jeunesse</button>
                            </div>
                        </div>

                        <div class="filter-type">
                            <h4>Type</h4>
                            <div class="type-filters">
                                <button class="filter-btn active" data-type="all">Tous les types</button>
                                <button class="filter-btn" data-type="vente">À vendre</button>
                                <button class="filter-btn" data-type="prêt">Prêt</button>
                                <button class="filter-btn" data-type="échange">Échange</button>
                            </div>
                        </div>

                        <div class="filter-sort">
                            <h4>Trier par</h4>
                            <select class="sort-select" id="sortSelect">
                                <option value="newest">Plus récents</option>
                                <option value="oldest">Plus anciens</option>
                                <option value="price-low">Prix croissant</option>
                                <option value="price-high">Prix décroissant</option>
                            </select>
                        </div>
                    </div>

                    <div class="search-box">
                        <div class="search-input">
                            <i class="fas fa-search"></i>
                            <input type="text" id="bookSearch" placeholder="Rechercher un livre, auteur...">
                            <button class="search-btn">Rechercher</button>
                        </div>
                    </div>
                </div>

                <!-- Statistiques des filtres -->
                <div class="filter-stats">
                    <span id="booksCount">6 livres trouvés</span>
                    <button class="clear-filters" id="clearFilters">
                        <i class="fas fa-times"></i>
                        Réinitialiser les filtres
                    </button>
                </div>

                <!-- Message connexion requise pour utilisateurs non connectés -->
                <?php if(!$isLoggedIn): ?>
                    <div class="login-required">
                        <i class="fas fa-info-circle"></i>
                        Vous devez être <a href="login.php">connecté</a> pour pouvoir acheter, échanger ou demander un prêt de livre.
                    </div>
                <?php endif; ?>

                <!-- Conteneur des livres - 6 LIVRES -->
                <div class="books-showcase">
                    <div class="books-category active" id="all">
                        <div class="books-grid">
                            <!-- Livre 1 -->
                            <div class="book-card premium" data-category="literature" data-type="vente" data-price="92" data-rating="4.8" data-date="2024-03-15">
                                <div class="book-badge bestseller">Bestseller</div>
                                <div class="book-image">
                                    <img src="assets/img/71l9WWa-rXL.jpg" alt="La Cité de la Victoire">
                                    <div class="book-overlay">
                                        <button class="quick-view-btn">
                                            <i class="fas fa-eye"></i>
                                            Vue Rapide
                                        </button>
                                    </div>
                                </div>
                                <div class="book-content">
                                    <div class="book-header">
                                        <h3 class="book-title">La Cité de la Victoire</h3>
                                        <p class="book-author">Salman Rushdie</p>
                                    </div>
                                    <div class="book-rating">
                                        <div class="stars">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star-half-alt"></i>
                                        </div>
                                        <span class="rating-count">(12 avis)</span>
                                    </div>
                                    <p class="book-description">Une épopée fascinante qui traverse les continents et les époques, mêlant réalité et fiction.</p>
                                    <div class="book-footer">
                                        <div class="price-section">
                                            <span class="current-price">92 DH</span>
                                            <span class="original-price">102 DH</span>
                                        </div>
                                        <?php if($isLoggedIn): ?>
                                            <form method="POST" action="" class="add-to-cart-form">
                                                <input type="hidden" name="book_id" value="1">
                                                <input type="hidden" name="book_title" value="La Cité de la Victoire">
                                                <input type="hidden" name="book_price" value="92">
                                                <input type="hidden" name="book_type" value="vente">
                                                <input type="hidden" name="book_image" value="assets/img/71l9WWa-rXL.jpg">
                                                <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                                    <i class="fas fa-shopping-cart"></i>
                                                    Ajouter
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="login.php" class="add-to-cart-btn">
                                                <i class="fas fa-shopping-cart"></i>
                                                Connectez-vous
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Livre 2 -->
                            <div class="book-card featured" data-category="science" data-type="prêt" data-price="0" data-rating="4.5" data-date="2024-03-10">
                                <div class="book-badge discount">Populaire</div>
                                <div class="book-image">
                                    <img src="https://images.unsplash.com/photo-1532012197267-da84d127e765?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="L'Empire de l'Ombre">
                                    <div class="book-overlay">
                                        <button class="quick-view-btn">
                                            <i class="fas fa-eye"></i>
                                            Vue Rapide
                                        </button>
                                    </div>
                                </div>
                                <div class="book-content">
                                    <div class="book-header">
                                        <h3 class="book-title">L'Empire de l'Ombre</h3>
                                        <p class="book-author">Collectif d'auteurs</p>
                                    </div>
                                    <div class="book-rating">
                                        <div class="stars">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="far fa-star"></i>
                                        </div>
                                        <span class="rating-count">(18 avis)</span>
                                    </div>
                                    <p class="book-description">Une anthologie de nouvelles qui explore les mystères des civilisations anciennes.</p>
                                    <div class="book-footer">
                                        <div class="price-section">
                                            <span class="current-price">Gratuit</span>
                                            <span class="book-type prêt">Prêt</span>
                                        </div>
                                        <?php if($isLoggedIn): ?>
                                            <a href="messages.php" class="request-loan-btn">
                                                <i class="fas fa-handshake"></i>
                                                Demander
                                            </a>
                                        <?php else: ?>
                                            <a href="login.php" class="request-loan-btn">
                                                <i class="fas fa-handshake"></i>
                                                Connectez-vous
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Livre 3 -->
                            <div class="book-card" data-category="literature" data-type="échange" data-price="0" data-rating="4.9" data-date="2024-03-08">
                                <div class="book-badge trending">Tendance</div>
                                <div class="book-image">
                                    <img src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Le Jardin des Secrets">
                                    <div class="book-overlay">
                                        <button class="quick-view-btn">
                                            <i class="fas fa-eye"></i>
                                            Vue Rapide
                                        </button>
                                    </div>
                                </div>
                                <div class="book-content">
                                    <div class="book-header">
                                        <h3 class="book-title">Le Jardin des Secrets</h3>
                                        <p class="book-author">Najat Alami</p>
                                    </div>
                                    <div class="book-rating">
                                        <div class="stars">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                        </div>
                                        <span class="rating-count">(32 avis)</span>
                                    </div>
                                    <p class="book-description">Un roman poignant sur les secrets de famille et la rédemption.</p>
                                    <div class="book-footer">
                                        <div class="price-section">
                                            <span class="current-price">Échange</span>
                                        </div>
                                        <?php if($isLoggedIn): ?>
                                            <a href="messages.php" class="exchange-btn">
                                                <i class="fas fa-exchange-alt"></i>
                                                Échanger
                                            </a>
                                        <?php else: ?>
                                            <a href="login.php" class="exchange-btn">
                                                <i class="fas fa-exchange-alt"></i>
                                                Connectez-vous
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Livre 4 -->
                            <div class="book-card" data-category="science" data-type="vente" data-price="115" data-rating="4.7" data-date="2024-03-05">
                                <div class="book-badge new">Nouveau</div>
                                <div class="book-image">
                                    <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Un Monde Sans Limites">
                                    <div class="book-overlay">
                                        <button class="quick-view-btn">
                                            <i class="fas fa-eye"></i>
                                            Vue Rapide
                                        </button>
                                    </div>
                                </div>
                                <div class="book-content">
                                    <div class="book-header">
                                        <h3 class="book-title">Un Monde Sans Limites</h3>
                                        <p class="book-author">Ahmed Chafik</p>
                                    </div>
                                    <div class="book-rating">
                                        <div class="stars">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star-half-alt"></i>
                                        </div>
                                        <span class="rating-count">(27 avis)</span>
                                    </div>
                                    <p class="book-description">Une réflexion profonde sur les frontières et la liberté dans le monde moderne.</p>
                                    <div class="book-footer">
                                        <div class="price-section">
                                            <span class="current-price">115 DH</span>
                                            <span class="original-price">145 DH</span>
                                        </div>
                                        <?php if($isLoggedIn): ?>
                                            <form method="POST" action="" class="add-to-cart-form">
                                                <input type="hidden" name="book_id" value="4">
                                                <input type="hidden" name="book_title" value="Un Monde Sans Limites">
                                                <input type="hidden" name="book_price" value="115">
                                                <input type="hidden" name="book_type" value="vente">
                                                <input type="hidden" name="book_image" value="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80">
                                                <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                                    <i class="fas fa-shopping-cart"></i>
                                                    Ajouter
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="login.php" class="add-to-cart-btn">
                                                <i class="fas fa-shopping-cart"></i>
                                                Connectez-vous
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Livre 5 -->
                            <div class="book-card" data-category="youth" data-type="vente" data-price="45" data-rating="4.3" data-date="2024-03-01">
                                <div class="book-image">
                                    <img src="https://images.unsplash.com/photo-1464207687429-7505649dae38?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Les Aventures de Tim">
                                    <div class="book-overlay">
                                        <button class="quick-view-btn">
                                            <i class="fas fa-eye"></i>
                                            Vue Rapide
                                        </button>
                                    </div>
                                </div>
                                <div class="book-content">
                                    <div class="book-header">
                                        <h3 class="book-title">Les Aventures de Tim</h3>
                                        <p class="book-author">Marie Dubois</p>
                                    </div>
                                    <div class="book-rating">
                                        <div class="stars">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="far fa-star"></i>
                                        </div>
                                        <span class="rating-count">(13 avis)</span>
                                    </div>
                                    <p class="book-description">Un livre illustré pour enfants avec des histoires passionnantes et éducatives.</p>
                                    <div class="book-footer">
                                        <div class="price-section">
                                            <span class="current-price">45 DH</span>
                                        </div>
                                        <?php if($isLoggedIn): ?>
                                            <form method="POST" action="" class="add-to-cart-form">
                                                <input type="hidden" name="book_id" value="5">
                                                <input type="hidden" name="book_title" value="Les Aventures de Tim">
                                                <input type="hidden" name="book_price" value="45">
                                                <input type="hidden" name="book_type" value="vente">
                                                <input type="hidden" name="book_image" value="https://images.unsplash.com/photo-1464207687429-7505649dae38?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80">
                                                <button type="submit" name="add_to_cart" class="add-to-cart-btn">
                                                    <i class="fas fa-shopping-cart"></i>
                                                    Ajouter
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="login.php" class="add-to-cart-btn">
                                                <i class="fas fa-shopping-cart"></i>
                                                Connectez-vous
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Livre 6 -->
                            <div class="book-card" data-category="science" data-type="prêt" data-price="0" data-rating="4.6" data-date="2024-02-28">
                                <div class="book-badge new">Nouveau</div>
                                <div class="book-image">
                                    <img src="https://images.unsplash.com/photo-1553729459-efe14ef6055d?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Physique Quantique">
                                    <div class="book-overlay">
                                        <button class="quick-view-btn">
                                            <i class="fas fa-eye"></i>
                                            Vue Rapide
                                        </button>
                                    </div>
                                </div>
                                <div class="book-content">
                                    <div class="book-header">
                                        <h3 class="book-title">Physique Quantique</h3>
                                        <p class="book-author">Dr. Robert Smith</p>
                                    </div>
                                    <div class="book-rating">
                                        <div class="stars">
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star"></i>
                                            <i class="fas fa-star-half-alt"></i>
                                        </div>
                                        <span class="rating-count">(31 avis)</span>
                                    </div>
                                    <p class="book-description">Introduction accessible à la physique quantique avec des exemples concrets.</p>
                                    <div class="book-footer">
                                        <div class="price-section">
                                            <span class="current-price">Gratuit</span>
                                            <span class="book-type prêt">Prêt</span>
                                        </div>
                                        <?php if($isLoggedIn): ?>
                                            <a href="messages.php" class="request-loan-btn">
                                                <i class="fas fa-handshake"></i>
                                                Demander
                                            </a>
                                        <?php else: ?>
                                            <a href="login.php" class="request-loan-btn">
                                                <i class="fas fa-handshake"></i>
                                                Connectez-vous
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Section Statistiques Améliorée -->
        <section class="stats-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Notre Communauté en Chiffres</h2>
                    <p class="section-subtitle">Rejoignez une communauté dynamique de passionnés de lecture</p>
                </div>
                
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" data-count="500">0</div>
                            <div class="stat-label">Étudiants Actifs</div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+12% ce mois</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-book"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" data-count="1200">0</div>
                            <div class="stat-label">Livres Disponibles</div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+45 nouveaux</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" data-count="300">0</div>
                            <div class="stat-label">Échanges Réussis</div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+98% satisfaction</span>
                            </div>
                        </div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-icon">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="stat-content">
                            <div class="stat-number" data-count="50">0</div>
                            <div class="stat-label">Universités</div>
                            <div class="stat-trend">
                                <i class="fas fa-arrow-up"></i>
                                <span>+5 nouvelles</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        

        <!-- Section Statistiques des Catégories -->
        <section class="categories-section">
            <div class="container">
                <div class="section-header">
                    <h2 class="section-title">Popularité des Catégories</h2>
                    <p class="section-subtitle">Découvrez les catégories les plus populaires dans notre communauté</p>
                </div>
                
                <div class="categories-grid">
                    <div class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="category-name">Romans</div>
                        <div class="category-stats">
                            <div class="category-percentage">85%</div>
                            <div class="category-label">de popularité</div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 85%"></div>
                        </div>
                    </div>

                    <div class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-flask"></i>
                        </div>
                        <div class="category-name">Sciences</div>
                        <div class="category-stats">
                            <div class="category-percentage">70%</div>
                            <div class="category-label">de popularité</div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 70%"></div>
                        </div>
                    </div>

                    <div class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-landmark"></i>
                        </div>
                        <div class="category-name">Histoire</div>
                        <div class="category-stats">
                            <div class="category-percentage">60%</div>
                            <div class="category-label">de popularité</div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 60%"></div>
                        </div>
                    </div>

                    <div class="category-card">
                        <div class="category-icon">
                            <i class="fas fa-child"></i>
                        </div>
                        <div class="category-name">Jeunesse</div>
                        <div class="category-stats">
                            <div class="category-percentage">45%</div>
                            <div class="category-label">de popularité</div>
                        </div>
                        <div class="progress-bar">
                            <div class="progress-fill" style="width: 45%"></div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

   <!-- Footer Section -->
<footer>
  <div class="footer-content">
    <div class="footer-section">
      <h3>BookSwap</h3>
      <p>
        La plateforme étudiante pour partager, découvrir et redonner vie aux livres.
        Ensemble, cultivons la lecture sans contraintes.
      </p>
    </div>

    <div class="footer-section">
      <h4>Navigation</h4>
      <ul class="footer-links">
        <li><a href="index.php">Accueil</a></li>
        <li><a href="about.php">À propos</a></li>
        <li><a href="books.php">Catalogue</a></li>
        <li><a href="messages.php">Messages</a></li>
      </ul>
    </div>

    <div class="footer-section">
      <h4>Moyens de paiement</h4>
      <div style="display:flex; gap:12px; align-items:center; margin-bottom: 15px; justify-content: center;">
        <img src="https://www.workker.fr/img/cms/logo-stripe%20(1).png" alt="Stripe" style="height:35px; opacity:0.9;">
      </div>
      <p style="font-size:12px; color:#999;">Paiement sécurisé & crypté SSL 256-bit</p>
    </div>

    <div class="footer-section">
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
</footer>

    <!-- Back to top button -->
    <button class="back-to-top" id="backToTop">
        <i class="fas fa-arrow-up"></i>
    </button>

    <script>
        // Menu Burger Mobile
        const menuToggle = document.getElementById('menuToggle');
        const mobileMenu = document.getElementById('mobileMenu');

        menuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
        });

        // Fermer le menu en cliquant sur un lien
        document.querySelectorAll('.mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('active');
            });
        });

        // Fermer le menu en cliquant en dehors
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.navbar') && !event.target.closest('.menu-toggle')) {
                mobileMenu.classList.remove('active');
            }
        });

        // Navbar scroll effect
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Back to top functionality
        const backToTop = document.getElementById('backToTop');
        
        backToTop.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

        // Show/hide back to top button
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTop.classList.add('show');
            } else {
                backToTop.classList.remove('show');
            }
        });

        // Système de filtrage
        document.addEventListener('DOMContentLoaded', function() {
            const bookCards = document.querySelectorAll('.book-card');
            const filterBtns = document.querySelectorAll('.filter-btn');
            const sortSelect = document.getElementById('sortSelect');
            const bookSearch = document.getElementById('bookSearch');
            const searchBtn = document.querySelector('.search-btn');
            const clearFiltersBtn = document.getElementById('clearFilters');
            const booksCount = document.getElementById('booksCount');

            let activeCategory = 'all';
            let activeType = 'all';
            let searchTerm = '';
            let sortBy = 'newest';

            // Filtrage par catégorie
            filterBtns.forEach(btn => {
                btn.addEventListener('click', function() {
                    const filterType = this.parentElement.classList.contains('category-filters') ? 'category' : 'type';
                    const value = this.dataset[filterType];
                    
                    // Retirer la classe active de tous les boutons du même groupe
                    this.parentElement.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    // Activer le bouton cliqué
                    this.classList.add('active');
                    
                    if (filterType === 'category') {
                        activeCategory = value;
                    } else {
                        activeType = value;
                    }
                    
                    filterBooks();
                });
            });

            // Recherche
            searchBtn.addEventListener('click', performSearch);
            bookSearch.addEventListener('keyup', function(e) {
                if (e.key === 'Enter') {
                    performSearch();
                }
            });

            function performSearch() {
                searchTerm = bookSearch.value.toLowerCase().trim();
                filterBooks();
            }

            // Tri
            sortSelect.addEventListener('change', function() {
                sortBy = this.value;
                filterBooks();
            });

            // Réinitialiser les filtres
            clearFiltersBtn.addEventListener('click', function() {
                activeCategory = 'all';
                activeType = 'all';
                searchTerm = '';
                sortBy = 'newest';
                bookSearch.value = '';
                
                // Réinitialiser les boutons
                document.querySelectorAll('.filter-btn').forEach(btn => {
                    if (btn.dataset.category === 'all' || btn.dataset.type === 'all') {
                        btn.classList.add('active');
                    } else {
                        btn.classList.remove('active');
                    }
                });
                
                sortSelect.value = 'newest';
                filterBooks();
            });

            // Fonction de filtrage principale
            function filterBooks() {
                let visibleCount = 0;
                
                bookCards.forEach(card => {
                    const category = card.dataset.category;
                    const type = card.dataset.type;
                    const title = card.querySelector('.book-title').textContent.toLowerCase();
                    const author = card.querySelector('.book-author').textContent.toLowerCase();
                    const description = card.querySelector('.book-description').textContent.toLowerCase();
                    
                    // Filtrage par catégorie
                    const categoryMatch = activeCategory === 'all' || category === activeCategory;
                    
                    // Filtrage par type
                    const typeMatch = activeType === 'all' || type === activeType;
                    
                    // Filtrage par recherche
                    const searchMatch = !searchTerm || 
                        title.includes(searchTerm) || 
                        author.includes(searchTerm) || 
                        description.includes(searchTerm);
                    
                    if (categoryMatch && typeMatch && searchMatch) {
                        card.style.display = 'block';
                        visibleCount++;
                    } else {
                        card.style.display = 'none';
                    }
                });
                
                // Trier les livres visibles
                sortBooks();
                
                // Mettre à jour le compteur
                booksCount.textContent = `${visibleCount} livre${visibleCount !== 1 ? 's' : ''} trouvé${visibleCount !== 1 ? 's' : ''}`;
            }

            // Fonction de tri
            function sortBooks() {
                const booksContainer = document.querySelector('.books-grid');
                const visibleBooks = Array.from(bookCards).filter(card => card.style.display !== 'none');
                
                visibleBooks.sort((a, b) => {
                    switch (sortBy) {
                        case 'newest':
                            return new Date(b.dataset.date) - new Date(a.dataset.date);
                        case 'oldest':
                            return new Date(a.dataset.date) - new Date(b.dataset.date);
                        case 'price-low':
                            return parseFloat(a.dataset.price) - parseFloat(b.dataset.price);
                        case 'price-high':
                            return parseFloat(b.dataset.price) - parseFloat(a.dataset.price);
                        default:
                            return 0;
                    }
                });
                
                // Réorganiser les livres dans le conteneur
                visibleBooks.forEach(book => {
                    booksContainer.appendChild(book);
                });
            }

            // Initialisation
            filterBooks();

            // Animation des nombres statistiques
            function animateCounters() {
                const counters = document.querySelectorAll('.stat-number');
                const speed = 200;

                counters.forEach(counter => {
                    const target = +counter.getAttribute('data-count');
                    const count = +counter.innerText;
                    const increment = target / speed;

                    if (count < target) {
                        counter.innerText = Math.ceil(count + increment);
                        setTimeout(animateCounters, 1);
                    } else {
                        counter.innerText = target;
                    }
                });
            }

            // Démarrer l'animation quand la section est visible
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        animateCounters();
                        observer.unobserve(entry.target);
                    }
                });
            });

            observer.observe(document.querySelector('.stats-section'));

            // Gestion des erreurs d'images
            document.querySelectorAll('img').forEach(img => {
                img.addEventListener('error', function() {
                    this.style.display = 'none';
                });
            });
        });
    </script>
</body>
</html>