<?php
session_start();


if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || $_SESSION['is_admin'] != 1) {
    header('Location: login.php');
    exit();
}


$host = 'sql306.infinityfree.com';
$dbname = 'if0_40367952_bookshare';
$username = 'if0_40367952';
$password = 'KO1NrdEPMV';

try {
    $db = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion à la base de données");
}


$messages = $db->query("
    SELECT m.*, u1.username as sender_name, u2.username as receiver_name 
    FROM messages m 
    LEFT JOIN users u1 ON m.sender_id = u1.id 
    LEFT JOIN users u2 ON m.receiver_id = u2.id 
    ORDER BY m.created_at DESC
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - BookShare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: Arial, sans-serif;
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
            display: block;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 5px;
            transition: 0.3s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #16213e;
            color: #00a8ff;
        }
        .main-content {
            margin-left: 250px;
            padding: 20px;
        }
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .table th {
            background: #16213e;
            color: white;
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


<div class="sidebar">
    <h4 class="text-center mb-4"><i class="fa-solid fa-book"></i> BookSwap Admin</h4>
    <a href="admin.php"><i class="fa-solid fa-chart-line"></i> Tableau de bord</a>
    <a href="admin_users.php"><i class="fa-solid fa-users"></i> Utilisateurs</a>
    <a href="admin_books.php"><i class="fa-solid fa-book"></i> Livres</a>
    <a href="admin_messages.php" class="active"><i class="fa-solid fa-envelope"></i> Messages</a>
    <a href="logout.php" class="text-danger"><i class="fa-solid fa-right-from-bracket"></i> Déconnexion</a>
</div>


<div class="main-content">
    <div class="container-fluid">
        <h2 class="mb-4"><i class="fa-solid fa-envelope"></i> Messages des Utilisateurs</h2>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Expéditeur</th>
                                <th>Destinataire</th>
                                <th>Message</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($messages)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">
                                        <i class="fas fa-envelope fa-2x mb-2"></i><br>
                                        Aucun message trouvé
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($messages as $message): ?>
                                <tr>
                                    <td><?php echo $message['id']; ?></td>
                                    <td><?php echo htmlspecialchars($message['sender_name']); ?></td>
                                    <td><?php echo htmlspecialchars($message['receiver_name']); ?></td>
                                    <td>
                                        <div class="message-preview">
                                            <?php echo htmlspecialchars(substr($message['message'], 0, 100)); ?>
                                            <?php echo strlen($message['message']) > 100 ? '...' : ''; ?>
                                        </div>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></td>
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

</body>
</html>