<?php

session_start();

define('SITE_URL', 'https://bookswap-platform.great-site.net');


$isLoggedIn = isset($_SESSION['user_id']);
$username = $_SESSION['username'] ?? 'Visiteur';
$isAdmin = $_SESSION['is_admin'] ?? false;

$article_id = $_GET['id'] ?? 1;

$blog_articles = [
    1 => [
        'id' => 1,
        'title' => 'Comment développer une habitude de lecture quotidienne',
        'content' => '
            <p>La lecture est une habitude enrichissante qui peut transformer votre vie. Voici quelques stratégies pour intégrer la lecture dans votre routine quotidienne :</p>
            
            <h3>1. Commencez petit</h3>
            <p>Ne vous fixez pas des objectifs trop ambitieux. Commencez par 10-15 minutes de lecture par jour. L\'important est la régularité, pas la quantité.</p>
            
            <h3>2. Choisissez le bon moment</h3>
            <p>Identifiez le moment de la journée où vous êtes le plus concentré. Pour beaucoup, c\'est le matin au réveil ou le soir avant de dormir.</p>
            
            <h3>3. Créez un environnement propice</h3>
            <p>Trouvez un endroit calme et confortable pour lire. Éteignez les distractions comme votre téléphone ou la télévision.</p>
        ',
        'image' => 'https://images.unsplash.com/photo-1456513080510-7bf3a84b82f8?ixlib=rb-4.0.3&auto=format&fit=crop&w=1200&q=80',
        'category' => 'Conseils',
        'date' => '15 Mai 2023',
        'author' => 'Marie Lambert',
        'read_time' => '5 min'
    ],
    2 => [
        'id' => 2,
        'title' => 'Les bienfaits de la lecture sur la santé mentale',
        'content' => '
            <p>La lecture n\'est pas seulement un passe-temps agréable, elle offre également de nombreux bienfaits pour la santé mentale.</p>
            
            <h3>Réduction du stress</h3>
            <p>Selon une étude de l\'Université du Sussex, lire pendant seulement 6 minutes peut réduire le stress de 68%.</p>
            
            <h3>Amélioration de la concentration</h3>
            <p>La lecture nécessite une attention soutenue, ce qui renforce votre capacité de concentration.</p>
        ',
        'image' => 'https://images.unsplash.com/photo-1481627834876-b7833e8f5570?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80',
        'category' => 'Santé',
        'date' => '15 Mai 2023',
        'author' => 'Marie Lambert',
        'read_time' => '4 min'
    ]
];


$article = $blog_articles[$article_id] ?? $blog_articles[1];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['title']); ?> | BookSwap</title>
    <style>
        :root {
            --primary-color: #0f75bc;
            --secondary-color: #f7941d;
            --light-color: #f6f9fc;
            --dark-color: #2c3e50;
            --white: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light-color);
            color: #333;
            line-height: 1.6;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        
        .navbar {
            background: var(--dark-color);
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
        }
        
        .nav-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            color: var(--white);
            font-weight: bold;
            font-size: 1.5rem;
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
        }
        
        .nav-links a {
            color: var(--white);
            text-decoration: none;
            transition: 0.3s;
        }
        
        .nav-links a:hover {
            color: var(--secondary-color);
        }
        
    
        .article-single {
            background: var(--white);
            border-radius: 15px;
            overflow: hidden;
            margin: 100px 0 50px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .article-header {
            padding: 2rem;
            text-align: center;
        }
        
        .article-category {
            background: var(--secondary-color);
            color: var(--white);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.9rem;
            display: inline-block;
            margin-bottom: 1rem;
        }
        
        .article-title {
            color: var(--dark-color);
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }
        
        .article-meta {
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .article-image {
            height: 400px;
            overflow: hidden;
        }
        
        .article-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .article-body {
            padding: 2rem;
            font-size: 1.1rem;
            line-height: 1.8;
        }
        
        .article-body h3 {
            color: var(--primary-color);
            margin: 2rem 0 1rem;
        }
        
        .article-navigation {
            display: flex;
            justify-content: space-between;
            padding: 2rem;
            border-top: 1px solid #eee;
        }
        
        .nav-btn {
            background: var(--primary-color);
            color: var(--white);
            padding: 0.8rem 1.5rem;
            border-radius: 25px;
            text-decoration: none;
            transition: 0.3s;
        }
        
        .nav-btn:hover {
            background: var(--secondary-color);
        }
    </style>
</head>
<body>
   
    <nav class="navbar">
        <div class="container nav-content">
            <div class="logo">BookSwap</div>
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="blog.php" style="color: var(--secondary-color);">Blog</a>
                <a href="about.php">À propos</a>
                <?php if($isLoggedIn): ?>
                    <a href="profile.php">Profil</a>
                <?php else: ?>
                    <a href="login.php">Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container">
        <div class="article-single">
            <div class="article-header">
                <span class="article-category"><?php echo $article['category']; ?></span>
                <h1 class="article-title"><?php echo htmlspecialchars($article['title']); ?></h1>
                <div class="article-meta">
                    Par <?php echo $article['author']; ?> • <?php echo $article['date']; ?> • <?php echo $article['read_time']; ?> de lecture
                </div>
            </div>
            
            <div class="article-image">
                <img src="<?php echo $article['image']; ?>" alt="<?php echo htmlspecialchars($article['title']); ?>">
            </div>
            
            <div class="article-body">
                <?php echo $article['content']; ?>
            </div>
            
            <div class="article-navigation">
                <a href="blog.php" class="nav-btn">← Retour au blog</a>
                <button onclick="shareArticle()" class="nav-btn">Partager</button>
            </div>
        </div>
    </div>

    <script>
        function shareArticle() {
            if (navigator.share) {
                navigator.share({
                    title: '<?php echo addslashes($article['title']); ?>',
                    text: 'Découvrez cet article sur BookSwap',
                    url: window.location.href
                });
            } else {
                alert('Lien copié dans le presse-papier !');
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Article chargé: <?php echo $article['title']; ?>');
        });
    </script>
</body>
</html>