<?php
session_start();
require_once 'config.php';

echo "<h2>Debug Complet - Système BookSwap</h2>";
echo "<style>body {font-family: Arial; margin: 20px;} .success {color: green;} .error {color: red;} .info {color: blue;}</style>";

try {
    $db = getDBConnection();
    echo "<p class='success'>✓ Connexion à la base de données réussie</p>";
    
    // Test 1: Vérifier la table books
    echo "<h3>1. Structure de la table 'books'</h3>";
    $stmt = $db->query("DESCRIBE books");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($columns) {
        echo "<table border='1' cellpadding='5'>";
        echo "<tr><th>Colonne</th><th>Type</th><th>Null</th><th>Clé</th><th>Default</th></tr>";
        foreach ($columns as $col) {
            echo "<tr>";
            echo "<td>{$col['Field']}</td>";
            echo "<td>{$col['Type']}</td>";
            echo "<td>{$col['Null']}</td>";
            echo "<td>{$col['Key']}</td>";
            echo "<td>{$col['Default']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='error'>✗ Table 'books' non trouvée ou vide</p>";
    }
    
    // Test 2: Vérifier les données existantes
    echo "<h3>2. Livres existants dans la base</h3>";
    $stmt = $db->query("SELECT * FROM books LIMIT 5");
    $existing_books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($existing_books) {
        echo "<p>Nombre de livres trouvés: " . count($existing_books) . "</p>";
        echo "<table border='1' cellpadding='5'>";
        echo "<tr>";
        foreach (array_keys($existing_books[0]) as $key) {
            echo "<th>$key</th>";
        }
        echo "</tr>";
        foreach ($existing_books as $book) {
            echo "<tr>";
            foreach ($book as $value) {
                echo "<td>" . (strlen($value) > 50 ? substr($value, 0, 50) . "..." : $value) . "</td>";
            }
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p class='info'>Aucun livre trouvé dans la base</p>";
    }
    
    // Test 3: Tester l'insertion avec différentes combinaisons de noms de colonnes
    echo "<h3>3. Test d'insertion</h3>";
    
    // Essai 1: Avec les noms de colonnes les plus courants
    $test_data = [
        'title' => 'Livre Test ' . date('H:i:s'),
        'author' => 'Auteur Test',
        'type' => 'vente',
        'condition' => 'bon',
        'price' => 50.00,
        'description' => 'Description de test',
        'image' => 'default_book.jpg',
        'owner_id' => 1,
        'is_available' => 1
    ];
    
    // Essayer différentes combinaisons de noms de colonnes
    $column_combinations = [
        ['type', 'condition'],
        ['book_type', 'book_condition'],
        ['type', 'book_condition'],
        ['book_type', 'condition']
    ];
    
    foreach ($column_combinations as $combo) {
        $type_col = $combo[0];
        $condition_col = $combo[1];
        
        echo "<h4>Essai avec: $type_col, $condition_col</h4>";
        
        try {
            $query = "INSERT INTO books (title, author, $type_col, $condition_col, price, description, image, owner_id, is_available, created_at) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())";
            
            $stmt = $db->prepare($query);
            $success = $stmt->execute([
                $test_data['title'],
                $test_data['author'],
                $test_data['type'],
                $test_data['condition'],
                $test_data['price'],
                $test_data['description'],
                $test_data['image'],
                $test_data['owner_id']
            ]);
            
            if ($success) {
                $book_id = $db->lastInsertId();
                echo "<p class='success'>✓ INSERTION RÉUSSIE avec $type_col et $condition_col (ID: $book_id)</p>";
                
                // Supprimer le test
                $db->query("DELETE FROM books WHERE id = $book_id");
                break; // Arrêter après le premier succès
            }
        } catch (PDOException $e) {
            echo "<p class='error'>✗ Échec avec $type_col et $condition_col: " . $e->getMessage() . "</p>";
        }
    }
    
    // Test 4: Vérifier la classe Book
    echo "<h3>4. Test de la classe Book</h3>";
    
    if (file_exists('models/Book.php')) {
        require_once 'models/Book.php';
        
        $book = new Book($db);
        
        // Tester la création
        $book->title = "Test Classe Book";
        $book->author = "Test Auteur";
        $book->type = "échange";
        $book->condition = "neuf";
        $book->price = 0;
        $book->description = "Test description";
        $book->image = "default_book.jpg";
        $book->owner_id = 1;
        
        if ($book->create()) {
            echo "<p class='success'>✓ Classe Book: création réussie (ID: $book->id)</p>";
            
            // Tester la lecture
            $user_books = $book->getUserBooks(1);
            echo "<p class='success'>✓ Classe Book: lecture réussie (" . count($user_books) . " livres trouvés)</p>";
            
            // Nettoyer
            $book->id = $book->id;
            $book->delete();
        } else {
            echo "<p class='error'>✗ Classe Book: échec de la création</p>";
        }
    } else {
        echo "<p class='error'>✗ Fichier models/Book.php non trouvé</p>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>✗ Erreur générale: " . $e->getMessage() . "</p>";
}

echo "<h3>5. Informations serveur</h3>";
echo "<pre>";
echo "PHP Version: " . PHP_VERSION . "\n";
echo "Session ID: " . session_id() . "\n";
echo "Upload Max Filesize: " . ini_get('upload_max_filesize') . "\n";
echo "Post Max Size: " . ini_get('post_max_size') . "\n";
echo "</pre>";
?>