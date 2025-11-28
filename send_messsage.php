<?php
session_start();
require_once 'config.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: messages.php");
    exit();
}

// Vérification CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    header("Location: messages.php?error=5");
    exit();
}

$db = getDBConnection();
$sender_id = $_SESSION['user_id'];
$receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

// Validation des données
if (empty($message)) {
    header("Location: messages.php?user_id=" . $receiver_id . "&error=3");
    exit();
}

if ($receiver_id <= 0) {
    header("Location: messages.php?error=2");
    exit();
}

if ($sender_id == $receiver_id) {
    header("Location: messages.php?user_id=" . $receiver_id . "&error=4");
    exit();
}

try {
    // Vérifier si l'utilisateur existe
    $user_check = $db->prepare("SELECT id FROM users WHERE id = ?");
    $user_check->execute([$receiver_id]);
    
    if (!$user_check->fetch()) {
        header("Location: messages.php?error=2");
        exit();
    }
    
    // Insérer le message
    $insert_query = "INSERT INTO messages (sender_id, receiver_id, content, created_at) 
                    VALUES (?, ?, ?, NOW())";
    $stmt = $db->prepare($insert_query);
    $stmt->execute([$sender_id, $receiver_id, $message]);
    
    // Rediriger vers la même conversation
    header("Location: messages.php?user_id=" . $receiver_id);
    exit();
    
} catch(PDOException $e) {
    error_log("Erreur envoi message: " . $e->getMessage());
    header("Location: messages.php?user_id=" . $receiver_id . "&error=1");
    exit();
}
?>