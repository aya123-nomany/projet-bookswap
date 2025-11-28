<?php
session_start();
require_once 'config.php';

// Génération du token CSRF
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$db = getDBConnection();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$conversations = [];
$selected_user = null;
$messages = [];

// GESTION DU RAFRAÎCHISSEMENT DES CONVERSATIONS (AJAX)
if (isset($_GET['refresh_conversations'])) {
    try {
        // REQUÊTE SIMPLIFIÉE AU MAXIMUM
        $query = "SELECT DISTINCT
            u.id as other_user_id,
            u.username as other_username,
            u.full_name as other_fullname,
            u.profile_picture as other_avatar,
            (SELECT content FROM messages 
             WHERE (sender_id = u.id AND receiver_id = ?) 
                OR (sender_id = ? AND receiver_id = u.id)
             ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM messages 
             WHERE (sender_id = u.id AND receiver_id = ?) 
                OR (sender_id = ? AND receiver_id = u.id)
             ORDER BY created_at DESC LIMIT 1) as last_message_time,
            (SELECT COUNT(*) FROM messages 
             WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count
        FROM users u
        WHERE u.id IN (
            SELECT DISTINCT 
                CASE 
                    WHEN sender_id = ? THEN receiver_id 
                    ELSE sender_id 
                END as other_user_id
            FROM messages 
            WHERE sender_id = ? OR receiver_id = ?
        )
        AND u.id != ?
        ORDER BY last_message_time DESC";
        
        $stmt = $db->prepare($query);
        $stmt->execute([
            $user_id, $user_id,   // Pour last_message
            $user_id, $user_id,   // Pour last_message_time
            $user_id,             // Pour unread_count
            $user_id,             // Pour la sous-requête
            $user_id, $user_id,   // Pour la sous-requête
            $user_id              // Exclure l'utilisateur actuel
        ]);
        $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if(empty($conversations)) {
            echo '<div class="no-conversations">
                    <i class="fas fa-comments"></i>
                    <h3>Aucune conversation</h3>
                    <p>Commencez une conversation en contactant un propriétaire de livre</p>
                </div>';
        } else {
            foreach($conversations as $conv): 
                $isActive = (isset($_GET['current_user_id']) && $_GET['current_user_id'] == $conv['other_user_id']) ? 'active' : '';
            ?>
                <div class="conversation-item <?php echo $isActive; ?>">
                    <a href="messages.php?user_id=<?php echo $conv['other_user_id']; ?>" style="display: flex; align-items: center; flex: 1; text-decoration: none; color: inherit;">
                        <img src="<?php echo !empty($conv['other_avatar']) ? htmlspecialchars($conv['other_avatar']) : 'https://ui-avatars.com/api/?name=' . urlencode($conv['other_fullname'] ?: $conv['other_username']) . '&background=0f75bc&color=ffffff'; ?>" 
                             alt="<?php echo htmlspecialchars($conv['other_fullname'] ?: $conv['other_username']); ?>" 
                             class="conversation-avatar"
                             loading="lazy">
                        <div class="conversation-info">
                            <div class="conversation-partner">
                                <span><?php echo htmlspecialchars($conv['other_fullname'] ?: $conv['other_username']); ?></span>
                                <?php if($conv['unread_count'] > 0): ?>
                                    <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                                <?php else: ?>
                                    <span class="last-message-time">
                                        <?php echo $conv['last_message_time'] ? date('H:i', strtotime($conv['last_message_time'])) : ''; ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="conversation-preview">
                                <?php 
                                if(isset($conv['last_message']) && !empty($conv['last_message'])) {
                                    $preview = htmlspecialchars($conv['last_message']);
                                    echo mb_strlen($preview) > 35 ? mb_substr($preview, 0, 35) . '...' : $preview;
                                } else {
                                    echo 'Démarrer la conversation';
                                }
                                ?>
                            </div>
                        </div>
                    </a>
                    <div class="conversation-options">
                        <button class="options-btn" onclick="toggleOptions(<?php echo $conv['other_user_id']; ?>)">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                        <div class="options-menu" id="options-<?php echo $conv['other_user_id']; ?>">
                            <a href="messages.php?user_id=<?php echo $conv['other_user_id']; ?>" class="option-item">
                                <i class="fas fa-comment"></i>
                                <span>Ouvrir</span>
                            </a>
                            <div class="option-item delete" onclick="confirmDelete(<?php echo $conv['other_user_id']; ?>, '<?php echo htmlspecialchars(addslashes($conv['other_fullname'] ?: $conv['other_username'])); ?>')">
                                <i class="fas fa-trash"></i>
                                <span>Supprimer</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach;
        }
        exit();
        
    } catch(PDOException $e) {
        error_log("Erreur rafraîchissement conversations: " . $e->getMessage());
        echo '<div class="no-conversations">Erreur de chargement</div>';
        exit();
    }
}

// GESTION DU RAFRAÎCHISSEMENT DES MESSAGES (AJAX)
if (isset($_GET['refresh']) && isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $other_user_id = (int)$_GET['user_id'];
    
    try {
        // Récupérer les messages de la conversation
        $messages_query = "SELECT m.*, 
                          u.username as sender_username, 
                          u.full_name as sender_fullname,
                          u.profile_picture as sender_avatar
                      FROM messages m 
                      JOIN users u ON m.sender_id = u.id 
                      WHERE ((m.sender_id = ? AND m.receiver_id = ?) 
                         OR (m.sender_id = ? AND m.receiver_id = ?))
                      ORDER BY m.created_at ASC";
        $messages_stmt = $db->prepare($messages_query);
        $messages_stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id]);
        $messages = $messages_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Marquer les messages comme lus
        $update_query = "UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0";
        $update_stmt = $db->prepare($update_query);
        $update_stmt->execute([$user_id, $other_user_id]);
        
        // Retourner uniquement les messages en format HTML
        if (!empty($messages)) {
            $current_date = null;
            foreach($messages as $message): 
                $message_date = date('Y-m-d', strtotime($message['created_at']));
                if ($current_date !== $message_date):
                    $current_date = $message_date;
            ?>
                <div class="message-date">
                    <span><?php echo date('d/m/Y', strtotime($message_date)); ?></span>
                </div>
            <?php endif; ?>
            
            <div class="message <?php echo ($message['sender_id'] == $user_id) ? 'own' : 'other'; ?>">
                <div class="message-content">
                    <div class="message-text"><?php echo nl2br(htmlspecialchars($message['content'])); ?></div>
                    <div class="message-time">
                        <?php echo date('H:i', strtotime($message['created_at'])); ?>
                        <?php if($message['sender_id'] == $user_id): ?>
                            <span class="message-status">
                                <?php echo $message['is_read'] ? '<i class="fas fa-check-double" title="Lu"></i>' : '<i class="fas fa-check" title="Envoyé"></i>'; ?>
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach;
        } else {
            echo '<div class="no-messages">
                    <i class="fas fa-comment-dots"></i>
                    <h3>Aucun message échangé</h3>
                    <p>Soyez le premier à envoyer un message !</p>
                </div>';
        }
        exit();
        
    } catch(PDOException $e) {
        error_log("Erreur rafraîchissement messages: " . $e->getMessage());
        exit();
    }
}

// GESTION DE L'ENVOI DE MESSAGE (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message_ajax') {
    header('Content-Type: application/json');
    
    // Vérifier CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        echo json_encode(['success' => false, 'error' => 'Erreur de sécurité']);
        exit();
    }
    
    $sender_id = $_SESSION['user_id'];
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
    $message_content = isset($_POST['message_content']) ? trim($_POST['message_content']) : '';
    
    // Validation
    if (empty($message_content)) {
        echo json_encode(['success' => false, 'error' => 'Le message ne peut pas être vide']);
        exit();
    }
    
    if ($receiver_id <= 0) {
        echo json_encode(['success' => false, 'error' => 'Destinataire invalide']);
        exit();
    }
    
    if ($sender_id == $receiver_id) {
        echo json_encode(['success' => false, 'error' => 'Vous ne pouvez pas vous envoyer un message à vous-même']);
        exit();
    }
    
    try {
        // Vérifier si l'utilisateur existe
        $user_check = $db->prepare("SELECT id, username, full_name FROM users WHERE id = ?");
        $user_check->execute([$receiver_id]);
        
        if (!$user_check->fetch()) {
            echo json_encode(['success' => false, 'error' => 'Utilisateur non trouvé']);
            exit();
        }
        
        // Insérer le message
        $insert_query = "INSERT INTO messages (sender_id, receiver_id, content, created_at) 
                        VALUES (?, ?, ?, NOW())";
        $stmt = $db->prepare($insert_query);
        $stmt->execute([$sender_id, $receiver_id, $message_content]);
        
        // Récupérer l'ID du message inséré
        $message_id = $db->lastInsertId();
        
        echo json_encode([
            'success' => true, 
            'message_id' => $message_id,
            'message' => 'Message envoyé avec succès'
        ]);
        exit();
        
    } catch(PDOException $e) {
        error_log("Erreur envoi message AJAX: " . $e->getMessage());
        echo json_encode(['success' => false, 'error' => 'Erreur lors de l\'envoi du message']);
        exit();
    }
}

// GESTION DE LA SUPPRESSION DE CONVERSATION
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_conversation') {
    // Vérifier CSRF
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $_SESSION['error'] = "Erreur de sécurité";
        header("Location: messages.php");
        exit();
    }
    
    $user_id = $_SESSION['user_id'];
    $other_user_id = isset($_POST['other_user_id']) ? (int)$_POST['other_user_id'] : 0;
    
    if ($other_user_id <= 0) {
        $_SESSION['error'] = "Conversation invalide";
        header("Location: messages.php");
        exit();
    }
    
    try {
        // Supprimer physiquement les messages (pour simplifier)
        $delete_query = "DELETE FROM messages 
                        WHERE (sender_id = ? AND receiver_id = ?) 
                           OR (sender_id = ? AND receiver_id = ?)";
        $stmt = $db->prepare($delete_query);
        $stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id]);
        
        $_SESSION['success'] = "Conversation supprimée avec succès";
        header("Location: messages.php");
        exit();
        
    } catch(PDOException $e) {
        error_log("Erreur suppression conversation: " . $e->getMessage());
        $_SESSION['error'] = "Erreur lors de la suppression de la conversation";
        header("Location: messages.php" . ($other_user_id ? "?user_id=" . $other_user_id : ""));
        exit();
    }
}

// Récupérer les conversations de l'utilisateur (pour l'affichage initial) - REQUÊTE SIMPLIFIÉE
try {
    // REQUÊTE SIMPLIFIÉE AU MAXIMUM
    $query = "SELECT DISTINCT
        u.id as other_user_id,
        u.username as other_username,
        u.full_name as other_fullname,
        u.profile_picture as other_avatar,
        (SELECT content FROM messages 
         WHERE (sender_id = u.id AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = u.id)
         ORDER BY created_at DESC LIMIT 1) as last_message,
        (SELECT created_at FROM messages 
         WHERE (sender_id = u.id AND receiver_id = ?) 
            OR (sender_id = ? AND receiver_id = u.id)
         ORDER BY created_at DESC LIMIT 1) as last_message_time,
        (SELECT COUNT(*) FROM messages 
         WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count
    FROM users u
    WHERE u.id IN (
        SELECT DISTINCT 
            CASE 
                WHEN sender_id = ? THEN receiver_id 
                ELSE sender_id 
            END as other_user_id
        FROM messages 
        WHERE sender_id = ? OR receiver_id = ?
    )
    AND u.id != ?
    ORDER BY last_message_time DESC";
    
    $stmt = $db->prepare($query);
    $stmt->execute([
        $user_id, $user_id,   // Pour last_message
        $user_id, $user_id,   // Pour last_message_time
        $user_id,             // Pour unread_count
        $user_id,             // Pour la sous-requête
        $user_id, $user_id,   // Pour la sous-requête
        $user_id              // Exclure l'utilisateur actuel
    ]);
    $conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(PDOException $e) {
    error_log("Erreur lors de la récupération des conversations: " . $e->getMessage());
    $conversations = [];
}

// Gestion de la conversation sélectionnée
if (isset($_GET['user_id']) && is_numeric($_GET['user_id'])) {
    $other_user_id = (int)$_GET['user_id'];
    
    // Récupérer les informations de l'autre utilisateur
    try {
        $user_query = "SELECT id, username, full_name, profile_picture FROM users WHERE id = ?";
        $user_stmt = $db->prepare($user_query);
        $user_stmt->execute([$other_user_id]);
        $selected_user = $user_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($selected_user) {
            // Récupérer tous les messages de la conversation
            $messages_query = "SELECT m.*, 
                              u.username as sender_username, 
                              u.full_name as sender_fullname,
                              u.profile_picture as sender_avatar
                          FROM messages m 
                          JOIN users u ON m.sender_id = u.id 
                          WHERE ((m.sender_id = ? AND m.receiver_id = ?) 
                             OR (m.sender_id = ? AND m.receiver_id = ?))
                          ORDER BY m.created_at ASC";
            $messages_stmt = $db->prepare($messages_query);
            $messages_stmt->execute([$user_id, $other_user_id, $other_user_id, $user_id]);
            $messages = $messages_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Marquer les messages comme lus
            $update_query = "UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND sender_id = ? AND is_read = 0";
            $update_stmt = $db->prepare($update_query);
            $update_stmt->execute([$user_id, $other_user_id]);
        }
    } catch(PDOException $e) {
        error_log("Erreur lors de la récupération des messages: " . $e->getMessage());
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Messagerie - BookSwap</title>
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
            --light-color: #f8f9fa;
            --dark-color: #2c3e50;
            --white: #ffffff;
            --success-color: #28a745;
            --error-color: #dc3545;
            --shadow: 0 5px 15px rgba(0,0,0,0.1);
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--light-color);
            color: #333;
            line-height: 1.6;
            padding-top: 70px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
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
            height: 70px;
        }

        .logo img {
            height: 35px;
        }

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
            font-size: 0.95rem;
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
            padding: 0.5rem 1rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.85rem;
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

        /* Menu Burger */
        .menu-toggle {
            display: none;
            flex-direction: column;
            cursor: pointer;
            gap: 4px;
            background: none;
            border: none;
            padding: 5px;
            z-index: 1002;
        }

        .menu-toggle span {
            width: 25px;
            height: 3px;
            background: white;
            transition: var(--transition);
            border-radius: 2px;
        }

        .mobile-menu {
            display: none;
            position: fixed;
            top: 70px;
            left: 0;
            right: 0;
            background: rgba(44, 62, 80, 0.98);
            backdrop-filter: blur(15px);
            flex-direction: column;
            padding: 1rem 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            z-index: 1001;
        }

        .mobile-menu.active {
            display: flex;
        }

        .mobile-menu a {
            color: white;
            text-decoration: none;
            padding: 1rem 5%;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            transition: var(--transition);
            font-size: 1rem;
        }

        .mobile-menu a:hover {
            background: rgba(255, 255, 255, 0.1);
            color: var(--secondary-color);
        }

        /* Layout des messages RESPONSIVE */
        .messages-container {
            display: grid;
            grid-template-columns: 350px 1fr;
            gap: 20px;
            height: calc(100vh - 100px);
            background: var(--white);
            border-radius: 15px;
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-top: 15px;
        }

        /* Liste des conversations */
        .conversations-sidebar {
            background: #f8f9fa;
            border-right: 1px solid #e9ecef;
            overflow-y: auto;
            position: relative;
        }

        .conversations-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
            background: var(--white);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .conversations-header h2 {
            color: var(--dark-color);
            margin-bottom: 10px;
            font-size: 1.5rem;
        }

        .conversation-list {
            padding: 0;
        }

        .conversation-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            color: inherit;
            position: relative;
        }

        .conversation-item:hover,
        .conversation-item.active {
            background: var(--primary-color);
            color: var(--white);
        }

        .conversation-item:hover .conversation-preview,
        .conversation-item.active .conversation-preview,
        .conversation-item:hover .last-message-time,
        .conversation-item.active .last-message-time {
            color: var(--white);
        }

        .conversation-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 12px;
            border: 2px solid #e9ecef;
            flex-shrink: 0;
        }

        .conversation-item.active .conversation-avatar,
        .conversation-item:hover .conversation-avatar {
            border-color: var(--white);
        }

        .conversation-info {
            flex: 1;
            min-width: 0;
            overflow: hidden;
        }

        .conversation-partner {
            font-weight: 600;
            margin-bottom: 4px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.95rem;
        }

        .conversation-partner span:first-child {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            flex: 1;
            margin-right: 8px;
        }

        .conversation-preview {
            font-size: 0.8rem;
            color: #666;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .unread-badge {
            background: var(--secondary-color);
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
            flex-shrink: 0;
        }

        .last-message-time {
            font-size: 0.7rem;
            color: #999;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Menu options conversation */
        .conversation-options {
            position: relative;
            margin-left: 8px;
            flex-shrink: 0;
        }

        .options-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 5px;
            border-radius: 50%;
            transition: var(--transition);
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .conversation-item:hover .options-btn,
        .conversation-item.active .options-btn {
            color: var(--white);
        }

        .options-btn:hover {
            background: rgba(0,0,0,0.1);
        }

        .options-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: var(--white);
            border-radius: 8px;
            box-shadow: var(--shadow);
            padding: 5px 0;
            z-index: 100;
            min-width: 140px;
            display: none;
        }

        .options-menu.show {
            display: block;
        }

        .option-item {
            padding: 8px 12px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--dark-color);
            text-decoration: none;
            font-size: 0.85rem;
        }

        .option-item:hover {
            background: #f8f9fa;
        }

        .option-item.delete {
            color: var(--error-color);
        }

        .option-item.delete:hover {
            background: #ffe6e6;
        }

        /* Zone de chat */
        .chat-area {
            display: flex;
            flex-direction: column;
            height: 100%;
        }

        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid #e9ecef;
            background: var(--white);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
        }

        .chat-header-left {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
            min-width: 0;
        }

        .chat-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--primary-color);
            flex-shrink: 0;
        }

        .chat-header-info {
            flex: 1;
            min-width: 0;
        }

        .chat-header h3 {
            color: var(--dark-color);
            margin-bottom: 4px;
            font-size: 1.1rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-status {
            color: #666;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .status-online {
            color: var(--success-color);
            font-size: 0.7rem;
        }

        .chat-actions {
            display: flex;
            gap: 8px;
            flex-shrink: 0;
        }

        .chat-action-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            padding: 6px;
            border-radius: 50%;
            transition: var(--transition);
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .chat-action-btn:hover {
            background: #f8f9fa;
            color: var(--primary-color);
        }

        .chat-messages {
            flex: 1;
            padding: 15px;
            overflow-y: auto;
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .message {
            display: flex;
            align-items: flex-start;
            max-width: 85%;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .message.own {
            align-self: flex-end;
            flex-direction: row-reverse;
        }

        .message-content {
            padding: 10px 14px;
            border-radius: 18px;
            position: relative;
            word-wrap: break-word;
            box-shadow: var(--shadow);
            max-width: 100%;
        }

        .message.other .message-content {
            background: var(--white);
            border: 1px solid #e9ecef;
            border-bottom-left-radius: 5px;
        }

        .message.own .message-content {
            background: var(--primary-color);
            color: var(--white);
            border-bottom-right-radius: 5px;
        }

        .message-time {
            font-size: 0.7rem;
            margin-top: 4px;
            text-align: right;
            opacity: 0.8;
        }

        .message.other .message-time {
            color: #999;
        }

        .message.own .message-time {
            color: rgba(255,255,255,0.8);
        }

        .message-status {
            font-size: 0.6rem;
            margin-left: 4px;
        }

        .chat-input {
            padding: 15px;
            border-top: 1px solid #e9ecef;
            background: var(--white);
        }

        .message-form {
            display: flex;
            gap: 10px;
            align-items: flex-end;
        }

        .message-input {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #e9ecef;
            border-radius: 25px;
            outline: none;
            font-size: 0.95rem;
            resize: none;
            min-height: 45px;
            max-height: 100px;
            font-family: inherit;
            transition: var(--transition);
        }

        .message-input:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(15, 117, 188, 0.1);
        }

        .send-btn {
            background: var(--primary-color);
            color: var(--white);
            border: none;
            padding: 10px 18px;
            border-radius: 25px;
            cursor: pointer;
            transition: var(--transition);
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .send-btn:hover {
            background: #0d5a9d;
            transform: translateY(-1px);
        }

        .send-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }

        /* État vide */
        .no-conversations, .no-messages {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .no-conversations i, .no-messages i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: #ccc;
        }

        .no-conversations h3, .no-messages h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
        }

        .no-conversations p, .no-messages p {
            font-size: 0.9rem;
        }

        /* Alertes */
        .alert {
            padding: 10px 15px;
            border-radius: 5px;
            margin: 10px 15px;
            font-size: 0.85rem;
            border: 1px solid transparent;
        }

        .alert-error {
            background: #f8d7da;
            color: var(--error-color);
            border-color: #f5c6cb;
        }

        .alert-success {
            background: #d4edda;
            color: var(--success-color);
            border-color: #c3e6cb;
        }

        /* Modal de confirmation */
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
            padding: 20px;
        }

        .modal.show {
            display: flex;
        }

        .modal-content {
            background: var(--white);
            border-radius: 15px;
            padding: 25px;
            max-width: 400px;
            width: 100%;
            box-shadow: var(--shadow);
            text-align: center;
        }

        .modal h3 {
            color: var(--dark-color);
            margin-bottom: 12px;
            font-size: 1.3rem;
        }

        .modal p {
            color: #666;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
            justify-content: center;
        }

        .modal-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 600;
            transition: var(--transition);
            font-size: 0.9rem;
            flex: 1;
            max-width: 120px;
        }

        .modal-btn.cancel {
            background: #f8f9fa;
            color: #666;
            border: 1px solid #e9ecef;
        }

        .modal-btn.delete {
            background: var(--error-color);
            color: white;
        }

        .modal-btn.cancel:hover {
            background: #e9ecef;
        }

        .modal-btn.delete:hover {
            background: #c82333;
        }

        /* Notifications */
        .notification {
            position: fixed;
            top: 80px;
            right: 15px;
            left: 15px;
            padding: 12px 15px;
            border-radius: 8px;
            color: white;
            z-index: 10000;
            box-shadow: var(--shadow);
            animation: slideIn 0.3s ease;
            text-align: center;
            font-size: 0.9rem;
        }

        .notification.success {
            background: var(--success-color);
        }

        .notification.error {
            background: var(--error-color);
        }

        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }

        /* Message date */
        .message-date {
            text-align: center;
            color: #999;
            font-size: 0.75rem;
            margin: 15px 0;
            position: relative;
        }

        .message-date::before {
            content: "";
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #e9ecef;
            z-index: 1;
        }

        .message-date span {
            background: #f8f9fa;
            padding: 0 12px;
            position: relative;
            z-index: 2;
        }

        /* RESPONSIVE DESIGN */
        @media (max-width: 1024px) {
            .messages-container {
                grid-template-columns: 300px 1fr;
                height: calc(100vh - 90px);
            }
            
            .conversations-header h2 {
                font-size: 1.3rem;
            }
            
            .conversation-item {
                padding: 12px 15px;
            }
        }

        @media (max-width: 768px) {
            body {
                padding-top: 60px;
            }
            
            .navbar {
                height: 60px;
                padding: 0.8rem 4%;
            }
            
            .logo img {
                height: 30px;
            }
            
            .nav-desktop {
                display: none;
            }

            .menu-toggle {
                display: flex;
            }

            .mobile-menu {
                top: 60px;
            }

            .container {
                padding: 0 10px;
            }

            .messages-container {
                grid-template-columns: 1fr;
                grid-template-rows: auto 1fr;
                height: calc(100vh - 80px);
                margin-top: 10px;
                gap: 0;
            }
            
            .conversations-sidebar {
                border-right: none;
                border-bottom: 1px solid #e9ecef;
                max-height: 40vh;
                min-height: 200px;
            }
            
            .conversations-header {
                padding: 15px;
            }
            
            .conversations-header h2 {
                font-size: 1.2rem;
                margin-bottom: 5px;
            }
            
            .conversation-item {
                padding: 12px;
            }
            
            .conversation-avatar {
                width: 40px;
                height: 40px;
            }
            
            .conversation-partner {
                font-size: 0.9rem;
            }
            
            .conversation-preview {
                font-size: 0.75rem;
            }

            .message {
                max-width: 90%;
            }
            
            .message-content {
                padding: 8px 12px;
            }
            
            .chat-header {
                padding: 12px 15px;
            }
            
            .chat-avatar {
                width: 40px;
                height: 40px;
            }
            
            .chat-header h3 {
                font-size: 1rem;
            }
            
            .user-status {
                font-size: 0.8rem;
            }
            
            .chat-messages {
                padding: 12px;
            }
            
            .chat-input {
                padding: 12px;
            }
            
            .message-input {
                font-size: 0.9rem;
                padding: 10px 12px;
            }
            
            .send-btn {
                height: 40px;
                padding: 8px 15px;
            }
            
            .notification {
                top: 70px;
                right: 10px;
                left: 10px;
            }
        }

        @media (max-width: 480px) {
            body {
                padding-top: 60px;
            }
            
            .navbar {
                padding: 0.7rem 3%;
            }
            
            .container {
                padding: 0 8px;
            }
            
            .messages-container {
                height: calc(100vh - 70px);
                border-radius: 10px;
            }
            
            .conversations-header {
                padding: 12px;
            }
            
            .conversations-header h2 {
                font-size: 1.1rem;
            }
            
            .conversation-item {
                padding: 10px 12px;
            }
            
            .conversation-avatar {
                width: 35px;
                height: 35px;
                margin-right: 10px;
            }
            
            .conversation-partner {
                font-size: 0.85rem;
            }
            
            .conversation-preview {
                font-size: 0.7rem;
            }
            
            .options-btn {
                width: 25px;
                height: 25px;
            }
            
            .message {
                max-width: 95%;
            }
            
            .message-content {
                padding: 6px 10px;
            }
            
            .message-text {
                font-size: 0.9rem;
            }
            
            .message-time {
                font-size: 0.65rem;
            }
            
            .chat-header {
                padding: 10px 12px;
                gap: 10px;
            }
            
            .chat-header-left {
                gap: 10px;
            }
            
            .chat-avatar {
                width: 35px;
                height: 35px;
            }
            
            .chat-header h3 {
                font-size: 0.95rem;
            }
            
            .user-status {
                font-size: 0.75rem;
            }
            
            .chat-action-btn {
                width: 32px;
                height: 32px;
            }
            
            .chat-messages {
                padding: 10px;
                gap: 10px;
            }
            
            .chat-input {
                padding: 10px;
            }
            
            .message-input {
                min-height: 40px;
                font-size: 0.85rem;
                padding: 8px 12px;
            }
            
            .send-btn {
                height: 38px;
                padding: 6px 12px;
                font-size: 0.9rem;
            }
            
            .modal-content {
                padding: 20px;
                margin: 0 10px;
            }
            
            .modal h3 {
                font-size: 1.1rem;
            }
            
            .modal p {
                font-size: 0.9rem;
            }
            
            .modal-btn {
                padding: 8px 16px;
                font-size: 0.85rem;
            }
            
            .no-conversations, .no-messages {
                padding: 30px 15px;
            }
            
            .no-conversations i, .no-messages i {
                font-size: 2.5rem;
            }
            
            .no-conversations h3, .no-messages h3 {
                font-size: 1.1rem;
            }
            
            .no-conversations p, .no-messages p {
                font-size: 0.85rem;
            }
        }

        @media (max-width: 360px) {
            .conversation-partner {
                flex-direction: column;
                align-items: flex-start;
                gap: 2px;
            }
            
            .conversation-partner span:first-child {
                margin-right: 0;
            }
            
            .last-message-time {
                align-self: flex-end;
            }
            
            .message {
                max-width: 98%;
            }
            
            .chat-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 8px;
            }
            
            .chat-header-left {
                width: 100%;
            }
            
            .chat-actions {
                align-self: flex-end;
            }
            
            .modal-actions {
                flex-direction: column;
                gap: 8px;
            }
            
            .modal-btn {
                max-width: none;
            }
        }

        /* Mode paysage sur mobile */
        @media (max-height: 500px) and (orientation: landscape) {
            .messages-container {
                height: calc(100vh - 70px);
            }
            
            .conversations-sidebar {
                max-height: 50vh;
            }
            
            .conversation-item {
                padding: 8px 12px;
            }
            
            .chat-messages {
                padding: 8px 12px;
            }
        }

        /* Support tactile amélioré */
        @media (hover: none) and (pointer: coarse) {
            .conversation-item:hover {
                background: transparent;
            }
            
            .conversation-item:active {
                background: var(--primary-color);
            }
            
            .options-btn:active {
                background: rgba(0,0,0,0.1);
            }
            
            .chat-action-btn:active {
                background: #f8f9fa;
            }
            
            .send-btn:active {
                transform: scale(0.98);
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">
            <img src="assets/img/logo.png" alt="BookShare Logo" class="logo-img">
        </div>

        <div class="nav-desktop">
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="about.php">À propos</a>
                <a href="books.php">Catalogue</a>
                <a href="messages.php" class="active">Messages</a>
                <a href="profile.php">Profil</a>
            </div>

            <div class="auth-buttons">
                <span class="welcome-text">Bienvenue, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Utilisateur'); ?></span>
                <a href="login.php?action=logout" class="sign-up">Déconnexion</a>
            </div>
        </div>

        <button class="menu-toggle" id="menuToggle" aria-label="Menu mobile">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="mobile-menu" id="mobileMenu">
            <a href="index.php">Accueil</a>
            <a href="about.php">À propos</a>
            <a href="books.php">Catalogue</a>
            <a href="messages.php" class="active">Messages</a>
            <a href="profile.php">Profil</a>
            <a href="login.php?action=logout">Déconnexion</a>
        </div>
    </nav>

    <!-- Modal de confirmation -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <h3>Supprimer la conversation</h3>
            <p>Êtes-vous sûr de vouloir supprimer cette conversation ? Cette action est irréversible.</p>
            <div class="modal-actions">
                <button class="modal-btn cancel" id="cancelDelete">Annuler</button>
                <form method="POST" action="messages.php" id="deleteForm" style="display: inline;">
                    <input type="hidden" name="action" value="delete_conversation">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="other_user_id" id="deleteUserId">
                    <button type="submit" class="modal-btn delete">Supprimer</button>
                </form>
            </div>
        </div>
    </div>

    <div class="container">
        <!-- Alertes -->
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <?php 
                echo htmlspecialchars($_SESSION['error']); 
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php 
                echo htmlspecialchars($_SESSION['success']); 
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>

        <div class="messages-container">
            <!-- Liste des conversations -->
            <div class="conversations-sidebar">
                <div class="conversations-header">
                    <h2>Messages</h2>
                    <p>Vos conversations</p>
                </div>
                
                <div class="conversation-list" id="conversationList">
                    <?php if(empty($conversations)): ?>
                        <div class="no-conversations">
                            <i class="fas fa-comments"></i>
                            <h3>Aucune conversation</h3>
                            <p>Commencez une conversation en contactant un propriétaire de livre</p>
                        </div>
                    <?php else: ?>
                        <?php foreach($conversations as $conv): ?>
                            <div class="conversation-item <?php echo ($selected_user && $selected_user['id'] == $conv['other_user_id']) ? 'active' : ''; ?>">
                                <a href="messages.php?user_id=<?php echo $conv['other_user_id']; ?>" style="display: flex; align-items: center; flex: 1; text-decoration: none; color: inherit;">
                                    <img src="<?php echo !empty($conv['other_avatar']) ? htmlspecialchars($conv['other_avatar']) : 'https://ui-avatars.com/api/?name=' . urlencode($conv['other_fullname'] ?: $conv['other_username']) . '&background=0f75bc&color=ffffff'; ?>" 
                                         alt="<?php echo htmlspecialchars($conv['other_fullname'] ?: $conv['other_username']); ?>" 
                                         class="conversation-avatar"
                                         loading="lazy">
                                    <div class="conversation-info">
                                        <div class="conversation-partner">
                                            <span><?php echo htmlspecialchars($conv['other_fullname'] ?: $conv['other_username']); ?></span>
                                            <?php if($conv['unread_count'] > 0): ?>
                                                <span class="unread-badge"><?php echo $conv['unread_count']; ?></span>
                                            <?php else: ?>
                                                <span class="last-message-time">
                                                    <?php echo $conv['last_message_time'] ? date('H:i', strtotime($conv['last_message_time'])) : ''; ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="conversation-preview">
                                            <?php 
                                            if(isset($conv['last_message']) && !empty($conv['last_message'])) {
                                                $preview = htmlspecialchars($conv['last_message']);
                                                echo mb_strlen($preview) > 35 ? mb_substr($preview, 0, 35) . '...' : $preview;
                                            } else {
                                                echo 'Démarrer la conversation';
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </a>
                                <div class="conversation-options">
                                    <button class="options-btn" onclick="toggleOptions(<?php echo $conv['other_user_id']; ?>)" aria-label="Options de conversation">
                                        <i class="fas fa-ellipsis-v"></i>
                                    </button>
                                    <div class="options-menu" id="options-<?php echo $conv['other_user_id']; ?>">
                                        <a href="messages.php?user_id=<?php echo $conv['other_user_id']; ?>" class="option-item">
                                            <i class="fas fa-comment"></i>
                                            <span>Ouvrir</span>
                                        </a>
                                        <div class="option-item delete" onclick="confirmDelete(<?php echo $conv['other_user_id']; ?>, '<?php echo htmlspecialchars(addslashes($conv['other_fullname'] ?: $conv['other_username'])); ?>')">
                                            <i class="fas fa-trash"></i>
                                            <span>Supprimer</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Zone de chat -->
            <div class="chat-area">
                <?php if($selected_user): ?>
                    <div class="chat-header">
                        <div class="chat-header-left">
                            <img src="<?php echo !empty($selected_user['profile_picture']) ? htmlspecialchars($selected_user['profile_picture']) : 'https://ui-avatars.com/api/?name=' . urlencode($selected_user['full_name'] ?: $selected_user['username']) . '&background=f7941d&color=ffffff'; ?>" 
                                 alt="<?php echo htmlspecialchars($selected_user['full_name'] ?: $selected_user['username']); ?>" 
                                 class="chat-avatar"
                                 loading="lazy">
                            <div class="chat-header-info">
                                <h3><?php echo htmlspecialchars($selected_user['full_name'] ?: $selected_user['username']); ?></h3>
                                <p class="user-status">
                                    <i class="fas fa-circle status-online"></i>
                                    <span>En ligne</span>
                                </p>
                            </div>
                        </div>
                        <div class="chat-actions">
                            <button class="chat-action-btn mobile-hidden" onclick="confirmDelete(<?php echo $selected_user['id']; ?>, '<?php echo htmlspecialchars(addslashes($selected_user['full_name'] ?: $selected_user['username'])); ?>')" title="Supprimer la conversation">
                                <i class="fas fa-trash"></i>
                            </button>
                            <button class="chat-action-btn" onclick="refreshMessages()" title="Actualiser">
                                <i class="fas fa-sync-alt"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="chat-messages" id="chatMessages">
                        <?php if(empty($messages)): ?>
                            <div class="no-messages">
                                <i class="fas fa-comment-dots"></i>
                                <h3>Aucun message échangé</h3>
                                <p>Soyez le premier à envoyer un message !</p>
                            </div>
                        <?php else: ?>
                            <?php
                            $current_date = null;
                            foreach($messages as $message): 
                                $message_date = date('Y-m-d', strtotime($message['created_at']));
                                if ($current_date !== $message_date):
                                    $current_date = $message_date;
                            ?>
                                <div class="message-date">
                                    <span><?php echo date('d/m/Y', strtotime($message_date)); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="message <?php echo ($message['sender_id'] == $user_id) ? 'own' : 'other'; ?>">
                                <div class="message-content">
                                    <div class="message-text"><?php echo nl2br(htmlspecialchars($message['content'])); ?></div>
                                    <div class="message-time">
                                        <?php echo date('H:i', strtotime($message['created_at'])); ?>
                                        <?php if($message['sender_id'] == $user_id): ?>
                                            <span class="message-status">
                                                <?php echo $message['is_read'] ? '<i class="fas fa-check-double" title="Lu"></i>' : '<i class="fas fa-check" title="Envoyé"></i>'; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <div class="chat-input">
                        <form id="messageForm" class="message-form">
                            <input type="hidden" name="action" value="send_message_ajax">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="receiver_id" value="<?php echo $selected_user['id']; ?>" id="receiverId">
                            <textarea name="message_content" class="message-input" placeholder="Tapez votre message..." required id="messageInput"></textarea>
                            <button type="submit" class="send-btn" id="sendBtn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="no-messages">
                        <i class="fas fa-comment-dots"></i>
                        <h3>Sélectionnez une conversation</h3>
                        <p>Choisissez une conversation dans la liste pour commencer à discuter</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Menu Burger Mobile
        const menuToggle = document.getElementById('menuToggle');
        const mobileMenu = document.getElementById('mobileMenu');

        menuToggle.addEventListener('click', function() {
            mobileMenu.classList.toggle('active');
            // Animation du burger
            menuToggle.classList.toggle('active');
        });

        // Fermer le menu en cliquant en dehors
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.navbar') && !event.target.closest('.menu-toggle')) {
                mobileMenu.classList.remove('active');
                menuToggle.classList.remove('active');
            }
        });

        // Scroll vers le bas des messages
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages) {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        // Auto-resize du textarea
        const messageInput = document.getElementById('messageInput');
        if (messageInput) {
            messageInput.addEventListener('input', function() {
                this.style.height = 'auto';
                this.style.height = (this.scrollHeight) + 'px';
            });

            // Focus sur le champ de message
            if (messageInput) messageInput.focus();
        }

        // Fonction pour mettre à jour la liste des conversations
        function refreshConversations() {
            const currentUserId = document.getElementById('receiverId') ? document.getElementById('receiverId').value : '';
            
            fetch(`messages.php?refresh_conversations=true&current_user_id=${currentUserId}&t=${new Date().getTime()}`)
                .then(response => response.text())
                .then(html => {
                    const conversationList = document.getElementById('conversationList');
                    if (conversationList) {
                        conversationList.innerHTML = html;
                    }
                })
                .catch(error => {
                    console.error('Erreur rafraîchissement conversations:', error);
                });
        }

        // ENVOI DE MESSAGE AVEC AJAX
        const messageForm = document.getElementById('messageForm');
        const sendBtn = document.getElementById('sendBtn');

        if (messageForm) {
            messageForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                const messageContent = messageInput.value.trim();
                if (!messageContent) return;
                
                // Désactiver le bouton pendant l'envoi
                sendBtn.disabled = true;
                sendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                
                // Préparer les données
                const formData = new FormData(messageForm);
                
                // Envoyer la requête AJAX
                fetch('messages.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Réinitialiser le formulaire
                        messageInput.value = '';
                        messageInput.style.height = 'auto';
                        
                        // Rafraîchir les messages ET les conversations immédiatement
                        refreshMessages();
                        // Petit délai pour laisser le temps au message d'être enregistré
                        setTimeout(refreshConversations, 500);
                        
                        // Afficher un message de succès
                        showNotification('Message envoyé avec succès', 'success');
                    } else {
                        showNotification(data.error || 'Erreur lors de l\'envoi', 'error');
                    }
                })
                .catch(error => {
                    console.error('Erreur:', error);
                    showNotification('Erreur de connexion', 'error');
                })
                .finally(() => {
                    // Réactiver le bouton
                    sendBtn.disabled = false;
                    sendBtn.innerHTML = '<i class="fas fa-paper-plane"></i>';
                });
            });
        }

        // Fonction pour afficher les notifications
        function showNotification(message, type) {
            // Créer l'élément de notification
            const notification = document.createElement('div');
            notification.className = `notification ${type}`;
            notification.textContent = message;
            
            document.body.appendChild(notification);
            
            // Supprimer après 3 secondes
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }

        // Fonction pour rafraîchir les messages
        function refreshMessages() {
            const urlParams = new URLSearchParams(window.location.search);
            const userId = urlParams.get('user_id');
            
            if (!userId) return;
            
            fetch(`messages.php?user_id=${userId}&refresh=true&t=${new Date().getTime()}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Erreur réseau');
                    }
                    return response.text();
                })
                .then(html => {
                    if (chatMessages) {
                        const oldScrollHeight = chatMessages.scrollHeight;
                        const oldScrollTop = chatMessages.scrollTop;
                        const isScrolledToBottom = oldScrollTop + chatMessages.clientHeight >= oldScrollHeight - 10;
                        
                        chatMessages.innerHTML = html;
                        
                        // Scroll vers le bas seulement si l'utilisateur était déjà en bas
                        if (isScrolledToBottom) {
                            chatMessages.scrollTop = chatMessages.scrollHeight;
                        }
                    }
                })
                .catch(error => {
                    console.error('Erreur rafraîchissement:', error);
                });
        }

        // Gestion des menus d'options
        function toggleOptions(userId) {
            const optionsMenu = document.getElementById(`options-${userId}`);
            const allMenus = document.querySelectorAll('.options-menu');
            
            // Fermer tous les autres menus
            allMenus.forEach(menu => {
                if (menu !== optionsMenu) {
                    menu.classList.remove('show');
                }
            });
            
            // Basculer le menu actuel
            optionsMenu.classList.toggle('show');
        }

        // Fermer les menus en cliquant ailleurs
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.conversation-options')) {
                document.querySelectorAll('.options-menu').forEach(menu => {
                    menu.classList.remove('show');
                });
            }
        });

        // Modal de suppression
        const deleteModal = document.getElementById('deleteModal');
        const deleteForm = document.getElementById('deleteForm');
        const deleteUserId = document.getElementById('deleteUserId');
        const cancelDelete = document.getElementById('cancelDelete');

        function confirmDelete(userId, userName) {
            deleteUserId.value = userId;
            deleteModal.classList.add('show');
            
            // Fermer les menus d'options
            document.querySelectorAll('.options-menu').forEach(menu => {
                menu.classList.remove('show');
            });
        }

        cancelDelete.addEventListener('click', function() {
            deleteModal.classList.remove('show');
        });

        // Fermer le modal en cliquant en dehors
        deleteModal.addEventListener('click', function(event) {
            if (event.target === deleteModal) {
                deleteModal.classList.remove('show');
            }
        });

        // Rafraîchir les messages toutes les 3 secondes
        let refreshInterval = setInterval(refreshMessages, 3000);
        
        // Rafraîchir les conversations toutes les 5 secondes
        let conversationInterval = setInterval(refreshConversations, 5000);

        // Arrêter le rafraîchissement quand la page n'est pas visible
        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearInterval(refreshInterval);
                clearInterval(conversationInterval);
            } else {
                refreshMessages();
                refreshConversations();
                refreshInterval = setInterval(refreshMessages, 3000);
                conversationInterval = setInterval(refreshConversations, 5000);
            }
        });

        // Rafraîchir quand la fenêtre redevient active
        window.addEventListener('focus', function() {
            refreshMessages();
            refreshConversations();
        });

        // Démarrer le rafraîchissement automatique
        refreshMessages();
        refreshConversations();

        // Touche Entrée pour envoyer (Shift+Entrée pour nouvelle ligne)
        if (messageInput) {
            messageInput.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' && !e.shiftKey) {
                    e.preventDefault();
                    if (messageInput.value.trim() !== '') {
                        messageForm.dispatchEvent(new Event('submit'));
                    }
                }
            });
        }

        // Gestion du redimensionnement de la fenêtre
        window.addEventListener('resize', function() {
            // Réajuster la hauteur du textarea
            if (messageInput) {
                messageInput.style.height = 'auto';
                messageInput.style.height = (messageInput.scrollHeight) + 'px';
            }
        });

        // Support tactile amélioré pour mobile
        document.addEventListener('touchstart', function() {}, { passive: true });
    </script>
</body>
</html>