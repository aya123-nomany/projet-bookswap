<?php
session_start();
include_once 'database.php';
include_once 'Message.php';

$currentUserId = $_SESSION['user_id'] ?? 1;
$messageObj = new Message($db);

// Sélectionner la conversation
$selectedConversation = $_GET['conversation_with'] ?? null;

// Récupérer les conversations
$stmt = $messageObj->getConversations($currentUserId);
$conversations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Récupérer les messages si une conversation est sélectionnée
$messages = [];
$selectedConvUser = null;
if ($selectedConversation) {
    $stmt2 = $messageObj->getConversation($currentUserId, $selectedConversation);
    $messages = $stmt2->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les infos de l'autre utilisateur
    foreach ($conversations as $conv) {
        if ($conv['other_user_id'] == $selectedConversation) {
            $selectedConvUser = $conv;
            break;
        }
    }

    // Marquer les messages comme lus
    $messageObj->markAsRead($currentUserId, $selectedConversation);
}

// Envoyer un message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $selectedConversation) {
    $messageObj->sender_id = $currentUserId;
    $messageObj->receiver_id = $selectedConversation;
    $messageObj->content = $_POST['content'];
    $messageObj->create();
    header("Location: ?conversation_with=$selectedConversation");
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Messagerie - BookSwap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
    <style>
        /* Reset et styles de base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 0; 
            height: 100vh;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            overflow: hidden;
        }

        /* Navigation */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            box-shadow: 0 2px 20px rgba(0,0,0,0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .logo img {
            height: 35px;
            width: auto;
            transition: transform 0.3s ease;
        }

        .logo img:hover {
            transform: scale(1.05);
        }

        .nav-links {
            display: flex;
            gap: 30px;
        }

        .nav-links a {
            text-decoration: none;
            color: #2c3e50;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 8px 16px;
            border-radius: 25px;
            font-size: 0.95rem;
        }

        .nav-links a:hover {
            color: #3498db;
            background: rgba(52, 152, 219, 0.1);
            transform: translateY(-2px);
        }

        .nav-links a.active {
            color: #3498db;
            background: rgba(52, 152, 219, 0.15);
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.2);
        }

        .auth-buttons {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .auth-buttons .welcome-text {
            color: #2c3e50;
            font-weight: 600;
            font-size: 0.9rem;
            background: rgba(52, 152, 219, 0.1);
            padding: 8px 15px;
            border-radius: 20px;
        }

        .auth-buttons a {
            padding: 8px 20px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            font-size: 0.9rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .auth-buttons .sign-in {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
        }

        .auth-buttons .sign-up {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
        }

        .auth-buttons a:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }

        /* Menu Hamburger */
        .mobile-menu-toggle {
            display: none;
            flex-direction: column;
            justify-content: center;
            width: 30px;
            height: 30px;
            cursor: pointer;
            z-index: 1001;
            position: relative;
            background: none;
            border: none;
        }

        .mobile-menu-toggle span {
            display: block;
            height: 3px;
            width: 100%;
            background: #2c3e50;
            margin: 3px 0;
            transition: 0.4s;
            border-radius: 3px;
        }

        .mobile-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 998;
            display: none;
            backdrop-filter: blur(5px);
        }

        /* Container principal */
        .messaging-container {
            display: flex;
            height: calc(100vh - 80px);
            margin-top: 80px;
            background: white;
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            position: relative;
        }

        /* Sidebar */
        .sidebar { 
            width: 400px; 
            background: #f8f9fa;
            display: flex;
            flex-direction: column;
            border-right: 1px solid #e9ecef;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            z-index: 10;
        }

        .sidebar-header {
            padding: 25px;
            border-bottom: 1px solid #e9ecef;
            background: white;
        }

        .sidebar-header h3 {
            color: #2c3e50;
            font-size: 1.4rem;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .search-bar {
            padding: 15px 25px;
            border-bottom: 1px solid #e9ecef;
            background: white;
        }

        .search-bar input {
            width: 100%;
            padding: 12px 20px;
            border: 2px solid #e9ecef;
            border-radius: 25px;
            outline: none;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }

        .search-bar input:focus {
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .conversations-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px 0;
        }

        .conversation-item { 
            padding: 18px 25px; 
            cursor: pointer; 
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 15px;
            border-bottom: 1px solid #f8f9fa;
            position: relative;
        }

        .conversation-item:hover { 
            background: rgba(52, 152, 219, 0.05);
            transform: translateX(5px);
        }

        .conversation-item.active { 
            background: linear-gradient(135deg, #e3f2fd, #bbdefb);
            border-left: 4px solid #3498db;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.15);
        }

        .conversation-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, #3498db, #2980b9);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
            transition: transform 0.3s ease;
        }

        .conversation-item:hover .conversation-avatar {
            transform: scale(1.1);
        }

        .conversation-info {
            flex: 1;
            min-width: 0;
        }

        .conversation-info strong {
            color: #2c3e50;
            font-size: 1rem;
            display: block;
            margin-bottom: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-info small {
            color: #6c757d;
            font-size: 0.85rem;
            display: block;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .conversation-meta {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 5px;
        }

        .conversation-time {
            font-size: 0.75rem;
            color: #adb5bd;
        }

        .unread-badge {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
            color: white;
            border-radius: 50%;
            width: 22px;
            height: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(231, 76, 60, 0.3);
        }

        /* Content area */
        .content { 
            flex: 1; 
            display: flex; 
            flex-direction: column; 
            background: white;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .conversation-header {
            padding: 20px 30px;
            border-bottom: 1px solid #e9ecef;
            background: white;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .conversation-header .conversation-avatar {
            width: 45px;
            height: 45px;
            font-size: 1.1rem;
        }

        .conversation-header-info {
            flex: 1;
        }

        .conversation-header-info strong {
            color: #2c3e50;
            font-size: 1.1rem;
            display: block;
            margin-bottom: 2px;
        }

        .conversation-header-info small {
            color: #27ae60;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .back-button {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            cursor: pointer;
            color: #3498db;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .back-button:hover {
            background: rgba(52, 152, 219, 0.1);
            transform: scale(1.1);
        }

        .header-actions {
            display: flex;
            gap: 10px;
        }

        .header-action-btn {
            background: none;
            border: none;
            font-size: 1.1rem;
            color: #6c757d;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .header-action-btn:hover {
            background: rgba(108, 117, 125, 0.1);
            color: #2c3e50;
        }

        .message-list { 
            flex: 1; 
            padding: 30px; 
            overflow-y: auto; 
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .message { 
            max-width: 65%; 
            padding: 15px 20px; 
            border-radius: 20px; 
            position: relative;
            animation: messageSlide 0.3s ease-out;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            line-height: 1.4;
            word-wrap: break-word;
        }

        @keyframes messageSlide {
            from { 
                opacity: 0; 
                transform: translateY(20px) scale(0.9); 
            }
            to { 
                opacity: 1; 
                transform: translateY(0) scale(1); 
            }
        }

        .message.me { 
            background: linear-gradient(135deg, #3498db, #2980b9); 
            color: white; 
            margin-left: auto; 
            border-bottom-right-radius: 5px;
            align-self: flex-end;
        }

        .message.other { 
            background: white; 
            color: #2c3e50; 
            margin-right: auto; 
            border-bottom-left-radius: 5px;
            border: 1px solid #e9ecef;
            align-self: flex-start;
        }

        .message-time { 
            font-size: 0.75em; 
            margin-top: 8px; 
            text-align: right;
            opacity: 0.8;
        }

        .message.other .message-time {
            color: #6c757d;
            text-align: left;
        }

        .message-input-container { 
            display: flex; 
            border-top: 1px solid #e9ecef; 
            padding: 20px 30px; 
            background: white;
            gap: 15px;
            align-items: flex-end;
        }

        .message-input-wrapper {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .message-input { 
            width: 100%; 
            padding: 15px 20px; 
            border: 2px solid #e9ecef;
            border-radius: 25px;
            outline: none;
            font-size: 0.95rem;
            resize: none;
            min-height: 50px;
            max-height: 120px;
            transition: all 0.3s ease;
            background: #f8f9fa;
            font-family: inherit;
        }

        .message-input:focus {
            border-color: #3498db;
            background: white;
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
        }

        .input-actions {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        .attachment-btn, .emoji-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #6c757d;
            cursor: pointer;
            padding: 8px;
            border-radius: 50%;
            transition: all 0.3s ease;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .attachment-btn:hover, .emoji-btn:hover {
            background: rgba(108, 117, 125, 0.1);
            color: #3498db;
        }

        .send-btn { 
            padding: 12px 25px; 
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(52, 152, 219, 0.3);
        }

        .send-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(52, 152, 219, 0.4);
        }

        .send-btn:active {
            transform: translateY(0);
        }

        .no-conversation {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #6c757d;
            text-align: center;
            padding: 40px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
        }

        .no-conversation i {
            font-size: 5rem;
            margin-bottom: 25px;
            color: #bdc3c7;
            opacity: 0.7;
        }

        .no-conversation h3 {
            color: #2c3e50;
            margin-bottom: 15px;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .no-conversation p {
            color: #6c757d;
            font-size: 1rem;
            line-height: 1.6;
            max-width: 400px;
        }

        /* Scrollbar personnalisée */
        .conversations-list::-webkit-scrollbar,
        .message-list::-webkit-scrollbar {
            width: 6px;
        }

        .conversations-list::-webkit-scrollbar-track,
        .message-list::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 3px;
        }

        .conversations-list::-webkit-scrollbar-thumb,
        .message-list::-webkit-scrollbar-thumb {
            background: linear-gradient(135deg, #3498db, #2980b9);
            border-radius: 3px;
        }

        .conversations-list::-webkit-scrollbar-thumb:hover,
        .message-list::-webkit-scrollbar-thumb:hover {
            background: linear-gradient(135deg, #2980b9, #1f618d);
        }

        /* ===== RESPONSIVE DESIGN ===== */
        
        /* Tablettes */
        @media (max-width: 1024px) {
            .navbar {
                padding: 12px 4%;
            }
            
            .sidebar {
                width: 350px;
            }
            
            .conversation-item {
                padding: 15px 20px;
            }
            
            .message {
                max-width: 75%;
            }
            
            .message-input-container {
                padding: 15px 25px;
            }
        }

        /* Mobiles - Écrans moyens */
        @media (max-width: 768px) {
            /* Navigation Mobile */
            .navbar {
                padding: 10px 15px;
                backdrop-filter: blur(20px);
                background: rgba(255, 255, 255, 0.98);
            }
            
            .mobile-menu-toggle {
                display: flex;
            }
            
            .nav-links {
                position: fixed;
                top: 0;
                right: -100%;
                width: 300px;
                height: 100vh;
                background: rgba(44, 62, 80, 0.95);
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 100px 30px 30px;
                transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                z-index: 1000;
                gap: 0;
            }
            
            .nav-links.active {
                right: 0;
            }
            
            .nav-links a {
                padding: 18px 20px;
                border-bottom: 1px solid rgba(255,255,255,0.1);
                width: 100%;
                color: white;
                font-size: 1.1rem;
                border-radius: 0;
                margin: 0;
            }
            
            .nav-links a.active {
                background: rgba(52, 152, 219, 0.3);
                border-radius: 10px;
            }
            
            .auth-buttons {
                position: fixed;
                top: 0;
                right: -100%;
                width: 300px;
                height: 100vh;
                background: rgba(44, 62, 80, 0.95);
                backdrop-filter: blur(20px);
                flex-direction: column;
                padding: 200px 30px 30px;
                transition: right 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                z-index: 1000;
                gap: 15px;
            }
            
            .auth-buttons.active {
                right: 0;
            }
            
            .auth-buttons .welcome-text {
                display: block !important;
                color: white;
                text-align: center;
                margin-bottom: 25px;
                font-size: 1.1rem;
                padding: 12px;
                background: rgba(255,255,255,0.1);
                border-radius: 12px;
                backdrop-filter: blur(10px);
            }
            
            .auth-buttons a {
                width: 100%;
                text-align: center;
                padding: 15px;
                border-radius: 12px;
                background: rgba(52, 152, 219, 0.8);
                color: white;
                text-decoration: none;
                backdrop-filter: blur(10px);
                border: 1px solid rgba(255,255,255,0.1);
            }
            
            .auth-buttons .sign-up {
                background: rgba(231, 76, 60, 0.8);
            }
            
            .mobile-menu-toggle.active span:nth-child(1) {
                transform: rotate(45deg) translate(6px, 6px);
                background: #3498db;
            }
            
            .mobile-menu-toggle.active span:nth-child(2) {
                opacity: 0;
            }
            
            .mobile-menu-toggle.active span:nth-child(3) {
                transform: rotate(-45deg) translate(6px, -6px);
                background: #3498db;
            }
            
            .mobile-overlay.active {
                display: block;
            }

            .nav-links:not(.active),
            .auth-buttons:not(.active) {
                display: none;
            }

            /* Messagerie Mobile */
            .messaging-container {
                height: calc(100vh - 70px);
                margin-top: 70px;
                border-radius: 15px 15px 0 0;
                position: relative;
            }

            .sidebar {
                position: fixed;
                top: 70px;
                left: 0;
                width: 100%;
                height: calc(100vh - 70px);
                z-index: 100;
                transform: translateX(0);
                border-radius: 0;
            }

            .sidebar.hidden {
                transform: translateX(-100%);
            }

            .content {
                position: fixed;
                top: 70px;
                left: 0;
                width: 100%;
                height: calc(100vh - 70px);
                transform: translateX(100%);
                transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
                z-index: 101;
                border-radius: 0;
            }

            .content.active {
                transform: translateX(0);
            }

            .back-button {
                display: flex;
            }

            .conversation-header {
                padding: 15px 20px;
            }

            .message-list {
                padding: 20px;
            }

            .message {
                max-width: 85%;
                padding: 12px 16px;
            }

            .message-input-container {
                padding: 15px 20px;
                gap: 12px;
            }

            .message-input {
                padding: 12px 18px;
                font-size: 16px; /* Empêche le zoom sur iOS */
            }

            .send-btn {
                padding: 12px 20px;
                font-size: 0.9rem;
            }

            /* Ajustements spécifiques mobile */
            .sidebar-header {
                padding: 20px;
            }

            .sidebar-header h3 {
                font-size: 1.3rem;
            }

            .search-bar {
                padding: 12px 20px;
            }

            .conversation-item {
                padding: 15px 20px;
            }

            .conversation-avatar {
                width: 45px;
                height: 45px;
                font-size: 1.1rem;
            }

            .conversation-info strong {
                font-size: 0.95rem;
            }

            .conversation-info small {
                font-size: 0.82rem;
            }

            .unread-badge {
                width: 20px;
                height: 20px;
                font-size: 0.65rem;
            }
        }

        /* Petits mobiles */
        @media (max-width: 480px) {
            .navbar {
                padding: 8px 12px;
            }

            .logo img {
                height: 30px;
            }

            .messaging-container {
                height: calc(100vh - 60px);
                margin-top: 60px;
            }

            .sidebar,
            .content {
                top: 60px;
                height: calc(100vh - 60px);
            }

            .conversation-item {
                padding: 12px 15px;
            }

            .conversation-avatar {
                width: 40px;
                height: 40px;
                font-size: 1rem;
            }

            .message {
                max-width: 90%;
                padding: 10px 14px;
                margin-bottom: 12px;
            }

            .message-list {
                padding: 15px;
            }

            .message-input-container {
                padding: 12px 15px;
                gap: 10px;
            }

            .message-input {
                padding: 10px 15px;
                font-size: 16px;
            }

            .send-btn {
                padding: 10px 18px;
                font-size: 0.85rem;
            }

            .conversation-header {
                padding: 12px 15px;
            }

            .back-button {
                font-size: 1.2rem;
                width: 35px;
                height: 35px;
            }

            /* Ajustements typographie mobile */
            .conversation-info strong {
                font-size: 0.9rem;
            }

            .conversation-info small {
                font-size: 0.78rem;
            }

            .message-time {
                font-size: 0.7rem;
            }

            .no-conversation i {
                font-size: 4rem;
            }

            .no-conversation h3 {
                font-size: 1.3rem;
            }

            .no-conversation p {
                font-size: 0.9rem;
            }
        }

        /* Très petits smartphones */
        @media (max-width: 360px) {
            .sidebar-header h3 {
                font-size: 1.2rem;
            }

            .conversation-item {
                padding: 10px 12px;
            }

            .conversation-avatar {
                width: 35px;
                height: 35px;
                font-size: 0.9rem;
            }

            .message {
                max-width: 95%;
                padding: 8px 12px;
            }

            .message-input {
                padding: 8px 12px;
            }

            .send-btn {
                padding: 8px 15px;
                font-size: 0.8rem;
            }

            .no-conversation i {
                font-size: 3.5rem;
            }

            .no-conversation h3 {
                font-size: 1.2rem;
            }

            .no-conversation p {
                font-size: 0.85rem;
            }
        }

        /* Orientation paysage sur mobile */
        @media (max-width: 768px) and (orientation: landscape) {
            .messaging-container {
                height: calc(100vh - 55px);
                margin-top: 55px;
            }

            .sidebar,
            .content {
                top: 55px;
                height: calc(100vh - 55px);
            }

            .conversation-header {
                padding: 10px 15px;
            }

            .message-list {
                padding: 15px;
            }

            .message-input-container {
                padding: 10px 15px;
            }

            .conversation-item {
                padding: 10px 15px;
                min-height: 50px;
            }
        }

        /* Support tactile amélioré */
        @media (hover: none) and (pointer: coarse) {
            .conversation-item {
                min-height: 70px;
                padding: 20px 25px;
            }

            .message-input, .send-btn {
                min-height: 44px;
            }

            .back-button, .header-action-btn, .attachment-btn, .emoji-btn {
                min-width: 44px;
                min-height: 44px;
            }

            /* Agrandir les zones cliquables pour le tactile */
            .nav-links a {
                padding: 20px 25px;
            }

            .auth-buttons a {
                padding: 18px;
            }

            /* Réduire les animations sur mobile */
            .conversation-item:hover {
                transform: none;
            }
            
            .conversation-item:active {
                background: rgba(52, 152, 219, 0.1);
            }
        }

        /* Correction pour iOS Safari */
        @supports (-webkit-touch-callout: none) {
            .messaging-container {
                height: -webkit-fill-available;
                margin-top: 80px;
            }
            
            .sidebar,
            .content {
                height: -webkit-fill-available;
            }
            
            /* Empêche le rebond élastique */
            .conversations-list, .message-list {
                -webkit-overflow-scrolling: touch;
            }
        }

        /* Mode sombre automatique */
        @media (prefers-color-scheme: dark) {
            body {
                background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);
            }
            
            .navbar {
                background: rgba(44, 62, 80, 0.95);
            }
            
            .nav-links a {
                color: #ecf0f1;
            }
            
            .auth-buttons .welcome-text {
                color: #ecf0f1;
                background: rgba(52, 152, 219, 0.2);
            }
        }

        /* Styles d'impression */
        @media print {
            .navbar,
            .mobile-menu-toggle,
            .mobile-overlay,
            .message-input-container,
            .back-button,
            .header-actions {
                display: none !important;
            }
            
            .messaging-container {
                height: auto;
                margin-top: 0;
                box-shadow: none;
                border-radius: 0;
            }
            
            .sidebar,
            .content {
                position: static;
                transform: none;
                height: auto;
                box-shadow: none;
            }
            
            .message {
                box-shadow: none;
                border: 1px solid #ddd;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="logo">
            <img src="assets/img/logo.png" alt="Logo BookSwap" />
        </div>

        <!-- Menu hamburger pour mobile -->
        <button class="mobile-menu-toggle" aria-label="Menu mobile">
            <span></span>
            <span></span>
            <span></span>
        </button>

        <div class="nav-links">
            <a href="index.php"><i class="fas fa-home"></i> Accueil</a>
            <a href="about.php"><i class="fas fa-info-circle"></i> À propos</a>
            <a href="books.php"><i class="fas fa-book"></i> Catalogue</a>
            <a href="messages.php" class="active"><i class="fas fa-comments"></i> Messages</a>
            <a href="profile.php"><i class="fas fa-user"></i> Profil</a>
        </div>

        <div class="auth-buttons">
            <span class="welcome-text">
                <i class="fas fa-user-circle"></i> 
                <?php echo htmlspecialchars($_SESSION['username'] ?? 'Utilisateur'); ?>
            </span>
            <a href="dashboard.php" class="sign-in">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="login.php?action=logout" class="sign-up">
                <i class="fas fa-sign-out-alt"></i> Déconnexion
            </a>
        </div>

        <!-- Overlay pour fermer le menu -->
        <div class="mobile-overlay"></div>
    </nav>

    <div class="messaging-container">
        <!-- Sidebar des conversations -->
        <div class="sidebar <?php echo $selectedConversation ? 'hidden' : ''; ?>" id="conversationsSidebar">
            <div class="sidebar-header">
                <h3><i class="fas fa-comments"></i> Mes Conversations</h3>
            </div>
            
            <div class="search-bar">
                <input type="text" placeholder="🔍 Rechercher une conversation..." id="searchConversations">
            </div>
            
            <div class="conversations-list">
                <?php if (empty($conversations)): ?>
                    <div class="no-conversation">
                        <i class="fas fa-inbox"></i>
                        <h3>Aucune conversation</h3>
                        <p>Commencez une nouvelle conversation avec d'autres membres de la communauté</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php 
                        $otherId = $conv['other_user_id']; 
                        $active = ($selectedConversation == $otherId) ? 'active' : '';
                        $initial = strtoupper(substr($conv['other_username'], 0, 1));
                        $lastMessageTime = strtotime($conv['last_message_time'] ?? 'now');
                        $timeAgo = getTimeAgo($lastMessageTime);
                        ?>
                        <div class="conversation-item <?= $active ?>" 
                             onclick="selectConversation(<?= $otherId ?>)"
                             data-user-id="<?= $otherId ?>"
                             data-username="<?= htmlspecialchars($conv['other_username']) ?>">
                            <div class="conversation-avatar" style="background: linear-gradient(135deg, #<?= substr(md5($conv['other_username']), 0, 6) ?>, #<?= substr(md5($conv['other_username']), 6, 6) ?>);">
                                <?= $initial ?>
                            </div>
                            <div class="conversation-info">
                                <strong><?= htmlspecialchars($conv['other_username']) ?></strong>
                                <small><?= htmlspecialchars($conv['last_message']) ?></small>
                            </div>
                            <div class="conversation-meta">
                                <div class="conversation-time"><?= $timeAgo ?></div>
                                <?php if ($conv['unread'] > 0): ?>
                                    <div class="unread-badge">
                                        <?= $conv['unread'] ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Zone de conversation -->
        <div class="content <?php echo $selectedConversation ? 'active' : ''; ?>" id="conversationContent">
            <?php if ($selectedConvUser): ?>
                <div class="conversation-header">
                    <button class="back-button" onclick="showConversations()" aria-label="Retour aux conversations">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div class="conversation-avatar" style="background: linear-gradient(135deg, #<?= substr(md5($selectedConvUser['other_username']), 0, 6) ?>, #<?= substr(md5($selectedConvUser['other_username']), 6, 6) ?>);">
                        <?= strtoupper(substr($selectedConvUser['other_username'], 0, 1)) ?>
                    </div>
                    <div class="conversation-header-info">
                        <strong><?= htmlspecialchars($selectedConvUser['other_username']) ?></strong>
                        <small>
                            <i class="fas fa-circle" style="color: #27ae60; font-size: 0.7rem;"></i> 
                            En ligne
                        </small>
                    </div>
                    <div class="header-actions">
                        <button class="header-action-btn" aria-label="Rechercher dans la conversation">
                            <i class="fas fa-search"></i>
                        </button>
                        <button class="header-action-btn" aria-label="Options de la conversation">
                            <i class="fas fa-ellipsis-v"></i>
                        </button>
                    </div>
                </div>
                
                <div class="message-list" id="messageList">
                    <?php foreach ($messages as $msg): ?>
                        <div class="message <?= ($msg['sender_id'] == $currentUserId) ? 'me' : 'other' ?>">
                            <?= htmlspecialchars($msg['content']) ?>
                            <div class="message-time">
                                <?= date('H:i', strtotime($msg['created_at'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <form class="message-input-container" method="post" action="" onsubmit="return sendMessage()">
                    <div class="input-actions">
                        <button type="button" class="attachment-btn" aria-label="Joindre un fichier">
                            <i class="fas fa-paperclip"></i>
                        </button>
                        <button type="button" class="emoji-btn" aria-label="Insérer un emoji">
                            <i class="fas fa-smile"></i>
                        </button>
                    </div>
                    <div class="message-input-wrapper">
                        <textarea class="message-input" name="content" placeholder="Écrire un message..." required id="messageInput" rows="1"></textarea>
                    </div>
                    <button type="submit" class="send-btn">
                        <i class="fas fa-paper-plane"></i>
                        <span class="send-text">Envoyer</span>
                    </button>
                </form>
            <?php else: ?>
                <div class="no-conversation">
                    <i class="fas fa-comments"></i>
                    <h3>Aucune conversation sélectionnée</h3>
                    <p>Sélectionnez une conversation dans la liste pour commencer à discuter avec d'autres membres de la communauté BookSwap</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Fonction pour formater le temps (à inclure dans votre PHP)
        function getTimeAgo(timestamp) {
            const now = new Date().getTime();
            const diff = now - timestamp * 1000;
            
            const minutes = Math.floor(diff / 60000);
            const hours = Math.floor(diff / 3600000);
            const days = Math.floor(diff / 86400000);
            
            if (minutes < 1) return 'À l\'instant';
            if (minutes < 60) return `Il y a ${minutes} min`;
            if (hours < 24) return `Il y a ${hours} h`;
            if (days < 7) return `Il y a ${days} j`;
            return new Date(timestamp * 1000).toLocaleDateString();
        }

        // Menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const toggle = document.querySelector('.mobile-menu-toggle');
            const navLinks = document.querySelector('.nav-links');
            const authButtons = document.querySelector('.auth-buttons');
            const overlay = document.querySelector('.mobile-overlay');
            const body = document.body;

            function toggleMenu() {
                const isActive = toggle.classList.toggle('active');
                navLinks.classList.toggle('active', isActive);
                authButtons.classList.toggle('active', isActive);
                overlay.classList.toggle('active', isActive);
                body.style.overflow = isActive ? 'hidden' : '';
            }

            function closeMenu() {
                toggle.classList.remove('active');
                navLinks.classList.remove('active');
                authButtons.classList.remove('active');
                overlay.classList.remove('active');
                body.style.overflow = '';
            }

            // Événements
            toggle.addEventListener('click', toggleMenu);
            overlay.addEventListener('click', closeMenu);
            
            navLinks.addEventListener('click', function(e) {
                if (e.target.tagName === 'A') {
                    closeMenu();
                }
            });
            
            authButtons.addEventListener('click', function(e) {
                if (e.target.tagName === 'A') {
                    closeMenu();
                }
            });

            // Fermer le menu en redimensionnant
            window.addEventListener('resize', function() {
                if (window.innerWidth > 768) {
                    closeMenu();
                }
            });

            // Auto-resize du textarea
            const messageInput = document.getElementById('messageInput');
            if (messageInput) {
                messageInput.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
                });
            }

            // Scroll vers le bas des messages
            const messageList = document.getElementById('messageList');
            if (messageList) {
                messageList.scrollTop = messageList.scrollHeight;
            }

            // Recherche de conversations
            const searchInput = document.getElementById('searchConversations');
            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const searchTerm = this.value.toLowerCase();
                    const conversations = document.querySelectorAll('.conversation-item');
                    
                    conversations.forEach(conv => {
                        const username = conv.getAttribute('data-username').toLowerCase();
                        if (username.includes(searchTerm)) {
                            conv.style.display = 'flex';
                        } else {
                            conv.style.display = 'none';
                        }
                    });
                });
            }

            // Touche Entrée pour envoyer le message (sans Shift)
            if (messageInput) {
                messageInput.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter' && !e.shiftKey) {
                        e.preventDefault();
                        this.form.dispatchEvent(new Event('submit', { cancelable: true }));
                    }
                });
            }
        });

        // Gestion responsive des conversations
        function selectConversation(userId) {
            if (window.innerWidth <= 768) {
                document.getElementById('conversationsSidebar').classList.add('hidden');
                document.getElementById('conversationContent').classList.add('active');
            }
            // La redirection se fait via le lien
        }

        function showConversations() {
            if (window.innerWidth <= 768) {
                document.getElementById('conversationsSidebar').classList.remove('hidden');
                document.getElementById('conversationContent').classList.remove('active');
            }
        }

        function sendMessage() {
            const input = document.getElementById('messageInput');
            if (input && input.value.trim() !== '') {
                // Réinitialiser la hauteur du textarea
                input.style.height = 'auto';
                return true;
            }
            return false;
        }

        // Détection du type d'appareil
        function isTouchDevice() {
            return 'ontouchstart' in window || navigator.maxTouchPoints > 0;
        }

        // Optimisation pour les appareils tactiles
        if (isTouchDevice()) {
            document.body.classList.add('touch-device');
            // Cacher le texte du bouton envoyer sur mobile pour économiser l'espace
            const sendTexts = document.querySelectorAll('.send-text');
            sendTexts.forEach(text => {
                if (window.innerWidth <= 480) {
                    text.style.display = 'none';
                }
            });
        }

        // Gestion du clavier virtuel sur mobile
        let initialViewportHeight = window.innerHeight;
        window.addEventListener('resize', function() {
            if (window.innerWidth <= 768) {
                const messageInput = document.querySelector('.message-input');
                if (messageInput && document.activeElement === messageInput) {
                    setTimeout(() => {
                        const messageList = document.getElementById('messageList');
                        if (messageList) {
                            messageList.scrollTop = messageList.scrollHeight;
                        }
                    }, 300);
                }
            }
        });

        // Amélioration des performances sur mobile
        if (window.innerWidth <= 768) {
            // Désactiver les animations lourdes sur mobile
            const style = document.createElement('style');
            style.textContent = `
                .conversation-item:hover {
                    transform: none !important;
                }
            `;
            document.head.appendChild(style);
        }
    </script>

    <?php
    // Fonction helper pour le formatage du temps (à mettre dans votre PHP)
    function getTimeAgo($timestamp) {
        $now = time();
        $diff = $now - $timestamp;
        
        if ($diff < 60) return 'À l\'instant';
        if ($diff < 3600) return 'Il y a ' . floor($diff / 60) . ' min';
        if ($diff < 86400) return 'Il y a ' . floor($diff / 3600) . ' h';
        if ($diff < 604800) return 'Il y a ' . floor($diff / 86400) . ' j';
        
        return date('d/m/Y', $timestamp);
    }
    ?>
</body>
</html>