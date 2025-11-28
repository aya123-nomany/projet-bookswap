<?php
session_start();

// Configuration de base de données
define('DB_HOST', 'sql306.infinityfree.com');
define('DB_NAME', 'if0_40367952_bookshare');
define('DB_USER', 'if0_40367952');
define('DB_PASS', 'KO1NrdEPMV');

function getDBConnection() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $pdo;
    } catch(PDOException $e) {
        die("Erreur de connexion à la base de données");
    }
}

// Vérifier si l'utilisateur est admin
function isAdmin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

// Redirection si pas admin
if (!isAdmin()) {
    header('Location: login.php');
    exit();
}

$db = getDBConnection();

// Récupérer l'utilisateur
$user_id = $_GET['id'];
$user = $db->prepare("SELECT * FROM users WHERE id = ?");
$user->execute([$user_id]);
$user = $user->fetch();

if (!$user) {
    die("Utilisateur non trouvé");
}

// Supprimer un livre
if (isset($_GET['delete_book'])) {
    $book_id = $_GET['delete_book'];
    $stmt = $db->prepare("DELETE FROM books WHERE id = ? AND user_id = ?");
    $stmt->execute([$book_id, $user_id]);
    $_SESSION['message'] = "Livre supprimé avec succès";
    header("Location: user_books.php?id=$user_id");
    exit();
}

// Récupérer les livres de l'utilisateur
$books = $db->prepare("SELECT * FROM books WHERE user_id = ? ORDER BY created_at DESC");
$books->execute([$user_id]);
$books = $books->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livres de <?= htmlspecialchars($user['username']) ?> | BookShare Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --primary: #1a1a2e;
            --secondary: #16213e;
            --accent: #00a8ff;
            --light: #f7f9fb;
        }

        body {
            background: var(--light);
            font-family: "Segoe UI", sans-serif;
        }

        .sidebar {
            background: var(--primary);
            color: white;
            height: 100vh;
            position: fixed;
            width: 250px;
            padding-top: 20px;
        }

        .sidebar a {
            color: #dcdcdc;
            text-decoration: none;
            display: block;
            padding: 12px 20px;
            margin: 4px 0;
            border-radius: 8px;
            transition: 0.3s;
        }

        .sidebar a:hover, .sidebar a.active {
            background: var(--secondary);
            color: var(--accent);
        }

        .main {
            margin-left: 250px;
            padding: 20px;
        }

        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }
            .main {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <h4 class="text-center mb-4"><i class="fa-solid fa-book"></i> BookShare Admin</h4>
    <a href="admin.php"><i class="fa-solid fa-chart-line"></i> Tableau de bord</a>
    <a href="admin_users.php"><i class="fa-solid fa-users"></i> Utilisateurs</a>
    <a href="admin_books.php"><i class="fa-solid fa-book"></i> Livres</a>
    <a href="admin_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
    <a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><i class="fa-solid fa-book"></i> Livres de <?= htmlspecialchars($user['username']) ?></h2>
            <a href="admin_users.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour aux utilisateurs
            </a>
        </div>

        <?php if (isset($_SESSION['message'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="row">
                    <?php if (empty($books)): ?>
                        <div class="col-12 text-center py-5">
                            <i class="fas fa-book fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Aucun livre trouvé</h5>
                        </div>
                    <?php else: ?>
                        <?php foreach ($books as $book): ?>
                        <div class="col-md-6 col-lg-4 mb-4">
                            <div class="card h-100">
                                <div class="card-body">
                                    <h5 class="card-title"><?= htmlspecialchars($book['title']) ?></h5>
                                    <p class="card-text">
                                        <strong>Auteur:</strong> <?= htmlspecialchars($book['author']) ?><br>
                                        <strong>Genre:</strong> <?= htmlspecialchars($book['genre']) ?><br>
                                        <strong>État:</strong> 
                                        <span class="badge bg-<?= $book['available'] ? 'success' : 'warning' ?>">
                                            <?= $book['available'] ? 'Disponible' : 'Indisponible' ?>
                                        </span>
                                    </p>
                                    <p class="card-text"><small class="text-muted">
                                        Ajouté le: <?= date('d/m/Y', strtotime($book['created_at'])) ?>
                                    </small></p>
                                </div>
                                <div class="card-footer">
                                    <a href="user_books.php?id=<?= $user_id ?>&delete_book=<?= $book['id'] ?>" 
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer ce livre ?')">
                                        <i class="fas fa-trash"></i> Supprimer
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>