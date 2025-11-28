<?php
session_start();
require_once 'config.php';

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Non connecté']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit();
}

// Vérification CSRF
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    echo json_encode(['success' => false, 'error' => 'Erreur de sécurité']);
    exit();
}

$db = getDBConnection();
$sender_id = $_SESSION['user_id'];
$receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;
$message = isset($_POST['message']) ? trim($_POST['message']) : '';

// Validation
if (empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Message vide']);
    exit();
}

if ($receiver_id <= 0 || $sender_id == $receiver_id) {
    echo json_encode(['success' => false, 'error' => 'Destinataire invalide']);
    exit();
}

try {
    // Vérifier l'utilisateur
    $user_check = $db->prepare("SELECT id FROM users WHERE id = ?");
    $user_check->execute([$receiver_id]);
    
    if (!$user_check->fetch()) {
        echo json_encode(['success' => false, 'error' => 'Utilisateur non trouvé']);
        exit();
    }
    
    // Insérer le message
    $insert_query = "INSERT INTO messages (sender_id, receiver_id, content, created_at) 
                    VALUES (?, ?, ?, NOW())";
    $stmt = $db->prepare($insert_query);
    $stmt->execute([$sender_id, $receiver_id, $message]);
    
    echo json_encode(['success' => true]);
    
} catch(PDOException $e) {
    error_log("Erreur envoi message: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Erreur serveur']);
}
?>
<script>
    // Menu Burger Mobile
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');

    menuToggle.addEventListener('click', function() {
        mobileMenu.classList.toggle('active');
    });

    // Fermer le menu en cliquant en dehors
    document.addEventListener('click', function(event) {
        if (!event.target.closest('.navbar') && !event.target.closest('.menu-toggle')) {
            mobileMenu.classList.remove('active');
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
        messageInput.focus();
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
                    
                    // Rafraîchir les messages immédiatement
                    refreshMessages();
                    
                    // Afficher un message de succès (optionnel)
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
        notification.className = `alert alert-${type}`;
        notification.textContent = message;
        notification.style.position = 'fixed';
        notification.style.top = '100px';
        notification.style.right = '20px';
        notification.style.zIndex = '10000';
        notification.style.maxWidth = '300px';
        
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

    // Arrêter le rafraîchissement quand la page n'est pas visible
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            clearInterval(refreshInterval);
        } else {
            refreshMessages(); // Rafraîchir immédiatement quand la page redevient visible
            refreshInterval = setInterval(refreshMessages, 3000);
        }
    });

    // Rafraîchir quand la fenêtre redevient active
    window.addEventListener('focus', function() {
        refreshMessages();
    });

    // Démarrer le rafraîchissement automatique
    refreshMessages();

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

    // Fonction pour jouer un son de notification
    function playNotificationSound() {
        // Créer un son de notification simple
        const context = new (window.AudioContext || window.webkitAudioContext)();
        const oscillator = context.createOscillator();
        const gainNode = context.createGain();
        
        oscillator.connect(gainNode);
        gainNode.connect(context.destination);
        
        oscillator.frequency.value = 800;
        oscillator.type = 'sine';
        
        gainNode.gain.setValueAtTime(0, context.currentTime);
        gainNode.gain.linearRampToValueAtTime(0.1, context.currentTime + 0.01);
        gainNode.gain.linearRampToValueAtTime(0, context.currentTime + 0.1);
        
        oscillator.start(context.currentTime);
        oscillator.stop(context.currentTime + 0.1);
    }
</script>