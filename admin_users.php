<?php
session_start();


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


if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}


try {
    $db->query("SELECT is_blocked FROM users LIMIT 1");
} catch(Exception $e) {
    // La colonne n'existe pas, on la crée
    $db->query("ALTER TABLE users ADD COLUMN is_blocked TINYINT DEFAULT 0");
}


$message = '';
if (isset($_GET['action']) && isset($_GET['id'])) {
    $user_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    if ($action == 'block') {
        $stmt = $db->prepare("UPDATE users SET is_blocked = 1 WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $message = "Utilisateur bloqué avec succès";
        }
    }
    elseif ($action == 'unblock') {
        $stmt = $db->prepare("UPDATE users SET is_blocked = 0 WHERE id = ?");
        if ($stmt->execute([$user_id])) {
            $message = "Utilisateur débloqué avec succès";
        }
    }
    elseif ($action == 'delete') {
        $stmt = $db->prepare("DELETE FROM users WHERE id = ? AND is_admin = 0");
        if ($stmt->execute([$user_id])) {
            $message = "Utilisateur supprimé avec succès";
        }
    }
}


try {
    $users = $db->query("
        SELECT id, username, email, university, phone, is_admin, 
               COALESCE(is_blocked, 0) as is_blocked, created_at 
        FROM users 
        ORDER BY created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e) {
    
    $users = $db->query("
        SELECT id, username, email, university, phone, is_admin, created_at 
        FROM users 
        ORDER BY created_at DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    
    foreach ($users as &$user) {
        $user['is_blocked'] = 0;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs - BookShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
        }
        .sidebar {
            background: #1a1a2e;
            color: white;
            height: 100vh;
            padding: 20px;
            position: fixed;
            width: 250px;
        }
        .sidebar a {
            color: #dcdcdc;
            text-decoration: none;
            display: flex;
            align-items: center;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #16213e;
            color: #00a8ff;
        }
        .sidebar a i {
            margin-right: 10px;
            width: 20px;
            text-align: center;
        }
        .main-content {
            margin-left: 250px;
            padding: 30px;
            min-height: 100vh;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 20px;
        }
        .table th {
            background: #16213e;
            color: white;
            border: none;
            padding: 15px;
        }
        .table td {
            padding: 12px;
            vertical-align: middle;
        }
        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="sidebar">
    <h4 class="text-center mb-4"><i class="fa-solid fa-book"></i> BookShare Admin</h4>
    <a href="admin.php"><i class="fa-solid fa-chart-line"></i> Tableau de bord</a>
    <a href="admin_users.php" class="active"><i class="fa-solid fa-users"></i> Utilisateurs</a>
    <a href="admin_books.php"><i class="fa-solid fa-book"></i> Livres</a>
    <a href="admin_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
    <a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
</div>

<!-- Contenu principal -->
<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4"><i class="fa-solid fa-users"></i> Gestion des Utilisateurs</h2>

        <?php if (!empty($message)): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo htmlspecialchars($message); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Utilisateur</th>
                                <th>Email</th>
                                <th>Université</th>
                                <th>Statut</th>
                                <th>Date d'inscription</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($users)): ?>
                                <tr>
                                    <td colspan="7" class="text-center py-4">
                                        <i class="fas fa-users fa-2x text-muted mb-3"></i>
                                        <p class="text-muted mb-0">Aucun utilisateur trouvé</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><?php echo $user['id']; ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($user['username']); ?></strong>
                                        <?php if ($user['is_admin']): ?>
                                            <span class="badge bg-primary">Admin</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($user['email']); ?></td>
                                    <td><?php echo htmlspecialchars($user['university']); ?></td>
                                    <td>
                                        <?php if (isset($user['is_blocked']) && $user['is_blocked']): ?>
                                            <span class="badge bg-danger">Bloqué</span>
                                        <?php else: ?>
                                            <span class="badge bg-success">Actif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group">
                                            <?php if (!$user['is_admin']): ?>
                                                <!-- Boutons Bloquer/Débloquer -->
                                                <?php if (isset($user['is_blocked']) && $user['is_blocked']): ?>
                                                    <a href="admin_users.php?action=unblock&id=<?php echo $user['id']; ?>" 
                                                       class="btn btn-success btn-sm">
                                                        <i class="fas fa-unlock"></i> Débloquer
                                                    </a>
                                                <?php else: ?>
                                                    <a href="admin_users.php?action=block&id=<?php echo $user['id']; ?>" 
                                                       class="btn btn-warning btn-sm">
                                                        <i class="fas fa-ban"></i> Bloquer
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <!-- Bouton Supprimer -->
                                                <a href="admin_users.php?action=delete&id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-danger btn-sm"
                                                   onclick="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?')">
                                                    <i class="fas fa-trash"></i> Supprimer
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted">Admin</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>