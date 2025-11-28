<?php
session_start();
require_once 'config.php';

$db = getDBConnection();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$user_data = [];
$user_books = [];
$selected_book = null;
$user_history = [];

// Récupérer les données de l'utilisateur
try {
    $user_query = "SELECT * FROM users WHERE id = ?";
    $user_stmt = $db->prepare($user_query);
    $user_stmt->execute([$user_id]);
    $user_data = $user_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user_data) {
        header("Location: login.php");
        exit();
    }
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des données utilisateur: " . $e->getMessage());
}

// Récupérer les livres de l'utilisateur
try {
    $books_query = "SELECT * FROM books WHERE owner_id = ? ORDER BY created_at DESC";
    $books_stmt = $db->prepare($books_query);
    $books_stmt->execute([$user_id]);
    $user_books = $books_stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des livres: " . $e->getMessage());
}

// Récupérer l'historique complet (transactions + actions sur les livres)
try {
    // Historique des transactions
    $transactions_query = "SELECT 
        t.*,
        b.title as book_title,
        b.author as book_author,
        b.image as book_image,
        u_seller.username as seller_username,
        u_seller.full_name as seller_full_name,
        u_buyer.username as buyer_username,
        u_buyer.full_name as buyer_full_name,
        'transaction' as history_type
    FROM transactions t
    LEFT JOIN books b ON t.book_id = b.id
    LEFT JOIN users u_seller ON t.seller_id = u_seller.id
    LEFT JOIN users u_buyer ON t.buyer_id = u_buyer.id
    WHERE t.seller_id = ? OR t.buyer_id = ?";
    
    // Historique des actions sur les livres
    $book_actions_query = "SELECT 
        ba.*,
        b.title as book_title,
        b.author as book_author,
        b.image as book_image,
        'book_action' as history_type
    FROM book_actions ba
    LEFT JOIN books b ON ba.book_id = b.id
    WHERE ba.user_id = ?";
    
    // Combiner les deux requêtes avec UNION
    $history_query = "($transactions_query) UNION ALL ($book_actions_query) ORDER BY created_at DESC LIMIT 30";
    
    $history_stmt = $db->prepare($history_query);
    $history_stmt->execute([$user_id, $user_id, $user_id]);
    $user_history = $history_stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération de l'historique: " . $e->getMessage());
    $user_history = [];
}

// Fonction pour logger les actions sur les livres
function logBookAction($db, $user_id, $book_id, $action_type, $details = null) {
    try {
        $query = "INSERT INTO book_actions (user_id, book_id, action_type, details, created_at) 
                 VALUES (?, ?, ?, ?, NOW())";
        $stmt = $db->prepare($query);
        $stmt->execute([$user_id, $book_id, $action_type, $details]);
        return true;
    } catch(PDOException $e) {
        error_log("Erreur lors du logging de l'action: " . $e->getMessage());
        return false;
    }
}

// Calculer les vraies statistiques
$stats_books = count($user_books);
$stats_exchanges = 0;
$stats_sales = 0;
$stats_loans = 0;

foreach($user_history as $item) {
    if($item['history_type'] === 'transaction') {
        if($item['type'] === 'échange') {
            $stats_exchanges++;
        } elseif($item['type'] === 'vente') {
            $stats_sales++;
        } elseif($item['type'] === 'prêt') {
            $stats_loans++;
        }
    }
}

// Récupérer les détails d'un livre spécifique pour la vue détaillée
if (isset($_GET['view_book'])) {
    $book_id = $_GET['view_book'];
    try {
        $book_query = "SELECT b.*, u.username, u.full_name, u.profile_picture 
                      FROM books b 
                      JOIN users u ON b.owner_id = u.id 
                      WHERE b.id = ?";
        $book_stmt = $db->prepare($book_query);
        $book_stmt->execute([$book_id]);
        $selected_book = $book_stmt->fetch(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Erreur lors de la récupération du livre: " . $e->getMessage());
    }
}

// Récupérer les données d'un livre pour la modification
if (isset($_GET['edit_book'])) {
    $book_id = $_GET['edit_book'];
    try {
        $book_query = "SELECT * FROM books WHERE id = ? AND owner_id = ?";
        $book_stmt = $db->prepare($book_query);
        $book_stmt->execute([$book_id, $user_id]);
        $selected_book = $book_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$selected_book) {
            $_SESSION['error_message'] = "Livre non trouvé ou vous n'avez pas la permission de le modifier.";
        }
    } catch(PDOException $e) {
        error_log("Erreur lors de la récupération du livre: " . $e->getMessage());
    }
}

// Gestion de la suppression d'un livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book'])) {
    $book_id = $_POST['book_id'];
    
    try {
        // Vérifier que le livre appartient bien à l'utilisateur
        $check_query = "SELECT * FROM books WHERE id = ? AND owner_id = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$book_id, $user_id]);
        $book = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($book) {
            // Logger l'action de suppression
            logBookAction($db, $user_id, $book_id, 'suppression', "Livre '{$book['title']}' supprimé");
            
            $delete_query = "DELETE FROM books WHERE id = ? AND owner_id = ?";
            $delete_stmt = $db->prepare($delete_query);
            $delete_stmt->execute([$book_id, $user_id]);
            
            $_SESSION['success_message'] = "Livre supprimé avec succès!";
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Livre non trouvé ou vous n'avez pas la permission de le supprimer.";
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de la suppression du livre: " . $e->getMessage();
    }
}

// Gestion de la mise à jour d'un livre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_book'])) {
    $book_id = $_POST['book_id'];
    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $type = $_POST['type'] ?? '';
    $price = $_POST['price'] ?? '';
    $condition = $_POST['condition'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $image_path = null;
    
    try {
        // Vérifier que le livre appartient bien à l'utilisateur
        $check_query = "SELECT * FROM books WHERE id = ? AND owner_id = ?";
        $check_stmt = $db->prepare($check_query);
        $check_stmt->execute([$book_id, $user_id]);
        $book = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($book) {
            // Gestion de l'upload de l'image
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
                $file_type = $_FILES['image']['type'];
                
                if (in_array($file_type, $allowed_types)) {
                    $upload_dir = 'assets/uploads/books/';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    
                    $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $filename = 'book_' . $user_id . '_' . time() . '.' . $file_extension;
                    $file_path = $upload_dir . $filename;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                        $image_path = $file_path;
                    }
                }
            }
            
            // Logger l'action de modification
            $changes = [];
            if ($book['title'] != $title) $changes[] = "titre";
            if ($book['author'] != $author) $changes[] = "auteur";
            if ($book['type'] != $type) $changes[] = "type de transaction";
            if ($book['price'] != $price) $changes[] = "prix";
            if ($book['condition'] != $condition) $changes[] = "état";
            if ($book['category'] != $category) $changes[] = "catégorie";
            if ($image_path) $changes[] = "image";
            
            if (!empty($changes)) {
                $details = "Modification: " . implode(", ", $changes);
                logBookAction($db, $user_id, $book_id, 'modification', $details);
            }
            
            // Mise à jour avec ou sans image
            if ($image_path) {
                $update_query = "UPDATE books SET title = ?, author = ?, type = ?, price = ?, `condition` = ?, category = ?, description = ?, image = ?, updated_at = NOW() WHERE id = ? AND owner_id = ?";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([$title, $author, $type, $price, $condition, $category, $description, $image_path, $book_id, $user_id]);
            } else {
                $update_query = "UPDATE books SET title = ?, author = ?, type = ?, price = ?, `condition` = ?, category = ?, description = ?, updated_at = NOW() WHERE id = ? AND owner_id = ?";
                $update_stmt = $db->prepare($update_query);
                $update_stmt->execute([$title, $author, $type, $price, $condition, $category, $description, $book_id, $user_id]);
            }
            
            $_SESSION['success_message'] = "Livre mis à jour avec succès!";
            header("Location: profile.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Livre non trouvé ou vous n'avez pas la permission de le modifier.";
        }
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de la mise à jour du livre: " . $e->getMessage();
    }
}

// Gestion de l'ajout d'un livre (depuis le modal)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_book'])) {
    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $type = $_POST['type'] ?? '';
    $price = $_POST['price'] ?? '';
    $condition = $_POST['condition'] ?? '';
    $category = $_POST['category'] ?? '';
    $description = $_POST['description'] ?? '';
    $image_path = null;
    
    // Gestion de l'upload de l'image
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'assets/uploads/books/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $filename = 'book_' . $user_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $file_path)) {
                $image_path = $file_path;
            } else {
                $_SESSION['error_message'] = "Erreur lors du téléchargement de l'image du livre";
                header("Location: profile.php");
                exit();
            }
        } else {
            $_SESSION['error_message'] = "Format d'image non supporté pour le livre";
            header("Location: profile.php");
            exit();
        }
    }
    
    try {
        $insert_query = "INSERT INTO books (owner_id, title, author, type, price, `condition`, category, description, image, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->execute([$user_id, $title, $author, $type, $price, $condition, $category, $description, $image_path]);
        
        $new_book_id = $db->lastInsertId();
        
        // Logger l'action d'ajout
        logBookAction($db, $user_id, $new_book_id, 'ajout', "Nouveau livre '{$title}' ajouté");
        
        $_SESSION['success_message'] = "Livre ajouté avec succès!";
        header("Location: profile.php");
        exit();
        
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de l'ajout du livre: " . $e->getMessage();
    }
}

// Gestion de la mise à jour du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $full_name = $_POST['full_name'] ?? '';
        $email = $_POST['email'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $address = $_POST['address'] ?? '';
        
        try {
            $update_query = "UPDATE users SET full_name = ?, email = ?, phone = ?, address = ? WHERE id = ?";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$full_name, $email, $phone, $address, $user_id]);
            
            $_SESSION['success_message'] = "Profil mis à jour avec succès!";
            header("Location: profile.php");
            exit();
        } catch(PDOException $e) {
            $_SESSION['error_message'] = "Erreur lors de la mise à jour du profil: " . $e->getMessage();
        }
    }
    
    // Gestion de la photo de profil
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === 0) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $file_type = $_FILES['profile_picture']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $upload_dir = 'assets/uploads/profiles/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = pathinfo($_FILES['profile_picture']['name'], PATHINFO_EXTENSION);
            $filename = 'profile_' . $user_id . '_' . time() . '.' . $file_extension;
            $file_path = $upload_dir . $filename;
            
            if (move_uploaded_file($_FILES['profile_picture']['tmp_name'], $file_path)) {
                try {
                    $update_pic_query = "UPDATE users SET profile_picture = ? WHERE id = ?";
                    $update_pic_stmt = $db->prepare($update_pic_query);
                    $update_pic_stmt->execute([$file_path, $user_id]);
                    
                    $_SESSION['success_message'] = "Photo de profil mise à jour avec succès!";
                    header("Location: profile.php");
                    exit();
                } catch(PDOException $e) {
                    $_SESSION['error_message'] = "Erreur lors de la mise à jour de la photo: " . $e->getMessage();
                }
            } else {
                $_SESSION['error_message'] = "Erreur lors du téléchargement de l'image";
            }
        } else {
            $_SESSION['error_message'] = "Format de fichier non supporté";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil - BookSwap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* NAVIGATION RESPONSIVE */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 5%;
            background: rgba(15, 23, 42, 0.95) !important;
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
            height: 70px;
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

        /* Profile Section */
        .profile-section {
            padding: 40px 0 80px;
        }

        .profile-header {
            background: linear-gradient(135deg, var(--primary-color), #1a2f4a);
            color: var(--white);
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 30px;
            position: relative;
            overflow: hidden;
        }

        .profile-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            transform: translate(30%, -30%);
        }

        .profile-avatar {
            position: relative;
            z-index: 2;
        }

        .profile-avatar img {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--white);
            box-shadow: var(--shadow);
        }

        .change-photo-btn {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: var(--secondary-color);
            color: var(--white);
            width: 35px;
            height: 35px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: var(--transition);
            border: 2px solid var(--white);
        }

        .change-photo-btn:hover {
            background: #a24513;
            transform: scale(1.1);
        }

        .profile-info h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            color: var(--white);
        }

        .profile-info p {
            opacity: 0.9;
            margin-bottom: 5px;
        }

        .member-since {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 10px;
            font-size: 0.9rem;
            opacity: 0.8;
        }

        .profile-content {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 30px;
        }

        .profile-sidebar {
            background: var(--white);
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            height: fit-content;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 30px;
        }

        .stat-item {
            text-align: center;
            padding: 15px;
            background: var(--light-color);
            border-radius: 10px;
            transition: var(--transition);
        }

        .stat-item:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow);
        }

        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--primary-color);
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            color: #666;
        }

        .quick-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .action-btn {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 15px;
            background: var(--light-color);
            border: none;
            border-radius: 8px;
            cursor: pointer;
            transition: var(--transition);
            font-size: 0.95rem;
            color: var(--text-color);
        }

        .action-btn:hover {
            background: var(--primary-color);
            color: var(--white);
            transform: translateX(5px);
        }

        .action-btn i {
            width: 20px;
            text-align: center;
        }

        .profile-main {
            display: flex;
            flex-direction: column;
            gap: 30px;
        }

        .profile-card {
            background: var(--white);
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light-color);
        }

        .card-header h2 {
            color: var(--primary-color);
            font-size: 1.5rem;
        }

        .btn {
            padding: 10px 25px;
            border-radius: 8px;
            font-weight: 600;
            transition: var(--transition);
            cursor: pointer;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: var(--secondary-color);
            color: var(--white);
        }

        .btn-primary:hover {
            background: #a24513;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: var(--primary-color);
            color: var(--white);
        }

        .btn-secondary:hover {
            background: #152a41;
            transform: translateY(-2px);
        }

        .btn-danger {
            background: #e74c3c;
            color: var(--white);
        }

        .btn-danger:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-color);
        }

        input, textarea, select {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 1rem;
            transition: var(--transition);
            font-family: inherit;
        }

        input:focus, textarea:focus, select:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(33, 62, 94, 0.1);
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 25px;
        }

        .book-card {
            background: var(--white);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: var(--transition);
            position: relative;
        }

        .book-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.15);
        }

        .book-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
        }

        .book-badge {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .badge-sale {
            background: #ff4757;
            color: white;
        }

        .badge-exchange {
            background: #2ed573;
            color: white;
        }

        .badge-loan {
            background: #3742fa;
            color: white;
        }

        .badge-donation {
            background: #ffa502;
            color: white;
        }

        .book-content {
            padding: 20px;
        }

        .book-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--dark-color);
            line-height: 1.3;
        }

        .book-author {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 10px;
        }

        .book-price {
            font-size: 1.2rem;
            font-weight: 700;
            color: var(--secondary-color);
            margin-bottom: 15px;
        }

        .book-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 0.85rem;
            flex: 1;
            text-align: center;
            min-width: 80px;
        }

        .btn-outline {
            background: transparent;
            border: 2px solid var(--primary-color);
            color: var(--primary-color);
        }

        .btn-outline:hover {
            background: var(--primary-color);
            color: var(--white);
        }

        .no-books {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .no-books i {
            font-size: 4rem;
            margin-bottom: 20px;
            color: #ccc;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 2000;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            background: var(--white);
            border-radius: 15px;
            padding: 30px;
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .close-modal {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #666;
        }

        .file-upload {
            border: 2px dashed #ddd;
            border-radius: 8px;
            padding: 40px 20px;
            text-align: center;
            cursor: pointer;
            transition: var(--transition);
        }

        .file-upload:hover {
            border-color: var(--primary-color);
        }

        .file-upload i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 15px;
        }

        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin: 20px auto;
            display: none;
            border-radius: 8px;
        }

        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Book detail styles */
        .book-detail {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            align-items: start;
        }

        .book-detail-image {
            width: 100%;
            border-radius: 10px;
            box-shadow: var(--shadow);
        }

        .book-detail-info h3 {
            font-size: 1.8rem;
            margin-bottom: 10px;
            color: var(--dark-color);
        }

        .book-detail-meta {
            display: flex;
            gap: 20px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            color: #666;
            font-size: 0.9rem;
        }

        .book-description-full {
            line-height: 1.8;
            color: #555;
        }

        .owner-info {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #eee;
        }

        .owner-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
        }

        /* Delete confirmation modal */
        .delete-modal .modal-content {
            max-width: 400px;
        }

        .delete-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 20px;
        }

        /* Styles pour l'historique */
        .history-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .history-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            background: var(--light-color);
            border-radius: 10px;
            transition: var(--transition);
        }

        .history-item:hover {
            transform: translateX(5px);
            box-shadow: var(--shadow);
        }

        .history-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .history-info {
            flex: 1;
        }

        .history-info h4 {
            margin-bottom: 5px;
            color: var(--dark-color);
        }

        .history-meta {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
        }

        .transaction-type {
            font-weight: 600;
            color: var(--primary-color);
        }

        .transaction-price {
            font-weight: 700;
            color: var(--secondary-color);
            font-size: 1.1rem;
        }

        .history-status {
            text-align: right;
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-completed {
            background: #2ed573;
            color: white;
        }

        .status-pending {
            background: #ffa502;
            color: white;
        }

        .status-cancelled {
            background: #ff4757;
            color: white;
        }

        .status-in-progress {
            background: #3742fa;
            color: white;
        }

        /* Couleurs pour les actions sur les livres */
        .action-ajout {
            background: #2ed573;
        }

        .action-modification {
            background: #3742fa;
        }

        .action-suppression {
            background: #ff4757;
        }

        .action-vente {
            background: #ffa502;
        }

        .action-échange {
            background: #8e44ad;
        }

        .action-prêt {
            background: #3498db;
        }

        /* Modal historique complet */
        .history-modal .modal-content {
            max-width: 800px;
        }

        .full-history-list {
            max-height: 60vh;
            overflow-y: auto;
        }

        .transaction-notes {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
            font-style: italic;
        }

        .action-details {
            font-size: 0.85rem;
            color: #666;
            margin-top: 5px;
            font-style: italic;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 768px) {
            body {
                padding-top: 70px;
            }

            .navbar {
                padding: 0.8rem 4%;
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

            .profile-section {
                padding: 20px 0 60px;
            }

            .profile-header {
                flex-direction: column;
                text-align: center;
                padding: 30px 20px;
                gap: 20px;
            }

            .profile-info h1 {
                font-size: 2rem;
            }

            .profile-content {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .profile-sidebar {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .stat-item {
                padding: 10px;
            }

            .stat-number {
                font-size: 1.5rem;
            }

            .profile-card {
                padding: 20px;
            }

            .card-header {
                flex-direction: column;
                gap: 15px;
                align-items: flex-start;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .books-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .book-actions {
                flex-direction: column;
            }

            .btn-small {
                width: 100%;
            }

            .book-detail {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .book-detail-image {
                max-width: 300px;
                margin: 0 auto;
            }

            .history-item {
                flex-direction: column;
                text-align: center;
                gap: 10px;
            }

            .history-status {
                text-align: center;
            }
        }

        @media (max-width: 480px) {
            .profile-header {
                padding: 20px 15px;
            }

            .profile-avatar img {
                width: 100px;
                height: 100px;
            }

            .profile-info h1 {
                font-size: 1.5rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .book-content {
                padding: 15px;
            }

            .book-detail-meta {
                flex-direction: column;
                gap: 10px;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">
            <img src="assets/img/logo.png" alt="BookShare Logo">
        </div>

        <!-- Navigation Desktop -->
        <div class="nav-desktop">
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php">Catalogue</a>
                <a href="messages.php">Messages</a>
                <a href="profile.php" class="active">Profil</a>
            </div>

            <div class="auth-buttons">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Utilisateur'); ?></span>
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
            <a href="messages.php">Messages</a>
            <a href="profile.php" class="active">Profil</a>

            <div class="auth-section">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span>Bienvenue, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Utilisateur'); ?></span>
                    <div class="mobile-auth-buttons">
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

    <!-- Profile Section -->
    <section class="profile-section">
        <div class="container">
            <!-- Messages d'alerte -->
            <?php if(isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>
            
            <?php if(isset($_SESSION['error_message'])): ?>
                <div class="alert alert-error">
                    <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                </div>
            <?php endif; ?>

            <!-- En-tête du profil -->
            <div class="profile-header">
                <div class="profile-avatar">
                    <img src="<?php echo !empty($user_data['profile_picture']) ? htmlspecialchars($user_data['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($user_data['full_name'] ?? $user_data['username']) . '&background=random&color=fff'; ?>" 
                         alt="Photo de profil" id="profileImage">
                    <div class="change-photo-btn" onclick="openPhotoModal()">
                        <i class="fas fa-camera"></i>
                    </div>
                </div>
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($user_data['full_name'] ?? $user_data['username']); ?></h1>
                    <p><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($user_data['email']); ?></p>
                    <?php if(!empty($user_data['phone'])): ?>
                        <p><i class="fas fa-phone"></i> <?php echo htmlspecialchars($user_data['phone']); ?></p>
                    <?php endif; ?>
                    <div class="member-since">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Membre depuis <?php echo date('F Y', strtotime($user_data['created_at'])); ?></span>
                    </div>
                </div>
            </div>

            <div class="profile-content">
                <!-- Sidebar -->
                <div class="profile-sidebar">
                    <div class="stats-grid">
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats_books; ?></span>
                            <span class="stat-label">Livres</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats_exchanges; ?></span>
                            <span class="stat-label">Échanges</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats_sales; ?></span>
                            <span class="stat-label">Ventes</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-number"><?php echo $stats_loans; ?></span>
                            <span class="stat-label">Prêts</span>
                        </div>
                    </div>

                    <div class="quick-actions">
                        <button class="action-btn" onclick="openAddBookModal()">
                            <i class="fas fa-plus"></i>
                            <span>Ajouter un livre</span>
                        </button>
                        <button class="action-btn" onclick="openPhotoModal()">
                            <i class="fas fa-camera"></i>
                            <span>Changer la photo</span>
                        </button>
                        <button class="action-btn" onclick="toggleHistoryView()">
                            <i class="fas fa-history"></i>
                            <span>Historique</span>
                        </button>
                        <button class="action-btn">
                            <i class="fas fa-cog"></i>
                            <span>Paramètres</span>
                        </button>
                    </div>
                </div>

                <!-- Main Content -->
                <div class="profile-main">
                    <!-- Informations personnelles -->
                    <div class="profile-card">
                        <div class="card-header">
                            <h2>Informations personnelles</h2>
                            <button class="btn btn-primary" onclick="toggleEditMode()">
                                <i class="fas fa-edit"></i>
                                Modifier
                            </button>
                        </div>
                        
                        <form id="profileForm" method="POST" action="profile.php">
                            <input type="hidden" name="update_profile" value="1">
                            <div class="form-grid">
                                <div class="form-group">
                                    <label for="full_name">Nom complet</label>
                                    <input type="text" id="full_name" name="full_name" 
                                           value="<?php echo htmlspecialchars($user_data['full_name'] ?? ''); ?>" 
                                           readonly>
                                </div>
                                <div class="form-group">
                                    <label for="username">Nom d'utilisateur</label>
                                    <input type="text" id="username" value="<?php echo htmlspecialchars($user_data['username']); ?>" readonly>
                                </div>
                                <div class="form-group">
                                    <label for="email">Email</label>
                                    <input type="email" id="email" name="email" 
                                           value="<?php echo htmlspecialchars($user_data['email']); ?>" 
                                           readonly>
                                </div>
                                <div class="form-group">
                                    <label for="phone">Téléphone</label>
                                    <input type="tel" id="phone" name="phone" 
                                           value="<?php echo htmlspecialchars($user_data['phone'] ?? ''); ?>" 
                                           readonly>
                                </div>
                                <div class="form-group full-width">
                                    <label for="address">Adresse</label>
                                    <textarea id="address" name="address" readonly><?php echo htmlspecialchars($user_data['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            <div id="formActions" style="display: none; margin-top: 20px;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save"></i>
                                    Enregistrer
                                </button>
                                <button type="button" class="btn btn-outline" onclick="toggleEditMode()">
                                    <i class="fas fa-times"></i>
                                    Annuler
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Mes livres -->
                    <div class="profile-card">
                        <div class="card-header">
                            <h2>Mes livres</h2>
                            <button class="btn btn-primary" onclick="openAddBookModal()">
                                <i class="fas fa-plus"></i>
                                Ajouter un livre
                            </button>
                        </div>

                        <?php if(empty($user_books)): ?>
                            <div class="no-books">
                                <i class="fas fa-book-open"></i>
                                <h3>Aucun livre ajouté</h3>
                                <p>Commencez par ajouter votre premier livre à partager</p>
                                <button class="btn btn-primary" onclick="openAddBookModal()" style="margin-top: 20px;">
                                    <i class="fas fa-plus"></i>
                                    Ajouter mon premier livre
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="books-grid">
                                <?php foreach($user_books as $book): ?>
                                    <div class="book-card">
                                        <img src="<?php echo !empty($book['image']) ? htmlspecialchars($book['image']) : 'assets/img/default-book.jpg'; ?>" 
                                             alt="<?php echo htmlspecialchars($book['title']); ?>" 
                                             class="book-image"
                                             onerror="this.src='assets/img/default-book.jpg'">
                                        
                                        <?php if($book['type'] === 'vente'): ?>
                                            <span class="book-badge badge-sale">À vendre</span>
                                        <?php elseif($book['type'] === 'échange'): ?>
                                            <span class="book-badge badge-exchange">Échange</span>
                                        <?php elseif($book['type'] === 'prêt'): ?>
                                            <span class="book-badge badge-loan">Prêt</span>
                                        <?php elseif($book['type'] === 'don'): ?>
                                            <span class="book-badge badge-donation">Don</span>
                                        <?php endif; ?>
                                        
                                        <div class="book-content">
                                            <h3 class="book-title"><?php echo htmlspecialchars($book['title']); ?></h3>
                                            <p class="book-author"><?php echo htmlspecialchars($book['author']); ?></p>
                                            <p class="book-condition" style="font-size: 0.8rem; color: #888; margin-bottom: 8px;">
                                                État: <?php echo htmlspecialchars($book['condition']); ?>
                                            </p>
                                            
                                            <?php if($book['type'] === 'vente' && !empty($book['price'])): ?>
                                                <div class="book-price"><?php echo htmlspecialchars($book['price']); ?> €</div>
                                            <?php else: ?>
                                                <div class="book-price">
                                                    <?php 
                                                    if($book['type'] === 'échange') echo 'Échange';
                                                    elseif($book['type'] === 'prêt') echo 'Prêt';
                                                    elseif($book['type'] === 'don') echo 'Don';
                                                    else echo 'Gratuit';
                                                    ?>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <p class="book-description" style="font-size: 0.85rem; color: #666; margin-bottom: 15px; height: 40px; overflow: hidden;">
                                                <?php echo htmlspecialchars(substr($book['description'] ?? '', 0, 80) . '...'); ?>
                                            </p>
                                            
                                            <div class="book-actions">
                                                <button class="btn btn-small btn-outline" onclick="editBook(<?php echo $book['id']; ?>)">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button class="btn btn-small btn-primary" onclick="viewBook(<?php echo $book['id']; ?>)">
                                                    <i class="fas fa-eye"></i>
                                                </button>
                                                <button class="btn btn-small btn-danger" onclick="confirmDelete(<?php echo $book['id']; ?>, '<?php echo htmlspecialchars(addslashes($book['title'])); ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Historique des transactions -->
                    <div class="profile-card">
                        <div class="card-header">
                            <h2>Historique des activités</h2>
                            <button class="btn btn-outline" onclick="toggleHistoryView()">
                                <i class="fas fa-exchange-alt"></i>
                                Voir tout l'historique
                            </button>
                        </div>
                        
                        <?php if(empty($user_history)): ?>
                            <div class="no-books">
                                <i class="fas fa-exchange-alt"></i>
                                <h3>Aucune activité</h3>
                                <p>Votre historique d'activités apparaîtra ici</p>
                            </div>
                        <?php else: ?>
                            <div class="history-list">
                                <?php foreach(array_slice($user_history, 0, 5) as $item): ?>
                                    <div class="history-item">
                                        <div class="history-icon <?php echo $item['history_type'] === 'transaction' ? 'action-' . $item['type'] : 'action-' . $item['action_type']; ?>">
                                            <?php if($item['history_type'] === 'transaction'): ?>
                                                <?php if($item['type'] === 'vente'): ?>
                                                    <i class="fas fa-shopping-cart"></i>
                                                <?php elseif($item['type'] === 'échange'): ?>
                                                    <i class="fas fa-exchange-alt"></i>
                                                <?php elseif($item['type'] === 'prêt'): ?>
                                                    <i class="fas fa-handshake"></i>
                                                <?php else: ?>
                                                    <i class="fas fa-gift"></i>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php if($item['action_type'] === 'ajout'): ?>
                                                    <i class="fas fa-plus"></i>
                                                <?php elseif($item['action_type'] === 'modification'): ?>
                                                    <i class="fas fa-edit"></i>
                                                <?php elseif($item['action_type'] === 'suppression'): ?>
                                                    <i class="fas fa-trash"></i>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="history-info">
                                            <h4><?php echo htmlspecialchars($item['book_title']); ?></h4>
                                            <p class="history-meta">
                                                <?php if($item['history_type'] === 'transaction'): ?>
                                                    <span class="transaction-type"><?php echo htmlspecialchars(ucfirst($item['type'])); ?></span>
                                                    • 
                                                    <?php if($item['seller_id'] == $user_id): ?>
                                                        Vendu à <?php echo htmlspecialchars($item['buyer_full_name'] ?? $item['buyer_username']); ?>
                                                    <?php else: ?>
                                                        Acheté à <?php echo htmlspecialchars($item['seller_full_name'] ?? $item['seller_username']); ?>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="transaction-type"><?php echo htmlspecialchars(ucfirst($item['action_type'])); ?></span>
                                                    • 
                                                    <?php echo htmlspecialchars($item['details'] ?? ''); ?>
                                                <?php endif; ?>
                                                • 
                                                <span class="transaction-date"><?php echo date('d/m/Y', strtotime($item['created_at'])); ?></span>
                                            </p>
                                            
                                            <?php if($item['history_type'] === 'transaction' && $item['type'] === 'vente' && !empty($item['price'])): ?>
                                                <p class="transaction-price"><?php echo htmlspecialchars($item['price']); ?> €</p>
                                            <?php endif; ?>
                                            
                                            <?php if(!empty($item['details']) && $item['history_type'] === 'book_action'): ?>
                                                <p class="action-details"><?php echo htmlspecialchars($item['details']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="history-status">
                                            <span class="status-badge status-<?php echo htmlspecialchars($item['status'] ?? 'completed'); ?>">
                                                <?php 
                                                if($item['history_type'] === 'book_action') {
                                                    echo 'Action';
                                                } else {
                                                    $status = $item['status'] ?? 'completed';
                                                    echo htmlspecialchars(ucfirst($status));
                                                }
                                                ?>
                                            </span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <?php if(count($user_history) > 5): ?>
                                <div style="text-align: center; margin-top: 20px;">
                                    <button class="btn btn-outline" onclick="toggleHistoryView()">
                                        Voir les <?php echo count($user_history) - 5; ?> activités supplémentaires
                                    </button>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Modal pour la photo de profil -->
    <div id="photoModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Changer la photo de profil</h2>
                <button class="close-modal" onclick="closePhotoModal()">&times;</button>
            </div>
            <form id="photoForm" method="POST" action="profile.php" enctype="multipart/form-data">
                <div class="file-upload" onclick="document.getElementById('profilePicture').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Cliquez pour télécharger une image</p>
                    <p class="small">Formats supportés: JPG, PNG, GIF, WEBP (Max 5MB)</p>
                </div>
                <input type="file" id="profilePicture" name="profile_picture" accept="image/*" style="display: none;" onchange="previewImage(this)">
                <img id="imagePreview" class="preview-image" alt="Aperçu">
                <div style="margin-top: 20px; display: none;" id="uploadActions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-upload"></i>
                        Télécharger
                    </button>
                    <button type="button" class="btn btn-outline" onclick="closePhotoModal()">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour ajouter un livre -->
    <div id="addBookModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Ajouter un livre</h2>
                <button class="close-modal" onclick="closeAddBookModal()">&times;</button>
            </div>
            <form id="addBookForm" method="POST" action="profile.php" enctype="multipart/form-data">
                <input type="hidden" name="add_book" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="bookTitle">Titre du livre *</label>
                        <input type="text" id="bookTitle" name="title" required>
                    </div>
                    <div class="form-group">
                        <label for="bookAuthor">Auteur *</label>
                        <input type="text" id="bookAuthor" name="author" required>
                    </div>
                    <div class="form-group">
                        <label for="bookType">Type de transaction *</label>
                        <select id="bookType" name="type" required>
                            <option value="">Sélectionnez...</option>
                            <option value="vente">Vente</option>
                            <option value="échange">Échange</option>
                            <option value="prêt">Prêt</option>
                            <option value="don">Don</option>
                        </select>
                    </div>
                    <div class="form-group" id="priceField" style="display: none;">
                        <label for="bookPrice">Prix (€) *</label>
                        <input type="number" id="bookPrice" name="price" step="0.01" min="0">
                    </div>
                    <div class="form-group">
                        <label for="bookCondition">État du livre *</label>
                        <select id="bookCondition" name="condition" required>
                            <option value="">Sélectionnez...</option>
                            <option value="neuf">Neuf</option>
                            <option value="très bon">Très bon</option>
                            <option value="bon">Bon</option>
                            <option value="acceptable">Acceptable</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="bookCategory">Catégorie *</label>
                        <select id="bookCategory" name="category" required>
                            <option value="">Sélectionnez...</option>
                            <option value="literature">Littérature</option>
                            <option value="science">Science</option>
                            <option value="history">Histoire</option>
                            <option value="art">Art</option>
                            <option value="children">Enfants</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label for="bookDescription">Description</label>
                        <textarea id="bookDescription" name="description" rows="4" placeholder="Décrivez l'état du livre, son contenu, etc..."></textarea>
                    </div>
                    <div class="form-group full-width">
                        <label for="bookImage">Image du livre</label>
                        <input type="file" id="bookImage" name="image" accept="image/*">
                    </div>
                </div>
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i>
                        Ajouter le livre
                    </button>
                    <button type="button" class="btn btn-outline" onclick="closeAddBookModal()">
                        Annuler
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal de vue détaillée du livre -->
    <div id="viewBookModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Détails du livre</h2>
                <button class="close-modal" onclick="closeViewBookModal()">&times;</button>
            </div>
            <?php if($selected_book && isset($_GET['view_book'])): ?>
            <div class="book-detail">
                <div>
                    <img src="<?php echo !empty($selected_book['image']) ? htmlspecialchars($selected_book['image']) : 'assets/img/default-book.jpg'; ?>" 
                         alt="<?php echo htmlspecialchars($selected_book['title']); ?>" 
                         class="book-detail-image"
                         onerror="this.src='assets/img/default-book.jpg'">
                </div>
                <div class="book-detail-info">
                    <h3><?php echo htmlspecialchars($selected_book['title']); ?></h3>
                    <p class="book-author" style="font-size: 1.1rem; color: #666; margin-bottom: 15px;">
                        par <?php echo htmlspecialchars($selected_book['author']); ?>
                    </p>
                    
                    <div class="book-detail-meta">
                        <div class="meta-item">
                            <i class="fas fa-tag"></i>
                            <span>
                                <?php 
                                if($selected_book['type'] === 'vente') echo 'À vendre';
                                elseif($selected_book['type'] === 'échange') echo 'Échange';
                                elseif($selected_book['type'] === 'prêt') echo 'Prêt';
                                else echo 'Don';
                                ?>
                            </span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-star"></i>
                            <span>État: <?php echo htmlspecialchars($selected_book['condition']); ?></span>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-layer-group"></i>
                            <span>Catégorie: <?php echo htmlspecialchars($selected_book['category']); ?></span>
                        </div>
                    </div>

                    <?php if($selected_book['type'] === 'vente' && !empty($selected_book['price'])): ?>
                        <div class="book-price" style="font-size: 1.5rem; margin: 20px 0;">
                            <?php echo htmlspecialchars($selected_book['price']); ?> €
                        </div>
                    <?php endif; ?>

                    <?php if(!empty($selected_book['description'])): ?>
                        <div class="book-description-full">
                            <h4>Description</h4>
                            <p><?php echo nl2br(htmlspecialchars($selected_book['description'])); ?></p>
                        </div>
                    <?php endif; ?>

                    <div class="owner-info">
                        <img src="<?php echo !empty($selected_book['profile_picture']) ? htmlspecialchars($selected_book['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($selected_book['full_name'] ?? $selected_book['username']) . '&background=random&color=fff'; ?>" 
                             alt="<?php echo htmlspecialchars($selected_book['full_name'] ?? $selected_book['username']); ?>" 
                             class="owner-avatar">
                        <div>
                            <p style="font-weight: 600; margin-bottom: 5px;"><?php echo htmlspecialchars($selected_book['full_name'] ?? $selected_book['username']); ?></p>
                            <p style="color: #666; font-size: 0.9rem;">Propriétaire du livre</p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de modification du livre -->
    <div id="editBookModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Modifier le livre</h2>
                <button class="close-modal" onclick="closeEditBookModal()">&times;</button>
            </div>
            <?php if($selected_book && isset($_GET['edit_book'])): ?>
            <form id="editBookForm" method="POST" action="profile.php" enctype="multipart/form-data">
                <input type="hidden" name="update_book" value="1">
                <input type="hidden" name="book_id" value="<?php echo $selected_book['id']; ?>">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="editBookTitle">Titre du livre *</label>
                        <input type="text" id="editBookTitle" name="title" value="<?php echo htmlspecialchars($selected_book['title']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="editBookAuthor">Auteur *</label>
                        <input type="text" id="editBookAuthor" name="author" value="<?php echo htmlspecialchars($selected_book['author']); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="editBookType">Type de transaction *</label>
                        <select id="editBookType" name="type" required>
                            <option value="vente" <?php echo $selected_book['type'] === 'vente' ? 'selected' : ''; ?>>Vente</option>
                            <option value="échange" <?php echo $selected_book['type'] === 'échange' ? 'selected' : ''; ?>>Échange</option>
                            <option value="prêt" <?php echo $selected_book['type'] === 'prêt' ? 'selected' : ''; ?>>Prêt</option>
                            <option value="don" <?php echo $selected_book['type'] === 'don' ? 'selected' : ''; ?>>Don</option>
                        </select>
                    </div>
                    <div class="form-group" id="editPriceField" style="<?php echo $selected_book['type'] === 'vente' ? 'display: block;' : 'display: none;'; ?>">
                        <label for="editBookPrice">Prix (€) <?php echo $selected_book['type'] === 'vente' ? '*' : ''; ?></label>
                        <input type="number" id="editBookPrice" name="price" value="<?php echo htmlspecialchars($selected_book['price'] ?? ''); ?>" step="0.01" min="0" <?php echo $selected_book['type'] === 'vente' ? 'required' : ''; ?>>
                    </div>
                    <div class="form-group">
                        <label for="editBookCondition">État du livre *</label>
                        <select id="editBookCondition" name="condition" required>
                            <option value="neuf" <?php echo $selected_book['condition'] === 'neuf' ? 'selected' : ''; ?>>Neuf</option>
                            <option value="très bon" <?php echo $selected_book['condition'] === 'très bon' ? 'selected' : ''; ?>>Très bon</option>
                            <option value="bon" <?php echo $selected_book['condition'] === 'bon' ? 'selected' : ''; ?>>Bon</option>
                            <option value="acceptable" <?php echo $selected_book['condition'] === 'acceptable' ? 'selected' : ''; ?>>Acceptable</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="editBookCategory">Catégorie *</label>
                        <select id="editBookCategory" name="category" required>
                            <option value="literature" <?php echo $selected_book['category'] === 'literature' ? 'selected' : ''; ?>>Littérature</option>
                            <option value="science" <?php echo $selected_book['category'] === 'science' ? 'selected' : ''; ?>>Science</option>
                            <option value="history" <?php echo $selected_book['category'] === 'history' ? 'selected' : ''; ?>>Histoire</option>
                            <option value="art" <?php echo $selected_book['category'] === 'art' ? 'selected' : ''; ?>>Art</option>
                            <option value="children" <?php echo $selected_book['category'] === 'children' ? 'selected' : ''; ?>>Enfants</option>
                        </select>
                    </div>
                    <div class="form-group full-width">
                        <label for="editBookDescription">Description</label>
                        <textarea id="editBookDescription" name="description" rows="4" placeholder="Décrivez l'état du livre, son contenu, etc..."><?php echo htmlspecialchars($selected_book['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group full-width">
                        <label for="editBookImage">Image du livre</label>
                        <input type="file" id="editBookImage" name="image" accept="image/*">
                        <?php if(!empty($selected_book['image'])): ?>
                            <p style="font-size: 0.9rem; color: #666; margin-top: 5px;">
                                Image actuelle: <a href="<?php echo htmlspecialchars($selected_book['image']); ?>" target="_blank">Voir</a>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i>
                        Enregistrer les modifications
                    </button>
                    <button type="button" class="btn btn-outline" onclick="closeEditBookModal()">
                        Annuler
                    </button>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal de confirmation de suppression -->
    <div id="deleteModal" class="modal delete-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Confirmer la suppression</h2>
                <button class="close-modal" onclick="closeDeleteModal()">&times;</button>
            </div>
            <p>Êtes-vous sûr de vouloir supprimer le livre "<span id="bookTitleToDelete"></span>" ?</p>
            <form id="deleteForm" method="POST" action="profile.php">
                <input type="hidden" name="delete_book" value="1">
                <input type="hidden" name="book_id" id="bookIdToDelete">
                <div class="delete-actions">
                    <button type="button" class="btn btn-outline" onclick="closeDeleteModal()">
                        Annuler
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i>
                        Supprimer
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal historique complet -->
    <div id="historyModal" class="modal history-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Historique complet des activités</h2>
                <button class="close-modal" onclick="closeHistoryModal()">&times;</button>
            </div>
            
            <?php if(empty($user_history)): ?>
                <div class="no-books">
                    <i class="fas fa-exchange-alt"></i>
                    <h3>Aucune activité</h3>
                    <p>Votre historique d'activités apparaîtra ici</p>
                </div>
            <?php else: ?>
                <div class="full-history-list">
                    <?php foreach($user_history as $item): ?>
                        <div class="history-item">
                            <div class="history-icon <?php echo $item['history_type'] === 'transaction' ? 'action-' . $item['type'] : 'action-' . $item['action_type']; ?>">
                                <?php if($item['history_type'] === 'transaction'): ?>
                                    <?php if($item['type'] === 'vente'): ?>
                                        <i class="fas fa-shopping-cart"></i>
                                    <?php elseif($item['type'] === 'échange'): ?>
                                        <i class="fas fa-exchange-alt"></i>
                                    <?php elseif($item['type'] === 'prêt'): ?>
                                        <i class="fas fa-handshake"></i>
                                    <?php else: ?>
                                        <i class="fas fa-gift"></i>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if($item['action_type'] === 'ajout'): ?>
                                        <i class="fas fa-plus"></i>
                                    <?php elseif($item['action_type'] === 'modification'): ?>
                                        <i class="fas fa-edit"></i>
                                    <?php elseif($item['action_type'] === 'suppression'): ?>
                                        <i class="fas fa-trash"></i>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            
                            <div class="history-info">
                                <h4><?php echo htmlspecialchars($item['book_title']); ?></h4>
                                <p class="history-meta">
                                    <?php if($item['history_type'] === 'transaction'): ?>
                                        <span class="transaction-type"><?php echo htmlspecialchars(ucfirst($item['type'])); ?></span>
                                        • 
                                        <?php if($item['seller_id'] == $user_id): ?>
                                            Vendu à <?php echo htmlspecialchars($item['buyer_full_name'] ?? $item['buyer_username']); ?>
                                        <?php else: ?>
                                            Acheté à <?php echo htmlspecialchars($item['seller_full_name'] ?? $item['seller_username']); ?>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="transaction-type"><?php echo htmlspecialchars(ucfirst($item['action_type'])); ?></span>
                                        • 
                                        <?php echo htmlspecialchars($item['details'] ?? ''); ?>
                                    <?php endif; ?>
                                    • 
                                    <span class="transaction-date"><?php echo date('d/m/Y H:i', strtotime($item['created_at'])); ?></span>
                                </p>
                                
                                <?php if($item['history_type'] === 'transaction' && $item['type'] === 'vente' && !empty($item['price'])): ?>
                                    <p class="transaction-price"><?php echo htmlspecialchars($item['price']); ?> €</p>
                                <?php endif; ?>
                                
                                <?php if(!empty($item['details']) && $item['history_type'] === 'book_action'): ?>
                                    <p class="action-details"><?php echo htmlspecialchars($item['details']); ?></p>
                                <?php endif; ?>
                            </div>
                            
                            <div class="history-status">
                                <span class="status-badge status-<?php echo htmlspecialchars($item['status'] ?? 'completed'); ?>">
                                    <?php 
                                    if($item['history_type'] === 'book_action') {
                                        echo 'Action';
                                    } else {
                                        $status = $item['status'] ?? 'completed';
                                        echo htmlspecialchars(ucfirst($status));
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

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

        // Gestion du mode édition
        let editMode = false;
        
        function toggleEditMode() {
            editMode = !editMode;
            const inputs = document.querySelectorAll('#profileForm input, #profileForm textarea');
            const formActions = document.getElementById('formActions');
            
            inputs.forEach(input => {
                if (input.id !== 'username') {
                    input.readOnly = !editMode;
                }
            });
            
            formActions.style.display = editMode ? 'block' : 'none';
        }

        // Gestion des modals
        function openPhotoModal() {
            document.getElementById('photoModal').style.display = 'flex';
        }

        function closePhotoModal() {
            document.getElementById('photoModal').style.display = 'none';
            document.getElementById('imagePreview').style.display = 'none';
            document.getElementById('uploadActions').style.display = 'none';
            document.getElementById('profilePicture').value = '';
        }

        function openAddBookModal() {
            document.getElementById('addBookModal').style.display = 'flex';
        }

        function closeAddBookModal() {
            document.getElementById('addBookModal').style.display = 'none';
        }

        function viewBook(bookId) {
            window.location.href = 'profile.php?view_book=' + bookId;
        }

        function closeViewBookModal() {
            window.location.href = 'profile.php';
        }

        function editBook(bookId) {
            window.location.href = 'profile.php?edit_book=' + bookId;
        }

        function closeEditBookModal() {
            window.location.href = 'profile.php';
        }

        function confirmDelete(bookId, bookTitle) {
            document.getElementById('bookIdToDelete').value = bookId;
            document.getElementById('bookTitleToDelete').textContent = bookTitle;
            document.getElementById('deleteModal').style.display = 'flex';
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }

        function toggleHistoryView() {
            document.getElementById('historyModal').style.display = 'flex';
        }

        function closeHistoryModal() {
            document.getElementById('historyModal').style.display = 'none';
        }

        // Aperçu de l'image
        function previewImage(input) {
            const preview = document.getElementById('imagePreview');
            const uploadActions = document.getElementById('uploadActions');
            
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    uploadActions.style.display = 'block';
                }
                
                reader.readAsDataURL(input.files[0]);
            }
        }

        // Gestion du type de transaction
        document.getElementById('bookType')?.addEventListener('change', function() {
            const priceField = document.getElementById('priceField');
            if (this.value === 'vente') {
                priceField.style.display = 'block';
                document.getElementById('bookPrice').required = true;
            } else {
                priceField.style.display = 'none';
                document.getElementById('bookPrice').required = false;
                document.getElementById('bookPrice').value = '';
            }
        });

        document.getElementById('editBookType')?.addEventListener('change', function() {
            const priceField = document.getElementById('editPriceField');
            const priceInput = document.getElementById('editBookPrice');
            if (this.value === 'vente') {
                priceField.style.display = 'block';
                priceInput.required = true;
            } else {
                priceField.style.display = 'none';
                priceInput.required = false;
                priceInput.value = '';
            }
        });

        // Ouvrir automatiquement les modals si nécessaire
        document.addEventListener('DOMContentLoaded', function() {
            <?php if(isset($_GET['view_book'])): ?>
                document.getElementById('viewBookModal').style.display = 'flex';
            <?php endif; ?>

            <?php if(isset($_GET['edit_book'])): ?>
                document.getElementById('editBookModal').style.display = 'flex';
            <?php endif; ?>

            // Animation au chargement de la page
            const cards = document.querySelectorAll('.profile-card, .book-card, .history-item');
            cards.forEach((card, index) => {
                setTimeout(() => {
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });

        // Fermer les modals en cliquant à l'extérieur
        window.onclick = function(event) {
            const photoModal = document.getElementById('photoModal');
            const addBookModal = document.getElementById('addBookModal');
            const viewBookModal = document.getElementById('viewBookModal');
            const editBookModal = document.getElementById('editBookModal');
            const deleteModal = document.getElementById('deleteModal');
            const historyModal = document.getElementById('historyModal');
            
            if (event.target === photoModal) {
                closePhotoModal();
            }
            if (event.target === addBookModal) {
                closeAddBookModal();
            }
            if (event.target === viewBookModal) {
                closeViewBookModal();
            }
            if (event.target === editBookModal) {
                closeEditBookModal();
            }
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
            if (event.target === historyModal) {
                closeHistoryModal();
            }
        }

        // Style initial pour l'animation
        const style = document.createElement('style');
        style.textContent = `
            .profile-card, .book-card, .history-item {
                opacity: 0;
                transform: translateY(20px);
                transition: opacity 0.6s ease, transform 0.6s ease;
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>