<?php
session_start();
require_once 'config.php';

$db = getDBConnection();

// Vérifier si AuthController existe, sinon créer une solution temporaire
if (!class_exists('AuthController')) {
    class AuthController {
        private $db;
        public function __construct($db) { $this->db = $db; }
        public function isLoggedIn() { return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']); }
    }
}

$auth = new AuthController($db);

// Rediriger si non connecté
if(!$auth->isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Vérifier si User existe, sinon créer une solution temporaire
if (!class_exists('User')) {
    class User {
        private $db;
        public function __construct($db) { $this->db = $db; }
        
        public function getStats($user_id) {
            try {
                // Livres proposés
                $books_query = "SELECT COUNT(*) as total_books FROM books WHERE owner_id = ?";
                $books_stmt = $this->db->prepare($books_query);
                $books_stmt->execute([$user_id]);
                $books_count = $books_stmt->fetch(PDO::FETCH_ASSOC);

                // Échanges réalisés
                $exchanges_query = "SELECT COUNT(*) as total_exchanges FROM exchanges 
                                  WHERE (borrower_id = ? OR lender_id = ?) AND status = 'completed'";
                $exchanges_stmt = $this->db->prepare($exchanges_query);
                $exchanges_stmt->execute([$user_id, $user_id]);
                $exchanges_count = $exchanges_stmt->fetch(PDO::FETCH_ASSOC);

                // Messages non lus
                $messages_query = "SELECT COUNT(*) as unread_messages FROM messages 
                                 WHERE receiver_id = ? AND is_read = 0";
                $messages_stmt = $this->db->prepare($messages_query);
                $messages_stmt->execute([$user_id]);
                $messages_count = $messages_stmt->fetch(PDO::FETCH_ASSOC);

                // Note moyenne de l'utilisateur
                $rating_query = "SELECT AVG(rating) as avg_rating FROM user_ratings 
                               WHERE rated_user_id = ?";
                $rating_stmt = $this->db->prepare($rating_query);
                $rating_stmt->execute([$user_id]);
                $rating_data = $rating_stmt->fetch(PDO::FETCH_ASSOC);

                return [
                    'total_books' => $books_count['total_books'] ?? 0,
                    'total_exchanges' => $exchanges_count['total_exchanges'] ?? 0,
                    'unread_messages' => $messages_count['unread_messages'] ?? 0,
                    'avg_rating' => $rating_data['avg_rating'] ? round($rating_data['avg_rating'], 1) : '4.8'
                ];
            } catch (PDOException $e) {
                error_log("Erreur stats dashboard: " . $e->getMessage());
                return [
                    'total_books' => 0, 
                    'total_exchanges' => 0,
                    'unread_messages' => 0,
                    'avg_rating' => '4.8'
                ];
            }
        }

        public function getRecentBooks($user_id, $limit = 5) {
            try {
                $query = "SELECT * FROM books WHERE owner_id = ? ORDER BY created_at DESC LIMIT ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$user_id, $limit]);
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Erreur livres récents: " . $e->getMessage());
                return [];
            }
        }

        public function getRecentMessages($user_id, $limit = 5) {
            try {
                $query = "SELECT m.*, u.username as sender_username, u.full_name as sender_name 
                         FROM messages m 
                         JOIN users u ON m.sender_id = u.id 
                         WHERE m.receiver_id = ? 
                         ORDER BY m.created_at DESC 
                         LIMIT ?";
                $stmt = $this->db->prepare($query);
                $stmt->execute([$user_id, $limit]);
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Erreur messages récents: " . $e->getMessage());
                return [];
            }
        }

        public function getBookSuggestions($user_id, $limit = 3) {
            try {
                // Récupérer les catégories préférées de l'utilisateur basées sur ses livres
                $preferred_categories_query = "
                    SELECT category, COUNT(*) as count 
                    FROM books 
                    WHERE owner_id = ? 
                    GROUP BY category 
                    ORDER BY count DESC 
                    LIMIT 3
                ";
                $preferred_stmt = $this->db->prepare($preferred_categories_query);
                $preferred_stmt->execute([$user_id]);
                $preferred_categories = $preferred_stmt->fetchAll(PDO::FETCH_COLUMN, 0);

                if (empty($preferred_categories)) {
                    // Si l'utilisateur n'a pas de préférences, afficher les livres populaires
                    $query = "
                        SELECT b.*, u.username as owner_username, u.full_name as owner_name,
                               COUNT(e.id) as exchange_count
                        FROM books b
                        JOIN users u ON b.owner_id = u.id
                        LEFT JOIN exchanges e ON b.id = e.book_id
                        WHERE b.owner_id != ? AND b.is_available = 1
                        GROUP BY b.id
                        ORDER BY exchange_count DESC, b.created_at DESC
                        LIMIT ?
                    ";
                    $stmt = $this->db->prepare($query);
                    $stmt->execute([$user_id, $limit]);
                } else {
                    // Afficher les livres des catégories préférées
                    $placeholders = str_repeat('?,', count($preferred_categories) - 1) . '?';
                    $query = "
                        SELECT b.*, u.username as owner_username, u.full_name as owner_name
                        FROM books b
                        JOIN users u ON b.owner_id = u.id
                        WHERE b.owner_id != ? AND b.is_available = 1 
                        AND b.category IN ($placeholders)
                        ORDER BY b.created_at DESC
                        LIMIT ?
                    ";
                    $params = array_merge([$user_id], $preferred_categories, [$limit]);
                    $stmt = $this->db->prepare($query);
                    $stmt->execute($params);
                }
                
                return $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                error_log("Erreur suggestions: " . $e->getMessage());
                return [];
            }
        }
    }
}

$user_model = new User($db);

// Récupérer les statistiques
$stats = $user_model->getStats($user_id);

// Récupérer les livres de l'utilisateur
$recent_books = $user_model->getRecentBooks($user_id, 5);

// Récupérer les messages récents
$recent_messages = $user_model->getRecentMessages($user_id, 5);

// Récupérer les suggestions de livres
$book_suggestions = $user_model->getBookSuggestions($user_id, 3);

// Variables d'authentification
$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? '';
$isAdmin = $_SESSION['is_admin'] ?? false;
$full_name = $_SESSION['full_name'] ?? $username;

// Récupérer le compteur du panier
$cart_count = isset($_SESSION['cart']) ? count($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Tableau de bord | BookSwap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        /* RESET ET VARIABLES IDENTIQUES AUX AUTRES PAGES */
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

        /* NAVIGATION TRANSPARENTE IDENTIQUE */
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

        /* STYLES SPÉCIFIQUES AU DASHBOARD */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
            color: white;
            padding: 100px 5% 80px;
            text-align: center;
            margin-top: -80px;
        }

        .dashboard-header h1 {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 1rem;
        }

        .dashboard-header p {
            font-size: 1.3rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
            margin: 60px 0;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 40px 30px;
            text-align: center;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }

        .stat-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }

        .stat-card i {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 20px;
        }

        .stat-card h3 {
            font-size: 3rem;
            font-weight: 800;
            color: var(--dark-color);
            margin-bottom: 10px;
        }

        .stat-card p {
            color: #666;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .dashboard-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin: 40px 0;
            box-shadow: var(--shadow);
            border: 1px solid #e2e8f0;
        }

        .dashboard-section h2 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .dashboard-section h2 a {
            font-size: 1rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .dashboard-section h2 a:hover {
            color: var(--secondary-color);
        }

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            background: var(--light-color);
            border: 2px solid transparent;
            border-radius: 15px;
            text-decoration: none;
            color: var(--dark-color);
            transition: var(--transition);
            font-weight: 600;
        }

        .action-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
            transform: translateY(-5px);
        }

        .action-btn i {
            font-size: 1.5rem;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 40px 0;
        }

        @media (max-width: 968px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        .message-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
            transition: var(--transition);
        }

        .message-item:hover {
            background: var(--light-color);
        }

        .message-item:last-child {
            border-bottom: none;
        }

        .message-item img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #e2e8f0;
        }

        .message-content {
            flex: 1;
        }

        .message-content h4 {
            font-size: 1.1rem;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .message-content p {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }

        .message-time {
            font-size: 0.8rem;
            color: #999;
            white-space: nowrap;
        }

        .unread-dot {
            width: 12px;
            height: 12px;
            background: var(--secondary-color);
            border-radius: 50%;
            margin-left: 10px;
        }

        .book-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 20px;
            border-bottom: 1px solid #e2e8f0;
            transition: var(--transition);
        }

        .book-item:hover {
            background: var(--light-color);
        }

        .book-item:last-child {
            border-bottom: none;
        }

        .book-item img {
            width: 50px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #e2e8f0;
        }

        .book-content {
            flex: 1;
        }

        .book-content h4 {
            font-size: 1.1rem;
            color: var(--dark-color);
            margin-bottom: 5px;
        }

        .book-content p {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }

        .book-type-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .book-type-badge.vente {
            background: #e74c3c;
            color: white;
        }

        .book-type-badge.prêt {
            background: #27ae60;
            color: white;
        }

        .book-type-badge.échange, .book-type-badge.echange {
            background: var(--primary-color);
            color: white;
        }

        .book-type-badge.gratuit {
            background: #f39c12;
            color: white;
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #ccc;
        }

        .empty-state h4 {
            font-size: 1.3rem;
            margin-bottom: 10px;
            color: var(--dark-color);
        }

        .btn-primary {
            display: inline-block;
            padding: 12px 25px;
            background: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 25px;
            font-weight: 600;
            transition: var(--transition);
            margin-top: 15px;
        }

        .btn-primary:hover {
            background: #0d5a9d;
            transform: translateY(-2px);
        }

        .suggestions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 30px;
            margin-top: 30px;
        }

        .suggestion-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            border: 1px solid #e2e8f0;
        }

        .suggestion-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .suggestion-image {
            height: 200px;
            overflow: hidden;
            position: relative;
        }

        .suggestion-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: var(--transition);
        }

        .suggestion-card:hover .suggestion-image img {
            transform: scale(1.1);
        }

        .suggestion-badge {
            position: absolute;
            top: 15px;
            left: 15px;
        }

        .suggestion-content {
            padding: 20px;
        }

        .suggestion-content h3 {
            font-size: 1.3rem;
            color: var(--dark-color);
            margin-bottom: 10px;
        }

        .suggestion-content .book-author {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 8px;
        }

        .suggestion-content .book-condition {
            color: #888;
            font-size: 0.8rem;
            margin-bottom: 15px;
        }

        .btn-show {
            display: inline-block;
            padding: 8px 20px;
            background: transparent;
            color: var(--primary-color);
            border: 2px solid var(--primary-color);
            border-radius: 20px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.9rem;
        }

        .btn-show:hover {
            background: var(--primary-color);
            color: white;
        }

        /* FOOTER IDENTIQUE */
        footer {
            background: var(--dark-color);
            color: white;
            padding: 50px 5% 30px;
            margin-top: 80px;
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
        @media (max-width: 768px) {
            .navbar {
                padding: 0.8rem 4%;
                height: 70px;
                background: rgba(15, 23, 42, 0.3) !important;
            }

            .navbar.scrolled {
                background: rgba(44, 62, 80, 0.98) !important;
            }

            .nav-desktop {
                display: none;
            }

            .menu-toggle {
                display: flex;
            }

            .dashboard-header {
                padding: 120px 4% 60px;
            }

            .dashboard-header h1 {
                font-size: 2.5rem;
            }

            .dashboard-header p {
                font-size: 1.1rem;
            }

            .dashboard-section {
                padding: 30px 25px;
                margin: 30px 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 20px;
                margin: 40px 0;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            .suggestions-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .dashboard-header h1 {
                font-size: 2rem;
            }

            .dashboard-section {
                padding: 25px 20px;
            }

            .dashboard-section h2 {
                font-size: 1.5rem;
                flex-direction: column;
                gap: 10px;
                align-items: flex-start;
            }

            .stat-card {
                padding: 30px 20px;
            }

            .stat-card h3 {
                font-size: 2.5rem;
            }

            .action-btn {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation Transparente Identique aux autres pages -->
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
                <a href="blog.php">Blog</a>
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
                    <a href="dashboard.php" class="sign-in active">Dashboard</a>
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
            <a href="index.php">Accueil</a>
            <a href="about.php">À propos</a>
            <a href="books.php">Catalogue</a>
            <a href="blog.php">Blog</a>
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
                        <a href="dashboard.php" class="sign-in active">Dashboard</a>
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
        <!-- Header Dashboard -->
        <section class="dashboard-header">
            <div class="container">
                <h1>Tableau de bord</h1>
                <p>Bienvenue dans votre espace personnel, <?php echo htmlspecialchars($full_name); ?> !</p>
            </div>
        </section>

        <div class="container">
            <!-- Statistiques -->
            <section>
                <div class="stats-grid">
                    <div class="stat-card">
                        <i class="fas fa-book"></i>
                        <h3><?php echo $stats['total_books']; ?></h3>
                        <p>Livres proposés</p>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-exchange-alt"></i>
                        <h3><?php echo $stats['total_exchanges']; ?></h3>
                        <p>Échanges réalisés</p>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-comments"></i>
                        <h3><?php echo $stats['unread_messages']; ?></h3>
                        <p>Messages non lus</p>
                    </div>
                    
                    <div class="stat-card">
                        <i class="fas fa-star"></i>
                        <h3><?php echo $stats['avg_rating']; ?>/5</h3>
                        <p>Note moyenne</p>
                    </div>
                </div>
            </section>

            <!-- Actions rapides -->
            <section class="dashboard-section">
                <h2>Actions rapides</h2>
                <div class="quick-actions">
                    <a href="books.php" class="action-btn">
                        <i class="fas fa-search"></i>
                        <span>Parcourir les livres</span>
                    </a>
                    
                    <a href="add-book.php" class="action-btn">
                        <i class="fas fa-plus"></i>
                        <span>Ajouter un livre</span>
                    </a>
                    
                    <a href="messages.php" class="action-btn">
                        <i class="fas fa-envelope"></i>
                        <span>Voir mes messages</span>
                    </a>
                    
                    <a href="profile.php" class="action-btn">
                        <i class="fas fa-user-edit"></i>
                        <span>Modifier mon profil</span>
                    </a>
                </div>
            </section>

            <div class="dashboard-grid">
                <!-- Mes livres récents -->
                <section class="dashboard-section">
                    <h2>
                        <span>Mes livres récents</span>
                        <a href="my-books.php">Voir tout <i class="fas fa-arrow-right"></i></a>
                    </h2>
                    
                    <?php if(empty($recent_books)): ?>
                        <div class="empty-state">
                            <i class="fas fa-book-open"></i>
                            <h4>Vous n'avez pas encore de livres</h4>
                            <p>Commencez par ajouter votre premier livre à partager</p>
                            <a href="add-book.php" class="btn-primary">Ajouter un livre</a>
                        </div>
                    <?php else: ?>
                        <div>
                            <?php foreach($recent_books as $book_item): ?>
                                <?php 
                                $book_title = $book_item['title'] ?? 'Titre non disponible';
                                $book_type = $book_item['type'] ?? 'échange';
                                $book_price = $book_item['price'] ?? '0';
                                $book_image = !empty($book_item['image']) ? $book_item['image'] : 'assets/img/default-book.jpg';
                                ?>
                                <div class="book-item">
                                    <img src="<?php echo htmlspecialchars($book_image); ?>" 
                                         alt="<?php echo htmlspecialchars($book_title); ?>"
                                         onerror="this.onerror=null; this.src='assets/img/default-book.jpg'" />
                                    <div class="book-content">
                                        <h4><?php echo htmlspecialchars($book_title); ?></h4>
                                        <p>Type: <?php echo htmlspecialchars($book_type); ?></p>
                                    </div>
                                    <span class="book-type-badge <?php echo htmlspecialchars($book_type); ?>">
                                        <?php 
                                        if ($book_type === 'vente') {
                                            echo htmlspecialchars($book_price) . ' DH';
                                        } elseif ($book_type === 'prêt') {
                                            echo 'Prêt';
                                        } else {
                                            echo 'Échange';
                                        }
                                        ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Messages récents -->
                <section class="dashboard-section">
                    <h2>
                        <span>Messages récents</span>
                        <a href="messages.php">Voir tout <i class="fas fa-arrow-right"></i></a>
                    </h2>
                    
                    <?php if(empty($recent_messages)): ?>
                        <div class="empty-state">
                            <i class="fas fa-comments"></i>
                            <h4>Aucun message pour le moment</h4>
                            <p>Vous n'avez pas encore reçu de messages</p>
                        </div>
                    <?php else: ?>
                        <div>
                            <?php foreach($recent_messages as $message): ?>
                                <?php
                                $sender_name = $message['sender_name'] ?? $message['sender_username'] ?? 'Expéditeur inconnu';
                                $message_content = $message['content'] ?? 'Aucun contenu';
                                $message_time = $message['created_at'] ?? date('H:i');
                                $is_read = $message['is_read'] ?? false;
                                ?>
                                <div class="message-item">
                                    <img src="assets/img/user1.jpg" alt="<?php echo htmlspecialchars($sender_name); ?>" />
                                    <div class="message-content">
                                        <h4><?php echo htmlspecialchars($sender_name); ?></h4>
                                        <p><?php echo substr(htmlspecialchars($message_content), 0, 50); ?>...</p>
                                    </div>
                                    <span class="message-time"><?php echo date('H:i', strtotime($message_time)); ?></span>
                                    <?php if(!$is_read): ?>
                                        <div class="unread-dot"></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Suggestions de livres -->
            <section class="dashboard-section">
                <h2>Livres qui pourraient vous intéresser</h2>
                <div class="suggestions-grid">
                    <?php if(empty($book_suggestions)): ?>
                        <div class="empty-state" style="grid-column: 1 / -1;">
                            <i class="fas fa-book"></i>
                            <h4>Aucune suggestion pour le moment</h4>
                            <p>Explorez le catalogue pour découvrir des livres intéressants</p>
                            <a href="books.php" class="btn-primary">Explorer le catalogue</a>
                        </div>
                    <?php else: ?>
                        <?php foreach($book_suggestions as $suggestion): ?>
                            <?php
                            $book_title = $suggestion['title'] ?? 'Titre non disponible';
                            $book_author = $suggestion['author'] ?? 'Auteur inconnu';
                            $book_type = $suggestion['type'] ?? 'échange';
                            $book_price = $suggestion['price'] ?? '0';
                            $book_image = !empty($suggestion['image']) ? $suggestion['image'] : 'assets/img/default-book.jpg';
                            $book_condition = $suggestion['condition'] ?? 'Bon état';
                            $book_id = $suggestion['id'] ?? '#';
                            ?>
                            <div class="suggestion-card">
                                <div class="suggestion-image">
                                    <img src="<?php echo htmlspecialchars($book_image); ?>" 
                                         alt="<?php echo htmlspecialchars($book_title); ?>"
                                         onerror="this.onerror=null; this.src='assets/img/default-book.jpg'" />
                                    <div class="suggestion-badge">
                                        <span class="book-type-badge <?php echo htmlspecialchars($book_type); ?>">
                                            <?php 
                                            if ($book_type === 'vente') {
                                                echo htmlspecialchars($book_price) . ' DH';
                                            } elseif ($book_type === 'prêt') {
                                                echo 'Prêt';
                                            } else {
                                                echo 'Échange';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                </div>
                                <div class="suggestion-content">
                                    <h3><?php echo htmlspecialchars($book_title); ?></h3>
                                    <p class="book-author"><?php echo htmlspecialchars($book_author); ?></p>
                                    <p class="book-condition">État: <?php echo htmlspecialchars($book_condition); ?></p>
                                    <a href="book-details.php?id=<?php echo $book_id; ?>" class="btn-show">Voir détails</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- Footer Identique aux autres pages -->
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

        // Animation des cartes au défilement
        window.addEventListener('scroll', () => {
            const cards = document.querySelectorAll('.stat-card, .suggestion-card');
            const triggerBottom = window.innerHeight * 0.85;
            
            cards.forEach(card => {
                const cardTop = card.getBoundingClientRect().top;
                if(cardTop < triggerBottom) {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }
            });
        });

        // Initialisation de l'animation
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.stat-card, .suggestion-card');
            cards.forEach(card => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
            });
            
            // Déclencher l'animation initiale
            setTimeout(() => {
                window.dispatchEvent(new Event('scroll'));
            }, 100);
        });

        // Gestion des erreurs d'images
        document.querySelectorAll('img').forEach(img => {
            img.addEventListener('error', function() {
                this.src = 'assets/img/default-book.jpg';
            });
        });
    </script>
</body>
</html>