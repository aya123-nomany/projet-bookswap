// notifications.php - Système de notifications
class NotificationSystem {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function sendNotification($user_id, $title, $message, $type = 'info') {
        $stmt = $this->db->prepare("
            INSERT INTO notifications (user_id, title, message, type, is_read, created_at) 
            VALUES (?, ?, ?, ?, 0, NOW())
        ");
        return $stmt->execute([$user_id, $title, $message, $type]);
    }
    
    // Rappel avant date de retour
    public function sendReturnReminder($exchange_id) {
        $stmt = $this->db->prepare("
            SELECT e.*, b.title, u.email, u.username 
            FROM exchanges e
            JOIN books b ON e.book_id = b.id
            JOIN users u ON e.borrower_id = u.id
            WHERE e.id = ? AND e.status = 'approved'
        ");
        $stmt->execute([$exchange_id]);
        $exchange = $stmt->fetch();
        
        if ($exchange) {
            $message = "Rappel: Le livre '{$exchange['title']}' doit être retourné le {$exchange['return_date']}";
            $this->sendNotification($exchange['borrower_id'], 'Rappel de retour', $message, 'reminder');
            
            // Envoyer un email (si configuré)
            $this->sendEmail($exchange['email'], 'Rappel de retour - BookShare', $message);
        }
    }
    
    // Vérifier les retards
    public function checkLateReturns() {
        $stmt = $this->db->prepare("
            SELECT e.*, b.title, u.username as borrower_name, owner.username as owner_name
            FROM exchanges e
            JOIN books b ON e.book_id = b.id
            JOIN users u ON e.borrower_id = u.id
            JOIN users owner ON b.user_id = owner.id
            WHERE e.status = 'approved' 
            AND e.return_date < CURDATE() 
            AND e.is_returned = 0
            AND e.late_notified = 0
        ");
        $stmt->execute();
        $lateExchanges = $stmt->fetchAll();
        
        foreach ($lateExchanges as $exchange) {
            // Notifier l'emprunteur
            $this->sendNotification(
                $exchange['borrower_id'], 
                'Retard de retour', 
                "Vous êtes en retard pour le retour du livre '{$exchange['title']}'. Merci de le retourner rapidement.",
                'warning'
            );
            
            // Notifier le propriétaire
            $this->sendNotification(
                $exchange['user_id'],
                'Retard signalé',
                "L'utilisateur {$exchange['borrower_name']} est en retard pour retourner votre livre '{$exchange['title']}'.",
                'warning'
            );
            
            // Marquer comme notifié
            $stmt = $this->db->prepare("UPDATE exchanges SET late_notified = 1 WHERE id = ?");
            $stmt->execute([$exchange['id']]);
        }
    }
}