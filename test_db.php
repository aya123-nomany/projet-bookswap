<?php
// test_db.php
require_once 'config.php';

try {
    $db = getDBConnection();
    echo "<h3>✅ Connexion DB réussie</h3>";
    
    // Vérifier la table users
    $stmt = $db->query("DESCRIBE users");
    $columns = $stmt->fetchAll();
    
    echo "<h4>Structure de la table users:</h4>";
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $col) {
        echo "<tr>";
        echo "<td>{$col['Field']}</td>";
        echo "<td>{$col['Type']}</td>";
        echo "<td>{$col['Null']}</td>";
        echo "<td>{$col['Key']}</td>";
        echo "<td>{$col['Default']}</td>";
        echo "<td>{$col['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Vérifier les utilisateurs existants
    $stmt = $db->query("SELECT id, username, email, is_admin, created_at FROM users");
    $users = $stmt->fetchAll();
    
    echo "<h4>Utilisateurs existants:</h4>";
    if (empty($users)) {
        echo "<p>Aucun utilisateur trouvé</p>";
    } else {
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Admin</th><th>Créé le</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>{$user['id']}</td>";
            echo "<td>{$user['username']}</td>";
            echo "<td>{$user['email']}</td>";
            echo "<td>{$user['is_admin']}</td>";
            echo "<td>{$user['created_at']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
} catch (Exception $e) {
    echo "<h3>❌ Erreur: " . $e->getMessage() . "</h3>";
}
?>