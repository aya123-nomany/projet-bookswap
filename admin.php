<?php

session_start();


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


function isAdmin() {
    return isset($_SESSION['user_id']) && isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}


if (!isAdmin()) {
    header('Location: login.php');
    exit();
}

$db = getDBConnection();


try {
    $stats = [
        'users' => $db->query("SELECT COUNT(*) FROM users WHERE is_admin = 0")->fetchColumn(),
        'books' => $db->query("SELECT COUNT(*) FROM books")->fetchColumn(),
        'messages' => $db->query("SELECT COUNT(*) FROM messages")->fetchColumn(),
        'reviews' => $db->query("SELECT COUNT(*) FROM reviews")->fetchColumn(),
        'exchanges' => $db->query("SELECT COUNT(*) FROM exchanges")->fetchColumn(),
    ];
    
    $users = $db->query("SELECT id, username, email, university, phone, rating, is_admin, created_at FROM users ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
} catch(Exception $e) {
   
    $stats = [
        'users' => 0,
        'books' => 0,
        'messages' => 0,
        'reviews' => 0,
        'exchanges' => 0,
    ];
    $users = [];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de bord Admin | BookSwap</title>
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
            font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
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

        .stat-card {
            text-align: center;
            padding: 20px;
            color: white;
            border-radius: 12px;
        }

        .table th {
            background: var(--secondary);
            color: white;
        }

        .mobile-toggle {
            display: none;
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 15px;
            margin-bottom: 20px;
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
            
            .mobile-toggle {
                display: block;
            }
            
            .sidebar.collapsed {
                display: none;
            }
        }
    </style>
</head>
<body>


<button class="mobile-toggle" id="sidebarToggle">
    <i class="fas fa-bars"></i> Menu
</button>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <h4 class="text-center mb-4"><i class="fa-solid fa-book"></i> BookSwap Admin</h4>
    <a href="admin.php" class="active"><i class="fa-solid fa-chart-line"></i> Tableau de bord</a>
    <a href="admin_users.php"><i class="fa-solid fa-users"></i> Utilisateurs</a>
    <a href="admin_books.php"><i class="fa-solid fa-book"></i> Livres</a>
    <a href="admin_messages.php"><i class="fa-solid fa-envelope"></i> Messages</a>
    <a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <div class="container-fluid">
        <h2 class="mb-4"><i class="fa-solid fa-gauge"></i> Tableau de bord Admin</h2>

        <!-- STATISTIQUES -->
        <div class="row g-3 mb-4">
            <div class="col-md-4 col-sm-6">
                <div class="stat-card bg-primary">
                    <h4><i class="fa-solid fa-users"></i></h4>
                    <h5><?= $stats['users'] ?> Utilisateurs</h5>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card bg-success">
                    <h4><i class="fa-solid fa-book"></i></h4>
                    <h5><?= $stats['books'] ?> Livres</h5>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card bg-info">
                    <h4><i class="fa-solid fa-exchange-alt"></i></h4>
                    <h5><?= $stats['exchanges'] ?> Échanges</h5>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card bg-warning">
                    <h4><i class="fa-solid fa-envelope"></i></h4>
                    <h5><?= $stats['messages'] ?> Messages</h5>
                </div>
            </div>
            <div class="col-md-4 col-sm-6">
                <div class="stat-card bg-danger">
                    <h4><i class="fa-solid fa-star"></i></h4>
                    <h5><?= $stats['reviews'] ?> Avis</h5>
                </div>
            </div>
        </div>

        <!-- TABLE DES UTILISATEURS -->
        <div class="card p-3">
            <h4><i class="fa-solid fa-users"></i> Derniers utilisateurs</h4>
            <div class="table-responsive">
                <table class="table table-striped align-middle mt-3">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom d'utilisateur</th>
                            <th>Email</th>
                            <th>Université</th>
                            <th>Date création</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?= $user['id'] ?></td>
                            <td><?= htmlspecialchars($user['username']) ?></td>
                            <td><?= htmlspecialchars($user['email']) ?></td>
                            <td><?= htmlspecialchars($user['university']) ?></td>
                            <td><?= $user['created_at'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</div>

<script>
    // Toggle sidebar sur mobile
    document.getElementById('sidebarToggle').addEventListener('click', function() {
        const sidebar = document.getElementById('sidebar');
        sidebar.classList.toggle('collapsed');
    });
</script>

</body>
</html>