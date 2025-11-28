<?php
class AuthController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    public function login($email, $password) {
        try {
            // InfinityFree peut avoir des limitations, donc on fait une requête simple
            $stmt = $this->db->prepare("SELECT id, username, email, password, full_name, is_admin FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // Vérifier le mot de passe
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['is_admin'] = (bool)($user['is_admin'] ?? 0);
                    return true;
                }
            }
            return false;
        } catch (Exception $e) {
            // Log l'erreur mais ne l'affiche pas à l'utilisateur
            error_log("Auth Error: " . $e->getMessage());
            return false;
        }
    }

    public function register($user_data) {
        try {
            // Vérifier si l'email ou le nom d'utilisateur existe déjà
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
            $stmt->execute([$user_data['email'], $user_data['username']]);
            if ($stmt->fetch()) {
                return "Email ou nom d'utilisateur déjà utilisé";
            }

            // Hasher le mot de passe
            $hashedPassword = password_hash($user_data['password'], PASSWORD_DEFAULT);
            
            // Insérer le nouvel utilisateur
            $stmt = $this->db->prepare("INSERT INTO users (username, email, password, full_name, university, phone, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
            
            $success = $stmt->execute([
                $user_data['username'],
                $user_data['email'],
                $hashedPassword,
                $user_data['full_name'],
                $user_data['university'],
                $user_data['phone'] ?? null
            ]);

            if ($success) {
                return true;
            }
            
            return "Erreur lors de l'inscription";
        } catch (PDOException $e) {
            error_log("Register error: " . $e->getMessage());
            return "Erreur système. Veuillez réessayer.";
        }
    }

    public function logout() {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
?>