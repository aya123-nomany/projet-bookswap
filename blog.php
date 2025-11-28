<?php

session_start();

define('SITE_URL', 'https://bookswap-platform.great-site.net');

$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;

ini_set('display_errors', 0);
ini_set('log_errors', 1);
?>
<!DOCTYPE html>
<html lang="fr" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blog | BookSwap - Conseils de lecture et actualités littéraires</title>
    <meta name="description" content="Découvrez nos articles sur la lecture, critiques de livres, conseils et actualités littéraires sur le blog BookSwap">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0f75bc;
            --secondary-color: #f7941d;
            --accent-color: #f5d9b8;
            --light-color: #f6f9fc;
            --dark-color: #2c3e50;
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
        
        /* Navigation Identique aux autres pages */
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

        .auth-buttons span {
            color: white !important;
            font-weight: 500;
            font-size: 0.9rem;
            white-space: nowrap;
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
        
        /* Blog Header */
        .blog-header {
            background: linear-gradient(135deg, rgba(15, 117, 188, 0.9), rgba(247, 148, 29, 0.8)), url('https://images.unsplash.com/photo-1497636577773-f1231844b336?ixlib=rb-4.0.3&auto=format&fit=crop&w=1400&q=80');
            background-size: cover;
            background-position: center;
            color: var(--white);
            padding: 180px 0 100px;
            text-align: center;
            margin-top: -80px;
        }
        
        .blog-header h1 {
            font-size: 48px;
            margin-bottom: 20px;
            color: var(--white);
        }
        
        .blog-header p {
            font-size: 20px;
            margin-bottom: 30px;
            opacity: 0.9;
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }
        
        /* Blog Content */
        .blog-content {
            display: flex;
            gap: 40px;
            margin-top: 40px;
        }
        
        .articles-container {
            flex: 2;
        }
        
        .sidebar {
            flex: 1;
        }
        
        /* Articles Grid */
        .articles-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 30px;
            margin-bottom: 50px;
        }
        
        .article-card {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
            transition: var(--transition);
        }
        
        .article-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }
        
        .article-img {
            height: 220px;
            overflow: hidden;
            position: relative;
        }
        
        .article-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }
        
        .article-card:hover .article-img img {
            transform: scale(1.1);
        }
        
        .article-category {
            position: absolute;
            top: 15px;
            left: 15px;
            background: var(--secondary-color);
            color: var(--white);
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .article-content {
            padding: 25px;
        }
        
        .article-meta {
            display: flex;
            justify-content: space-between;
            font-size: 14px;
            color: #888;
            margin-bottom: 15px;
        }
        
        .article-author {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .author-avatar {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            object-fit: cover;
        }
        
        .article-content h3 {
            font-size: 20px;
            color: var(--primary-color);
            margin-bottom: 15px;
            height: 60px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }
        
        .article-content p {
            font-size: 15px;
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
            height: 75px;
            overflow: hidden;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
        }
        
        .read-more {
            color: var(--secondary-color);
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: var(--transition);
        }
        
        .read-more:hover {
            color: #e6831a;
            gap: 10px;
        }
        
        /* Featured Article */
        .featured-article {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 50px;
            display: flex;
            flex-direction: column;
        }
        
        .featured-content {
            padding: 30px;
        }
        
        .featured-tag {
            background: var(--secondary-color);
            color: var(--white);
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
            margin-bottom: 15px;
        }
        
        .featured-content h2 {
            font-size: 28px;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .featured-content p {
            font-size: 16px;
            color: #666;
            margin-bottom: 20px;
            line-height: 1.7;
        }
        
        /* Sidebar */
        .sidebar-widget {
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .sidebar-widget h3 {
            font-size: 20px;
            color: var(--primary-color);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--accent-color);
        }
        
        /* Categories */
        .categories-list {
            list-style: none;
        }
        
        .categories-list li {
            margin-bottom: 12px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eee;
        }
        
        .categories-list a {
            color: #555;
            text-decoration: none;
            transition: var(--transition);
            display: flex;
            justify-content: space-between;
        }
        
        .categories-list a:hover {
            color: var(--secondary-color);
        }
        
        .category-count {
            background: var(--accent-color);
            color: var(--dark-color);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
        }
        
        /* Popular Posts */
        .popular-post {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            padding-bottom: 20px;
            border-bottom: 1px solid #eee;
        }
        
        .popular-post:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .popular-post-img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
        }
        
        .popular-post-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .popular-post-content h4 {
            font-size: 15px;
            color: var(--primary-color);
            margin-bottom: 8px;
            line-height: 1.4;
        }
        
        .popular-post-date {
            font-size: 12px;
            color: #888;
        }
        
        /* Tags */
        .tags-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }
        
        .tag {
            background: var(--light-color);
            color: #555;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            transition: var(--transition);
            text-decoration: none;
        }
        
        .tag:hover {
            background: var(--secondary-color);
            color: var(--white);
        }
        
        /* Newsletter Widget */
        .newsletter-widget {
            background: linear-gradient(135deg, var(--primary-color), #0d5a9d);
            color: var(--white);
            text-align: center;
        }
        
        .newsletter-widget h3 {
            color: var(--white);
            border-bottom: none;
        }
        
        .newsletter-widget p {
            margin-bottom: 20px;
            opacity: 0.9;
        }
        
        .newsletter-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        
        .newsletter-form input {
            padding: 12px 15px;
            border: none;
            border-radius: 30px;
            font-family: "Poppins", sans-serif;
            font-size: 14px;
        }
        
        .newsletter-form button {
            background: var(--secondary-color);
            color: var(--white);
            border: none;
            padding: 12px;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .newsletter-form button:hover {
            background: #e6831a;
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 10px;
            margin-top: 50px;
        }
        
        .pagination a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: var(--white);
            color: var(--dark-color);
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            box-shadow: var(--shadow);
        }
        
        .pagination a.active,
        .pagination a:hover {
            background: var(--secondary-color);
            color: var(--white);
        }

        /* Footer Identique aux autres pages */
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
        
        /* Responsive */
        @media (max-width: 992px) {
            .blog-content {
                flex-direction: column;
            }
            
            .articles-grid {
                grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            }
        }
        
        @media (max-width: 768px) {
            .section {
                padding: 60px 0;
            }
            
            .blog-header {
                padding: 150px 0 60px;
            }
            
            .blog-header h1 {
                font-size: 36px;
            }
            
            .blog-header p {
                font-size: 18px;
            }
            
            .articles-grid {
                grid-template-columns: 1fr;
            }

            /* NAVIGATION MOBILE */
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
        }
        
        @media (max-width: 576px) {
            .article-meta {
                flex-direction: column;
                gap: 10px;
            }
            
            .featured-content h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <div class="logo">
            <img src="assets/img/logo.png" alt="Logo BookSwap" />
        </div>

       
        <div class="nav-desktop">
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php">Catalogue</a>
                <a href="blog.php" class="active">Blog</a>
                <a href="messages.php">Messages</a>
                <?php if($isLoggedIn): ?>
                    <a href="profile.php">Profil</a>
                <?php endif; ?>
                <a href="cart.php" class="cart-indicator">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="cart-count">0</span>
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

        <button class="menu-toggle" id="menuToggle">
            <span></span>
            <span></span>
            <span></span>
        </button>

        
        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Accueil</a>
            <a href="about.php">À propos</a>
            <a href="books.php">Catalogue</a>
            <a href="blog.php" class="active">Blog</a>
            <a href="messages.php">Messages</a>
            <?php if($isLoggedIn): ?>
                <a href="profile.php">Profil</a>
            <?php endif; ?>
            <a href="cart.php" class="cart-indicator">
                <i class="fas fa-shopping-cart"></i> Panier <span class="cart-count">0</span>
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

  
    <section class="blog-header">
        <div class="container">
            <h1>Blog BookSwap</h1>
            <p>Découvrez des conseils de lecture, des critiques de livres et des actualités littéraires pour enrichir votre expérience de lecture</p>
        </div>
    </section>

   
    <section class="section">
        <div class="container">
            <!-- Featured Article -->
            <div class="featured-article">
                <div class="article-img">
                    <img src="https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80" alt="Comment développer une habitude de lecture">
                    <div class="article-category">Conseils</div>
                </div>
                <div class="featured-content">
                    <span class="featured-tag">Article à la une</span>
                    <h2>Comment développer une habitude de lecture quotidienne</h2>
                    <p>Découvrez des stratégies pratiques pour intégrer la lecture dans votre routine quotidienne et profiter des nombreux bienfaits de cette habitude enrichissante. Des astuces simples pour les débutants aux conseils avancés pour les lecteurs confirmés.</p>
                    <a href="#" class="read-more">Lire l'article complet <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>

            <div class="blog-content">
               
                <div class="articles-container">
                    <h2 class="section-title">Derniers Articles</h2>
                    
                    <div class="articles-grid">
                        <!-- Article 1 -->
                        <div class="article-card">
                            <div class="article-img">
                                <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Les bienfaits de la lecture">
                                <div class="article-category">Santé</div>
                            </div>
                            <div class="article-content">
                                <div class="article-meta">
                                    <span><i class="far fa-calendar"></i> 15 Mai 2023</span>
                                    <div class="article-author">
                                        <img src="https://images.unsplash.com/photo-1494790108755-2616b612b786?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Auteur" class="author-avatar">
                                        <span>Marie Lambert</span>
                                    </div>
                                </div>
                                <h3>Les bienfaits de la lecture sur la santé mentale</h3>
                                <p>Découvrez comment la lecture régulière peut réduire le stress, améliorer la concentration et stimuler les fonctions cognitives pour une meilleure santé mentale globale.</p>
                                <a href="#" class="read-more">Lire la suite <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>

                        <!-- Article 2 -->
                        <div class="article-card">
                            <div class="article-img">
                                <img src="https://images.unsplash.com/photo-1516979187457-637abb4f9353?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Littérature classique">
                                <div class="article-category">Littérature</div>
                            </div>
                            <div class="article-content">
                                <div class="article-meta">
                                    <span><i class="far fa-calendar"></i> 12 Mai 2023</span>
                                    <div class="article-author">
                                        <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Auteur" class="author-avatar">
                                        <span>Thomas Dubois</span>
                                    </div>
                                </div>
                                <h3>Pourquoi relire les classiques de la littérature française</h3>
                                <p>Exploration des œuvres intemporelles de la littérature française et de leur pertinence dans le monde moderne. De Victor Hugo à Albert Camus.</p>
                                <a href="#" class="read-more">Lire la suite <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>

                        <!-- Article 3 -->
                        <div class="article-card">
                            <div class="article-img">
                                <img src="https://images.unsplash.com/photo-1553729459-efe14ef6055d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Livre numérique">
                                <div class="article-category">Technologie</div>
                            </div>
                            <div class="article-content">
                                <div class="article-meta">
                                    <span><i class="far fa-calendar"></i> 8 Mai 2023</span>
                                    <div class="article-author">
                                        <img src="https://images.unsplash.com/photo-1472099645785-5658abf4ff4e?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Auteur" class="author-avatar">
                                        <span>Sophie Martin</span>
                                    </div>
                                </div>
                                <h3>Livre papier vs livre numérique : lequel choisir ?</h3>
                                <p>Comparaison détaillée des avantages et inconvénients des livres physiques et numériques pour vous aider à faire le bon choix selon vos besoins.</p>
                                <a href="#" class="read-more">Lire la suite <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>

                        <!-- Article 4 -->
                        <div class="article-card">
                            <div class="article-img">
                                <img src="https://images.unsplash.com/photo-1544716278-ca5e3f4abd8c?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Écrivains émergents">
                                <div class="article-category">Découverte</div>
                            </div>
                            <div class="article-content">
                                <div class="article-meta">
                                    <span><i class="far fa-calendar"></i> 2 Mai 2023</span>
                                    <div class="article-author">
                                        <img src="https://images.unsplash.com/photo-1580489944761-15a19d654956?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Auteur" class="author-avatar">
                                        <span>Claire Bernard</span>
                                    </div>
                                </div>
                                <h3>10 écrivains émergents à découvrir absolument en 2023</h3>
                                <p>Notre sélection des auteurs prometteurs qui marqueront la littérature contemporaine. Des voix nouvelles et originales à ne pas manquer.</p>
                                <a href="#" class="read-more">Lire la suite <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>

                        <!-- Article 5 -->
                        <div class="article-card">
                            <div class="article-img">
                                <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" alt="Organisation bibliothèque">
                                <div class="article-category">Organisation</div>
                            </div>
                            <div class="article-content">
                                <div class="article-meta">
                                    <span><i class="far fa-calendar"></i> 28 Avril 2023</span>
                                    <div class="article-author">
                                        <img src="https://images.unsplash.com/photo-1438761681033-6461ffad8d80?ixlib=rb-4.0.3&auto=format&fit=crop&w=100&q=80" alt="Auteur" class="author-avatar">
                                        <span>Émilie Rousseau</span>
                                    </div>
                                </div>
                                <h3>5 méthodes pour organiser sa bibliothèque personnelle</h3>
                                <p>Des idées créatives et pratiques pour classer et ranger votre collection de livres, que vous ayez 50 ou 500 ouvrages.</p>
                                <a href="#" class="read-more">Lire la suite <i class="fas fa-arrow-right"></i></a>
                            </div>
                        </div>
                    </div>

                   
                    <div class="pagination">
                        <a href="#" class="active">1</a>
                        <a href="#">2</a>
                        <a href="#">3</a>
                        <a href="#"><i class="fas fa-chevron-right"></i></a>
                    </div>
                </div>

               
                <div class="sidebar">
                    <!-- About Widget -->
                    <div class="sidebar-widget">
                        <h3>À propos du blog</h3>
                        <p>Le blog BookSwap est dédié aux passionnés de lecture. Nous partageons des conseils, des critiques et des actualités pour enrichir votre expérience littéraire.</p>
                    </div>

                
                    <div class="sidebar-widget">
                        <h3>Catégories</h3>
                        <ul class="categories-list">
                            <li><a href="#">Conseils de lecture <span class="category-count">12</span></a></li>
                            <li><a href="#">Critiques de livres <span class="category-count">8</span></a></li>
                            <li><a href="#">Actualités littéraires <span class="category-count">15</span></a></li>
                            <li><a href="#">Littérature classique <span class="category-count">7</span></a></li>
                            <li><a href="#">Auteurs émergents <span class="category-count">5</span></a></li>
                            <li><a href="#">Événements <span class="category-count">3</span></a></li>
                        </ul>
                    </div>

                    
                    <div class="sidebar-widget">
                        <h3>Articles populaires</h3>
                        <div class="popular-post">
                            <div class="popular-post-img">
                                <img src="https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Habitude de lecture">
                            </div>
                            <div class="popular-post-content">
                                <h4>Comment développer une habitude de lecture</h4>
                                <div class="popular-post-date">15 Mai 2023</div>
                            </div>
                        </div>
                        <div class="popular-post">
                            <div class="popular-post-img">
                                <img src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Bienfaits lecture">
                            </div>
                            <div class="popular-post-content">
                                <h4>Les bienfaits de la lecture sur la santé</h4>
                                <div class="popular-post-date">12 Mai 2023</div>
                            </div>
                        </div>
                        <div class="popular-post">
                            <div class="popular-post-img">
                                <img src="https://images.unsplash.com/photo-1516979187457-637abb4f9353?ixlib=rb-4.0.3&auto=format&fit=crop&w=200&q=80" alt="Littérature classique">
                            </div>
                            <div class="popular-post-content">
                                <h4>Relire les classiques français</h4>
                                <div class="popular-post-date">8 Mai 2023</div>
                            </div>
                        </div>
                    </div>

                  
                    <div class="sidebar-widget">
                        <h3>Tags</h3>
                        <div class="tags-container">
                            <a href="#" class="tag">Lecture</a>
                            <a href="#" class="tag">Conseils</a>
                            <a href="#" class="tag">Littérature</a>
                            <a href="#" class="tag">Critiques</a>
                            <a href="#" class="tag">Auteurs</a>
                            <a href="#" class="tag">Classiques</a>
                            <a href="#" class="tag">Événements</a>
                            <a href="#" class="tag">Communauté</a>
                        </div>
                    </div>

                   
                    <div class="sidebar-widget newsletter-widget">
                        <h3>Newsletter</h3>
                        <p>Abonnez-vous pour recevoir nos derniers articles directement dans votre boîte mail</p>
                        <form class="newsletter-form">
                            <input type="email" placeholder="Votre adresse e-mail" required>
                            <button type="submit">S'abonner</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>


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
                    <li><a href="blog.php">Blog</a></li>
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
       
        const menuToggle = document.getElementById('menuToggle');
        const mobileMenu = document.getElementById('mobileMenu');

        menuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
        });

        document.querySelectorAll('.mobile-menu a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('active');
            });
        });

       
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.navbar') && !event.target.closest('.menu-toggle')) {
                mobileMenu.classList.remove('active');
            }
        });

        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        
        const backToTop = document.getElementById('backToTop');
        
        backToTop.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });

      
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                backToTop.classList.add('show');
            } else {
                backToTop.classList.remove('show');
            }
        });

       
        window.addEventListener('scroll', () => {
            const cards = document.querySelectorAll('.article-card');
            const triggerBottom = window.innerHeight * 0.85;
            
            cards.forEach(card => {
                const cardTop = card.getBoundingClientRect().top;
                if(cardTop < triggerBottom) {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }
            });
        });

       
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.article-card');
            cards.forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            });
            
           
            setTimeout(() => {
                window.dispatchEvent(new Event('scroll'));
            }, 100);
        });

        
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.style.display = 'none';
            });
        });
    </script>
</body>
</html> 