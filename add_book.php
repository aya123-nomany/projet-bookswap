<?php
session_start();
require_once 'config.php';

$db = getDBConnection();


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $type = $_POST['type'] ?? '';
    $condition = $_POST['condition'] ?? '';
    $price = $_POST['price'] ?? 0;
    $description = $_POST['description'] ?? '';
    $category = $_POST['category'] ?? '';
    
   
    $image_path = 'assets/img/default-book.jpg';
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
    
    try {
       
        $insert_query = "INSERT INTO books (title, author, type, `condition`, price, description, image, owner_id, category, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";
        $insert_stmt = $db->prepare($insert_query);
        $insert_stmt->execute([$title, $author, $type, $condition, $price, $description, $image_path, $user_id, $category]);
        
        $_SESSION['success_message'] = "Livre ajouté avec succès!";
        header("Location: profile.php");
        exit();
    } catch(PDOException $e) {
        $_SESSION['error_message'] = "Erreur lors de l'ajout du livre: " . $e->getMessage();
        header("Location: profile.php");
        exit();
    }
} else {
    header("Location: profile.php");
    exit();
}
?>