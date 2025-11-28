<?php
class User {
    private $conn;
    private $table_name = "users";

    public $id;
    public $username;
    public $email;
    public $password;
    public $full_name;
    public $university;
    public $phone;
    public $profile_picture;
    public $rating;
    public $is_admin;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Vérifier si l'utilisateur existe par email
    public function emailExists() {
        $query = "SELECT id, username, password, is_admin, full_name, email, university, phone
                  FROM " . $this->table_name . " 
                  WHERE email = ? 
                  LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->email);
        $stmt->execute();
        
        if($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id = $row['id'];
            $this->username = $row['username'];
            $this->password = $row['password'];
            $this->is_admin = $row['is_admin'];
            $this->full_name = $row['full_name'];
            $this->email = $row['email'];
            $this->university = $row['university'];
            $this->phone = $row['phone'];
            return true;
        }
        return false;
    }

    // Vérifier si le nom d'utilisateur existe
    public function usernameExists() {
        $query = "SELECT id FROM " . $this->table_name . " WHERE username = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->username);
        $stmt->execute();
        
        return $stmt->rowCount() > 0;
    }

    // Créer un utilisateur
    public function create() {
        // Vérifier d'abord si l'email ou le username existe déjà
        if($this->emailExists() || $this->usernameExists()) {
            return false;
        }

        $query = "INSERT INTO " . $this->table_name . " 
                 SET username=:username, email=:email, password=:password, 
                     full_name=:full_name, university=:university, phone=:phone";
        
        $stmt = $this->conn->prepare($query);
        
        // Nettoyer les données
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->email = htmlspecialchars(strip_tags($this->email));
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->university = htmlspecialchars(strip_tags($this->university));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        
        // Hasher le mot de passe
        $this->password = password_hash($this->password, PASSWORD_DEFAULT);
        
        // Liaison des paramètres
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":email", $this->email);
        $stmt->bindParam(":password", $this->password);
        $stmt->bindParam(":full_name", $this->full_name);
        $stmt->bindParam(":university", $this->university);
        $stmt->bindParam(":phone", $this->phone);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Mettre à jour un utilisateur
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET username=:username, full_name=:full_name, university=:university, 
                     phone=:phone, profile_picture=:profile_picture 
                 WHERE id=:id";
        
        $stmt = $this->conn->prepare($query);
        
        $this->username = htmlspecialchars(strip_tags($this->username));
        $this->full_name = htmlspecialchars(strip_tags($this->full_name));
        $this->university = htmlspecialchars(strip_tags($this->university));
        $this->phone = htmlspecialchars(strip_tags($this->phone));
        $this->profile_picture = htmlspecialchars(strip_tags($this->profile_picture));
        
        $stmt->bindParam(":username", $this->username);
        $stmt->bindParam(":full_name", $this->full_name);
        $stmt->bindParam(":university", $this->university);
        $stmt->bindParam(":phone", $this->phone);
        $stmt->bindParam(":profile_picture", $this->profile_picture);
        $stmt->bindParam(":id", $this->id);
        
        return $stmt->execute();
    }

    // Obtenir les statistiques d'un utilisateur
    public function getStats($user_id) {
        $stats = array();
        
        try {
            // Nombre de livres proposés
            $query = "SELECT COUNT(*) as total_books FROM books WHERE owner_id = ?";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $user_id);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['total_books'] = $row['total_books'];
            
            // Nombre d'échanges réalisés
            $query = "SELECT COUNT(*) as total_exchanges FROM exchanges WHERE borrower_id = ? AND status = 'terminé'";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(1, $user_id);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $stats['total_exchanges'] = $row['total_exchanges'];
            
        } catch(PDOException $e) {
            // Valeurs par défaut en cas d'erreur
            $stats['total_books'] = 0;
            $stats['total_exchanges'] = 0;
        }
        
        return $stats;
    }

    // Récupérer tous les utilisateurs (pour l'admin)
    public function readAll() {
        $query = "SELECT id, username, email, full_name, university, phone, is_admin, created_at 
                  FROM " . $this->table_name . " 
                  ORDER BY created_at DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Récupérer un utilisateur par ID
    public function readOne() {
        $query = "SELECT id, username, email, full_name, university, phone, profile_picture, rating, is_admin, created_at 
                  FROM " . $this->table_name . " 
                  WHERE id = ? LIMIT 0,1";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();
        
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($row) {
            $this->username = $row['username'];
            $this->email = $row['email'];
            $this->full_name = $row['full_name'];
            $this->university = $row['university'];
            $this->phone = $row['phone'];
            $this->profile_picture = $row['profile_picture'];
            $this->rating = $row['rating'];
            $this->is_admin = $row['is_admin'];
            return true;
        }
        return false;
    }

    // Supprimer un utilisateur
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        
        return $stmt->execute();
    }

    // Mettre à jour le mot de passe
    public function updatePassword($new_password) {
        $query = "UPDATE " . $this->table_name . " SET password = ? WHERE id = ?";
        
        $stmt = $this->conn->prepare($query);
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt->bindParam(1, $hashed_password);
        $stmt->bindParam(2, $this->id);
        
        return $stmt->execute();
    }
}
?>