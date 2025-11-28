<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);


if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'config.php';

$db = getDBConnection();
if (!$db) {
    die("Erreur de connexion à la base de données");
}


$isLoggedIn = false;
$username = '';
$isAdmin = false;

try {
    if (class_exists('AuthController')) {
        $auth = new AuthController($db);
        $isLoggedIn = $auth->isLoggedIn();
        if ($isLoggedIn) {
            $username = $_SESSION['username'] ?? '';
            $isAdmin = $auth->isAdmin();
        }
    } else {
       
        $isLoggedIn = isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
        $username = $_SESSION['username'] ?? '';
        $isAdmin = $_SESSION['is_admin'] ?? false;
    }
} catch (Exception $e) {
    
    error_log("Auth error: " . $e->getMessage());
    $isLoggedIn = false;
    $username = '';
    $isAdmin = false;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>À propos - BookSwap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
      
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-color: #2c3e50;
            --secondary-color: #f7941d;
            --accent-color: #0f75bc;
            --light-bg: #f8f9fa;
            --dark-text: #333;
            --light-text: #fff;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light-bg);
            color: var(--dark-text);
            line-height: 1.6;
            scroll-behavior: smooth;
            padding-top: 80px; /* Compensation pour navbar fixe */
        }

        
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            background: var(--primary-color);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            transition: var(--transition);
            height: 80px;
        }

        .navbar.scrolled {
            background: rgba(44, 62, 80, 0.98);
            backdrop-filter: blur(10px);
            height: 70px;
        }

        .logo img {
            height: 40px;
            width: auto;
        }

        /* NAVIGATION DESKTOP - VISIBLE SEULEMENT SUR DESKTOP */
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
            color: white;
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
            color: var(--secondary-color);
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
            color: white;
            border: 2px solid white;
        }

        .sign-up {
            background: var(--secondary-color);
            color: white;
            border: 2px solid var(--secondary-color);
        }

        .sign-in:hover {
            background: white;
            color: var(--primary-color);
            transform: translateY(-2px);
        }

        .sign-up:hover {
            background: #e6831a;
            border-color: #e6831a;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(246, 148, 29, 0.3);
        }

        .auth-buttons span {
            color: white;
            font-weight: 500;
            font-size: 0.9rem;
            white-space: nowrap;
        }

        /* MENU BURGER - VISIBLE SEULEMENT SUR MOBILE */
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

        /* MENU MOBILE - CACHÉ PAR DÉFAUT */
        .mobile-menu {
            display: none;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: var(--primary-color);
            flex-direction: column;
            padding: 1rem 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 1001;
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

        /* HERO SECTION */
        .about-hero {
            background: linear-gradient(135deg, rgba(15, 117, 188, 0.85), rgba(21, 58, 144, 0.85)), url('assets/img/about3.webp');
            background-size: cover;
            background-position: center;
            padding: 120px 5% 80px;
            text-align: center;
            color: white;
            margin-top: 0;
        }

        .about-hero h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .about-hero p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
            text-shadow: 1px 1px 2px rgba(0,0,0,0.3);
        }

        /* SECTIONS GÉNÉRALES */
        .about-section {
            padding: 80px 5%;
        }

        .about-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            gap: 4rem;
        }

        .about-text {
            flex: 1;
        }

        .about-text h2 {
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 1.5rem;
            position: relative;
        }

        .about-text h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .about-text p {
            font-size: 1.1rem;
            line-height: 1.7;
            margin-bottom: 1.5rem;
            color: #555;
        }

        .about-media {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .about-media img {
            width: 100%;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: var(--transition);
        }

        .about-media img:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
        }

        /* SECTION MISSION */
        .experience-section {
            padding: 80px 5%;
            background: #f7f9fc;
            text-align: center;
        }

        .experience-section h2 {
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 3rem;
            position: relative;
        }

        .experience-section h2::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .experience-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .experience-card {
            background: white;
            padding: 2.5rem 1.5rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: var(--transition);
            text-align: center;
        }

        .experience-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .experience-card i {
            font-size: 3rem;
            color: var(--accent-color);
            margin-bottom: 1.5rem;
        }

        .experience-card h3 {
            font-size: 1.3rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .experience-card p {
            color: #666;
            line-height: 1.6;
        }

        /* SECTION COMMENT ÇA MARCHE */
        .how-it-works-section {
            padding: 80px 5%;
            background: white;
        }

        .how-it-works-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            gap: 4rem;
            align-items: center;
        }

        .steps-container {
            flex: 1;
        }

        .steps-container h2 {
            font-size: 2.2rem;
            color: var(--primary-color);
            margin-bottom: 2rem;
            position: relative;
        }

        .steps-container h2::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 0;
            width: 60px;
            height: 4px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .step {
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            margin-bottom: 1.5rem;
            transition: var(--transition);
            border-left: 4px solid var(--accent-color);
        }

        .step:hover {
            transform: translateX(5px);
            background: var(--accent-color);
            color: white;
        }

        .step:hover h3 {
            color: white;
        }

        .step h3 {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .step p {
            color: #666;
        }

        .step:hover p {
            color: white;
        }

        .how-it-works-media {
            flex: 1;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .how-it-works-media img {
            width: 100%;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        /* SECTION TÉMOIGNAGES */
        .testimonials-section {
            padding: 80px 5%;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        }

        .testimonials-section h2 {
            text-align: center;
            font-size: 2.2rem;
            margin-bottom: 3rem;
            color: var(--primary-color);
            position: relative;
        }

        .testimonials-section h2::after {
            content: '';
            position: absolute;
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 4px;
            background: var(--secondary-color);
            border-radius: 2px;
        }

        .testimonials-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .testimonial-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: var(--transition);
        }

        .testimonial-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }

        .testimonial-card img {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            object-fit: cover;
            margin-bottom: 1rem;
            border: 3px solid var(--accent-color);
        }

        .testimonial-card h4 {
            font-size: 1.2rem;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }

        .testimonial-role {
            color: var(--accent-color);
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .rating {
            color: var(--secondary-color);
            margin-bottom: 1rem;
        }

        .testimonial-text {
            font-style: italic;
            color: #666;
            line-height: 1.6;
        }

        /* FOOTER */
        footer {
            background: var(--primary-color);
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

        /* RESPONSIVE DESIGN */
        @media (max-width: 1024px) {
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
        }

        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.8rem 5%;
                height: 70px;
            }

            /* CACHER LA NAVIGATION DESKTOP SUR MOBILE */
            .nav-desktop {
                display: none;
            }

            /* AFFICHER LE MENU BURGER SUR MOBILE */
            .menu-toggle {
                display: flex;
            }

            .about-hero {
                padding: 100px 5% 60px;
            }

            .about-hero h1 {
                font-size: 2.2rem;
            }

            .about-hero p {
                font-size: 1rem;
            }

            .about-container,
            .how-it-works-container {
                flex-direction: column;
                gap: 2rem;
            }

            .about-media,
            .how-it-works-media {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .about-hero h1 {
                font-size: 1.8rem;
            }

            .about-text h2,
            .experience-section h2,
            .testimonials-section h2,
            .steps-container h2 {
                font-size: 1.8rem;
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
                <a href="about.php" class="active">À propos</a>
                <a href="books.php">Catalogue</a>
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

        <!-- Menu Mobile - CACHÉ PAR DÉFAUT -->
        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Accueil</a>
            <a href="about.php" class="active">À propos</a>
            <a href="books.php">Catalogue</a>
            <a href="messages.php">Messages</a>
            <?php if($isLoggedIn): ?>
                <a href="profile.php">Profil</a>
            <?php endif; ?>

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

    
    <main>
        <!-- Hero Section -->
        <section class="about-hero">
            <h1>À propos de BookSwap</h1>
            <p>Découvrez notre mission, notre histoire et notre engagement pour une éducation plus accessible</p>
        </section>

        <!-- Notre Histoire -->
        <section class="about-section">
            <div class="about-container">
                <div class="about-text">
                    <h2>Notre Histoire</h2>
                    <p>
                        BookSwap est né en 2024 de la constatation simple que les étudiants dépensent des centaines d'euros chaque année en livres universitaires, alors que ces mêmes livres dorment sur les étagères une fois les cours terminés.
                    </p>
                    <p>
                        Fondé par un groupe d'étudiants passionnés, notre plateforme vise à créer une communauté solidaire où l'entraide et le partage remplacent la surconsommation.
                    </p>
                    <p>
                        Aujourd'hui, BookSwap rassemble des milliers d'étudiants à travers le Maroc, créant un réseau d'échange durable et écologique.
                    </p>
                </div>
                <div class="about-media">
                    <img src="assets/img/1.jpg" alt="Équipe BookSwap" />
                    <img src="assets/img/3.webp" alt="Réunion d'équipe" />
                </div>
            </div>
        </section>


        <section class="experience-section">
            <h2>Notre Mission</h2>
            <div class="experience-cards">
                <div class="experience-card">
                    <i class="fas fa-graduation-cap"></i>
                    <h3>Accessibilité</h3>
                    <p>Rendre l'éducation plus accessible pour tous les étudiants en réduisant les coûts des manuels universitaires.</p>
                </div>
                <div class="experience-card">
                    <i class="fas fa-recycle"></i>
                    <h3>Écologie</h3>
                    <p>Promouvoir une économie circulaire en donnant une seconde vie aux livres et en réduisant le gaspillage.</p>
                </div>
                <div class="experience-card">
                    <i class="fas fa-users"></i>
                    <h3>Communauté</h3>
                    <p>Créer des liens entre étudiants et favoriser l'entraide au sein de la communauté universitaire.</p>
                </div>
            </div>
        </section>

   
        <section class="how-it-works-section">
            <div class="how-it-works-container">
                <div class="steps-container">
                    <h2>Comment ça marche ?</h2>
                    <div class="step">
                        <h3>1. Inscription</h3>
                        <p>Créez votre compte étudiant en quelques minutes avec votre email universitaire</p>
                    </div>
                    <div class="step">
                        <h3>2. Ajoutez vos livres</h3>
                        <p>Proposez les livres que vous souhaitez partager, vendre ou échanger</p>
                    </div>
                    <div class="step">
                        <h3>3. Recherchez</h3>
                        <p>Trouvez les livres dont vous avez besoin grâce à notre catalogue intelligent</p>
                    </div>
                    <div class="step">
                        <h3>4. Échangez</h3>
                        <p>Contactez les propriétaires et organisez l'échange en toute sécurité</p>
                    </div>
                </div>
                <div class="how-it-works-media">
                    <img src="assets/img/bookswap.webp" alt="Processus d'échange" />
                    <img src="assets/img/bookswap2.jpeg" alt="Communauté BookSwap" />
                    <img src="assets/img/comment.png" alt="Interface BookSwap" />
                </div>
            </div>
        </section>

  
        <section class="testimonials-section">
            <h2>Ils utilisent BookSwap</h2>
            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <img src="assets/img/3.webp" alt="Marie" />
                    <h4>Marie D.</h4>
                    <p class="testimonial-role">Étudiante en Economie</p>
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"J'ai économisé plus de 200€ cette année grâce à BookSwap. Incroyable ! L'application est intuitive et la communauté est très réactive."</p>
                </div>
                <div class="testimonial-card">
                    <img src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Pierre" />
                    <h4>Pierre M.</h4>
                    <p class="testimonial-role">Étudiant en Informatique</p>
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="testimonial-text">"La communauté est géniale, j'ai rencontré des personnes formidables. En plus d'économiser, j'ai pu créer de véritables liens avec d'autres étudiants."</p>
                </div>
                <div class="testimonial-card">
                    <img src="https://images.unsplash.com/photo-1534751516642-a1af1ef26a56?ixlib=rb-1.2.1&auto=format&fit=crop&w=500&q=80" alt="Sophie" />
                    <h4>Sophie L.</h4>
                    <p class="testimonial-role">Étudiante en Droit</p>
                    <div class="rating">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">"Simple, efficace et écologique. Que demander de plus ? BookSwap m'a permis de réduire mon empreinte carbone tout en faisant des économies."</p>
                </div>
            </div>
        </section>
    </main>

    <!-- Footer -->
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

       
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.style.display = 'none';
            });
        });
    </script>
</body>
</html>