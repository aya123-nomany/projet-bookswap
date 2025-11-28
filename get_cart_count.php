<?php
session_start();
require_once 'config.php';

$count = 0;

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
    $db = getDBConnection();
    
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM cart WHERE user_id = ?");
    $stmt->execute([$user_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    $count = $result['count'];
}

header('Content-Type: application/json');
echo json_encode(['count' => $count]);
?>