<?php
// Fichier pour déboguer votre page originale
session_start();

// Activer l'affichage des erreurs
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h1>Débogage Page Profil</h1>";

// Test de la session
echo "<h2>Test Session:</h2>";
echo "<pre>";
print_r($_SESSION);
echo "</pre>";

// Test des includes
echo "<h2>Test Includes:</h2>";
$files_to_check = [
    'config.php',
    'models/Book.php',
    'models/User.php',
    'controllers/AuthController.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✓ $file existe</p>";
    } else {
        echo "<p style='color: red;'>✗ $file n'existe pas</p>";
    }
}

// Test de la connexion DB
echo "<h2>Test Base de données:</h2>";
try {
    require_once 'config.php';
    $db = getDBConnection();
    echo "<p style='color: green;'>✓ Connexion DB réussie</p>";
    
    // Test des tables
    $tables = ['users', 'books'];
    foreach ($tables as $table) {
        try {
            $result = $db->query("SELECT 1 FROM $table LIMIT 1");
            echo "<p style='color: green;'>✓ Table $table existe</p>";
        } catch (Exception $e) {
            echo "<p style='color: red;'>✗ Table $table n'existe pas: " . $e->getMessage() . "</p>";
        }
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Erreur DB: " . $e->getMessage() . "</p>";
}

// Test des classes
echo "<h2>Test Classes:</h2>";
$classes = ['Book', 'User', 'AuthController'];
foreach ($classes as $class) {
    if (class_exists($class)) {
        echo "<p style='color: green;'>✓ Classe $class existe</p>";
    } else {
        echo "<p style='color: red;'>✗ Classe $class n'existe pas</p>";
    }
}

// Test de l'authentification
echo "<h2>Test Authentification:</h2>";
if (isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
    echo "<p style='color: green;'>✓ Utilisateur connecté (ID: " . $_SESSION['user_id'] . ")</p>";
} else {
    echo "<p style='color: red;'>✗ Utilisateur non connecté</p>";
    echo "<p><a href='login.php'>Se connecter</a></p>";
}
?>