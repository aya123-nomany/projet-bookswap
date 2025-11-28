<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non authentifié']);
    exit();
}

$user_id = $_SESSION['user_id'];
$other_user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$last_update = isset($_GET['last_update']) ? (int)$_GET['last_update'] : 0;

if ($other_user_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Utilisateur invalide']);
    exit();
}

try {
    $db = getDBConnection();
    
    // Récupérer les nouveaux messages
    $query = "SELECT m.*, u.username as sender_username, u.full_name as sender_fullname 
              FROM messages m 
              JOIN users u ON m.sender_id = u.id 
              WHERE ((m.sender_id = ? AND m.receiver_id = ?) 
                 OR (m.sender_id = ? AND m.receiver_id = ?)) 
              AND m.created_at > FROM_UNIXTIME(?)
              ORDER BY m.created_at ASC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id, $last_update]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Marquer les messages comme lus
    if (!empty($messages)) {
        $update_query = "UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$user_id, $other_user_id]);
    }
    
    echo json_encode([
        'success' => true,
        'messages' => $messages
    ]);
    
} catch(PDOException $e) {
    error_log("Erreur récupération messages: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
?>