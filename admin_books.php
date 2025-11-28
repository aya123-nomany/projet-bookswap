<?php
session_start();


error_log("Session content: " . print_r($_SESSION, true));

if (!isset($_SESSION['user_id'])) {
    error_log("User not logged in, redirecting to login.php");
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    error_log("User is not admin, redirecting to index.php");
    header('Location: ../index.php');
    exit();
}

$host = 'sql306.infinityfree.com';
$dbname = 'if0_40367952_bookshare';
$username = 'if0_40367952';
$password = 'KO1NrdEPMV';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données: " . $e->getMessage());
}


$books = [];
$message = '';

try {
    
    $query = "SELECT * FROM books ORDER BY created_at DESC";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
    $message = "Erreur lors du chargement: " . $e->getMessage();
}


if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $book_id = intval($_GET['delete']);
    
    try {
        $stmt = $db->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$book_id]);
        $message = "Livre supprimé avec succès";
        
       
        $stmt = $db->prepare("SELECT * FROM books ORDER BY created_at DESC");
        $stmt->execute();
        $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } catch(Exception $e) {
        $message = "Erreur lors de la suppression: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Livres - BookSwap</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body { 
            background: #f8f9fa; 
            font-family: 'Segoe UI', sans-serif; 
            margin: 0; 
            padding: 0; 
        }
        .sidebar { 
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%); 
            color: white; 
            height: 100vh; 
            padding: 20px; 
            position: fixed; 
            width: 250px; 
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        .sidebar a { 
            color: #dcdcdc; 
            text-decoration: none; 
            display: block; 
            padding: 12px 15px; 
            margin: 5px 0; 
            border-radius: 8px; 
            transition: all 0.3s ease; 
        }
        .sidebar a:hover, .sidebar a.active { 
            background: rgba(0, 168, 255, 0.1); 
            color: #00a8ff; 
            transform: translateX(5px); 
        }
        .main-content { 
            margin-left: 250px; 
            padding: 30px; 
            min-height: 100vh; 
        }
        .card { 
            border: none; 
            border-radius: 15px; 
            box-shadow: 0 4px 20px rgba(0,0,0,0.1); 
            margin-bottom: 25px; 
        }
        .stats-card { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            border-radius: 15px; 
            padding: 20px; 
            text-align: center; 
            margin-bottom: 20px;
        }
        .table th {
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            color: white;
            border: none;
            padding: 15px;
        }
        .table td {
            padding: 15px;
            vertical-align: middle;
            border-bottom: 1px solid #eee;
        }
        .badge {
            font-size: 0.8em;
            padding: 6px 12px;
            border-radius: 20px;
        }
        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>


<div class="sidebar">
    <h4 class="text-center mb-4" style="color: #00a8ff;">
        <i class="fa-solid fa-book"></i> BookSwap Admin
    </h4>
    <a href="admin.php"><i class="fa-solid fa-chart-line"></i> Tableau de bord</a>
    <a href="admin_users.php"><i class="fa-solid fa-users"></i> Utilisateurs</a>
    <a href="admin_books.php" class="active"><i class="fa-solid fa-book"></i> Livres</a>
    <a href="admin_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
    <a href="../index.php" class="text-warning"><i class="fa-solid fa-home"></i> Site Principal</a>
    <a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
</div>


<div class="main-content">
    <div class="container-fluid">
        
       
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2 class="mb-0" style="color: #16213e;">
                <i class="fa-solid fa-book me-2"></i>Gestion des Livres
            </h2>
            <div class="stats-card" style="width: 200px;">
                <i class="fa-solid fa-book fa-2x mb-2"></i>
                <div class="stats-number"><?php echo count($books); ?></div>
                <small>Livres affichés</small>
            </div>
        </div>

        
        <?php if (!empty($message)): ?>
            <div class="alert alert-<?php echo strpos($message, 'succès') !== false ? 'success' : 'danger'; ?> alert-dismissible fade show">
                <i class="fa-solid fa-<?php echo strpos($message, 'succès') !== false ? 'check' : 'exclamation-triangle'; ?> me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

       
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-dark">
                    <i class="fa-solid fa-list me-2"></i>Liste des livres
                    <span class="badge bg-primary ms-2"><?php echo count($books); ?></span>
                </h5>
            </div>
            <div class="card-body">
                <?php if (empty($books)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-book-open fa-4x text-muted mb-3"></i>
                        <h5 class="text-muted">Aucun livre trouvé</h5>
                        <p class="text-muted">Il n'y a pas de livres dans la base de données pour le moment.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Description</th>
                                    <th>Date d'ajout</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($books as $book): ?>
                                <tr>
                                    <td>
                                        <span class="badge bg-dark">#<?php echo htmlspecialchars($book['id']); ?></span>
                                    </td>
                                    <td>
                                        <strong class="text-primary"><?php echo htmlspecialchars($book['title']); ?></strong>
                                        <?php if (isset($book['isbn']) && !empty($book['isbn'])): ?>
                                            <br>
                                            <small class="text-muted">ISBN: <?php echo htmlspecialchars($book['isbn']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <i class="fa-solid fa-user-pen me-2 text-muted"></i>
                                        <?php echo htmlspecialchars($book['author']); ?>
                                    </td>
                                    <td>
                                        <?php if (isset($book['description']) && !empty($book['description'])): ?>
                                            <small><?php echo htmlspecialchars(substr($book['description'], 0, 100)); ?>...</small>
                                        <?php else: ?>
                                            <small class="text-muted">Aucune description</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <i class="fa-solid fa-calendar me-1"></i>
                                            <?php 
                                                if (isset($book['created_at'])) {
                                                    $date = new DateTime($book['created_at']);
                                                    echo $date->format('d/m/Y');
                                                } else {
                                                    echo 'Date inconnue';
                                                }
                                            ?>
                                        </small>
                                    </td>
                                    <td>
                                        <a href="admin_books.php?delete=<?php echo $book['id']; ?>" 
                                           class="btn btn-danger btn-sm"
                                           onclick="return confirm('Êtes-vous sûr de vouloir supprimer le livre \'<?php echo addslashes($book['title']); ?>\' ? Cette action est irréversible.')">
                                            <i class="fas fa-trash me-1"></i> Supprimer
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

       
        <div class="card">
            <div class="card-body">
                <div class="alert alert-info border-0">
                    <div class="d-flex align-items-center">
                        <i class="fa-solid fa-info-circle fa-2x me-3" style="color: #0dcaf0;"></i>
                        <div>
                            <h6 class="alert-heading mb-1">Information</h6>
                            <p class="mb-0">Vous pouvez supprimer les livres inappropriés ou qui ne respectent pas les conditions d'utilisation.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>

document.addEventListener('DOMContentLoaded', function() {
    const deleteButtons = document.querySelectorAll('a[href*="delete"]');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const bookTitle = this.closest('tr').querySelector('strong.text-primary').textContent;
            if (!confirm('⚠️ ATTENTION ⚠️\n\nSupprimer le livre : "' + bookTitle + '"\n\nCette action est irréversible.')) {
                e.preventDefault();
            }
        });
    });
});
</script>
</body>
</html>