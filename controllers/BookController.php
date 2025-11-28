<?php
class BookController {
    private $db;
    
    public function __construct($db) {
        $this->db = $db;
    }
    
    public function getAllBooks($limit = null) {
        try {
            $sql = "SELECT b.*, u.username as owner_name, u.full_name as owner_fullname 
                    FROM books b 
                    LEFT JOIN users u ON b.owner_id = u.id 
                    WHERE b.is_available = 1 
                    ORDER BY b.created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("BookController Error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getBookById($id) {
        try {
            $stmt = $this->db->prepare("SELECT b.*, u.username as owner_name, u.full_name as owner_fullname 
                                       FROM books b 
                                       LEFT JOIN users u ON b.owner_id = u.id 
                                       WHERE b.id = ?");
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("getBookById Error: " . $e->getMessage());
            return null;
        }
    }
    
    public function getBooksByCategory($category, $limit = null) {
        try {
            $sql = "SELECT b.*, u.username as owner_name 
                    FROM books b 
                    LEFT JOIN users u ON b.owner_id = u.id 
                    WHERE b.category = ? AND b.is_available = 1 
                    ORDER BY b.created_at DESC";
            
            if ($limit) {
                $sql .= " LIMIT " . (int)$limit;
            }
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$category]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getBooksByCategory Error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getBooksByUser($user_id) {
        try {
            $stmt = $this->db->prepare("SELECT * FROM books WHERE owner_id = ? ORDER BY created_at DESC");
            $stmt->execute([$user_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("getBooksByUser Error: " . $e->getMessage());
            return [];
        }
    }
    
    public function addBook($book_data) {
        try {
            // CORRECTION : Utiliser les nouveaux noms de colonnes
            $stmt = $this->db->prepare("INSERT INTO books 
                (title, author, type, `condition`, price, description, image, owner_id, category, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
            
            $success = $stmt->execute([
                $book_data['title'],
                $book_data['author'],
                $book_data['type'],           // type au lieu de book_type
                $book_data['condition'],      // condition au lieu de book_condition
                $book_data['price'] ?? 0.00,
                $book_data['description'],
                $book_data['image'] ?? 'default_book.jpg',
                $book_data['owner_id'],
                $book_data['category']
            ]);
            
            return $success ? $this->db->lastInsertId() : false;
            
        } catch (PDOException $e) {
            error_log("addBook Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function updateBook($book_id, $book_data) {
        try {
            // CORRECTION : Utiliser les nouveaux noms de colonnes
            $stmt = $this->db->prepare("UPDATE books 
                SET title = ?, author = ?, type = ?, `condition` = ?, price = ?, 
                    description = ?, category = ?, updated_at = NOW() 
                WHERE id = ? AND owner_id = ?");
            
            return $stmt->execute([
                $book_data['title'],
                $book_data['author'],
                $book_data['type'],           // type au lieu de book_type
                $book_data['condition'],      // condition au lieu de book_condition
                $book_data['price'],
                $book_data['description'],
                $book_data['category'],
                $book_id,
                $book_data['owner_id']
            ]);
            
        } catch (PDOException $e) {
            error_log("updateBook Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function deleteBook($book_id, $user_id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM books WHERE id = ? AND owner_id = ?");
            return $stmt->execute([$book_id, $user_id]);
        } catch (PDOException $e) {
            error_log("deleteBook Error: " . $e->getMessage());
            return false;
        }
    }
    
    public function searchBooks($query) {
        try {
            $searchTerm = "%$query%";
            $stmt = $this->db->prepare("SELECT b.*, u.username as owner_name 
                                       FROM books b 
                                       LEFT JOIN users u ON b.owner_id = u.id 
                                       WHERE (b.title LIKE ? OR b.author LIKE ? OR b.description LIKE ?) 
                                       AND b.is_available = 1 
                                       ORDER BY b.created_at DESC");
            $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("searchBooks Error: " . $e->getMessage());
            return [];
        }
    }
    
    public function getCategories() {
        return [
            'literature' => 'Littérature',
            'science' => 'Sciences',
            'history' => 'Histoire',
            'art' => 'Art',
            'children' => 'Enfants'
        ];
    }
    
    public function getBookTypes() {
        return [
            'prêt' => 'Prêt',
            'vente' => 'Vente', 
            'échange' => 'Échange'
        ];
    }
    
    public function getBookConditions() {
        return [
            'neuf' => 'Neuf',
            'très bon' => 'Très bon état',
            'bon' => 'Bon état', 
            'acceptable' => 'État acceptable'
        ];
    }
}
?>