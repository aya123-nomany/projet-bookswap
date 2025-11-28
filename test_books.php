<?php
// test_book.php - Test de la classe Book
header('Content-Type: text/html; charset=utf-8');
echo "<h2>Test de la classe Book</h2>";

try {
    // Inclure la configuration et la classe
    include_once '../config/database.php';
    include_once '../classes/Book.php';
    
    // Initialiser la base de données
    $database = new Database();
    $db = $database->getConnection();
    
    if ($db) {
        echo "✓ Connexion à la base de données réussie<br><br>";
        
        // TEST 1: Création d'un livre
        echo "<h3>1. Test de création d'un livre</h3>";
        $book = new Book($db);
        
        // Définir les propriétés
        $book->title = "Livre de test";
        $book->author = "Auteur Test";
        $book->type = "vente";
        $book->condition = "bon";
        $book->price = 50.00;
        $book->description = "Description test";
        $book->image = "default_book.jpg";
        $book->owner_id = 1; // ID d'un utilisateur existant
        
        if ($book->create()) {
            echo "✓ Livre créé avec succès (ID: " . $book->id . ")<br>";
        } else {
            echo "✗ Erreur création livre<br>";
        }
        
        // TEST 2: Lecture des livres
        echo "<h3>2. Test de lecture des livres</h3>";
        $books = $book->readAll();
        echo "Livres trouvés: " . count($books) . "<br>";
        
        if (count($books) > 0) {
            echo "<pre>";
            print_r($books[0]); // Afficher le premier livre
            echo "</pre>";
        }
        
        // TEST 3: Livres d'un utilisateur
        echo "<h3>3. Test livres utilisateur</h3>";
        $userBooks = $book->getUserBooks(1);
        echo "Livres de l'utilisateur 1: " . count($userBooks) . "<br>";
        
        // TEST 4: Vérification des données insérées
        echo "<h3>4. Vérification des données</h3>";
        if ($book->id) {
            $stmt = $db->prepare("SELECT * FROM books WHERE id = ?");
            $stmt->execute([$book->id]);
            $createdBook = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($createdBook) {
                echo "✓ Données vérifiées en base:<br>";
                echo "<pre>";
                echo "Title: " . $createdBook['title'] . "\n";
                echo "Author: " . $createdBook['author'] . "\n";
                echo "Type: " . $createdBook['type'] . "\n";
                echo "Condition: " . $createdBook['condition'] . "\n";
                echo "Price: " . $createdBook['price'] . "\n";
                echo "</pre>";
            }
        }
        
    } else {
        echo "✗ Erreur de connexion à la base de données<br>";
    }
    
} catch (Exception $e) {
    echo "✗ Erreur: " . $e->getMessage() . "<br>";
    echo "Détails: " . $e->getTraceAsString() . "<br>";
}

// TEST 5: Structure de la table (debug)
echo "<h3>5. Debug - Structure de la table</h3>";
try {
    $stmt = $db->query("DESCRIBE books");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1'>";
    echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Default</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>" . $col['Field'] . "</td>";
        echo "<td>" . $col['Type'] . "</td>";
        echo "<td>" . $col['Null'] . "</td>";
        echo "<td>" . $col['Key'] . "</td>";
        echo "<td>" . $col['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (Exception $e) {
    echo "Erreur structure table: " . $e->getMessage();
}
?>