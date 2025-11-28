<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/controllers/AuthController.php';

// Démarrer la session AVANT toute chose
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $db = getDBConnection();
    $auth = new AuthController($db);
} catch (Exception $e) {
    die("Erreur d'initialisation: " . $e->getMessage());
}

$error = '';
$success = '';

// Déconnexion
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $auth->logout();
    header("Location: login.php");
    exit();
}

// Redirection si déjà connecté
if ($auth->isLoggedIn()) {
    header("Location: index.php");
    exit();
}

// Login avec debug détaillé
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($email) && !empty($password)) {
        // DEBUG: Vérifier manuellement l'utilisateur
        try {
            $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user) {
                error_log("DEBUG: Utilisateur trouvé - ID: " . $user['id'] . ", Email: " . $user['email']);
                error_log("DEBUG: Mot de passe hash: " . $user['password']);
                error_log("DEBUG: Vérification password: " . (password_verify($password, $user['password']) ? 'SUCCÈS' : 'ÉCHEC'));
                
                // Vérifier manuellement le mot de passe
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['full_name'] = $user['full_name'];
                    $_SESSION['is_admin'] = (bool)($user['is_admin'] ?? false);
                    
                    error_log("DEBUG: Session créée - User ID: " . $_SESSION['user_id']);
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Mot de passe incorrect";
                }
            } else {
                $error = "Aucun compte trouvé avec cet email";
            }
        } catch (Exception $e) {
            error_log("DEBUG: Erreur SQL: " . $e->getMessage());
            $error = "Erreur technique. Veuillez réessayer.";
        }
    } else {
        $error = "Veuillez remplir tous les champs";
    }
}

// Register
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $user_data = [
        'username' => $_POST['username'] ?? '',
        'email' => $_POST['email'] ?? '',
        'password' => $_POST['password'] ?? '',
        'full_name' => $_POST['full_name'] ?? '',
        'university' => $_POST['university'] ?? '',
        'phone' => $_POST['phone'] ?? ''
    ];

    if (strlen($user_data['password']) < 6) {
        $error = "Le mot de passe doit contenir au moins 6 caractères";
    } else {
        $result = $auth->register($user_data);

        if ($result === true) {
            $success = "Inscription réussie ! Vous pouvez vous connecter";
            $_POST = [];
        } else {
            $error = $result;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Connexion - BookSwap</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    :root {
        --primary-color: #0f75bc;
        --secondary-color: #f7941d;
        --accent-color: #153a90;
        --light-color: #f8f9fa;
        --dark-color: #2c3e50;
        --text-color: #333;
        --white: #ffffff;
        --shadow: 0 10px 30px rgba(0,0,0,0.1);
        --transition: all 0.4s cubic-bezier(0.25, 0.46, 0.45, 0.94);
    }

    body {
        font-family: 'Georgia', 'Times New Roman', serif;
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
        position: relative;
        overflow-x: hidden;
    }

    /* Animation de livres flottants - SIMPLIFIÉE */
    .floating-books {
        position: absolute;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 0;
    }

    .book {
        position: absolute;
        font-size: 2rem;
        color: var(--primary-color);
        opacity: 0.1;
        animation: float 8s ease-in-out infinite;
    }

    .book:nth-child(1) { top: 10%; left: 5%; animation-delay: 0s; }
    .book:nth-child(2) { top: 20%; right: 10%; animation-delay: 2s; color: var(--secondary-color); }
    .book:nth-child(3) { bottom: 30%; left: 15%; animation-delay: 4s; }
    .book:nth-child(4) { bottom: 20%; right: 20%; animation-delay: 6s; color: var(--secondary-color); }

    @keyframes float {
        0%, 100% { transform: translateY(0px) rotate(0deg); }
        50% { transform: translateY(-15px) rotate(3deg); }
    }

    .auth-container {
        display: flex;
        max-width: 1300px;
        width: 100%;
        background: var(--white);
        border-radius: 25px;
        box-shadow: var(--shadow);
        overflow: hidden;
        min-height: 750px;
        position: relative;
        z-index: 1;
        border: 1px solid rgba(255,255,255,0.2);
    }

    .auth-left {
        flex: 1;
        background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
        color: var(--white);
        padding: 60px 50px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        position: relative;
        overflow: hidden;
    }

    .auth-right {
        flex: 1;
        padding: 60px 50px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        background: var(--white);
        position: relative;
    }

    .auth-logo {
        text-align: center;
        margin-bottom: 50px;
        position: relative;
        z-index: 2;
    }

    .auth-logo h1 {
        font-size: 3.5rem;
        margin-bottom: 15px;
        font-weight: 700;
        color: var(--white);
    }

    .auth-logo p {
        opacity: 0.9;
        font-size: 1.3rem;
        font-style: italic;
    }

    .auth-features {
        list-style: none;
        margin-top: 40px;
        position: relative;
        z-index: 2;
    }

    .auth-features li {
        display: flex;
        align-items: center;
        margin-bottom: 25px;
        font-size: 1.2rem;
        padding: 20px;
        background: rgba(255,255,255,0.1);
        border-radius: 15px;
        border: 1px solid rgba(255,255,255,0.2);
        transition: var(--transition);
    }

    .auth-features li:hover {
        transform: translateX(10px);
        background: rgba(255,255,255,0.15);
    }

    .auth-features i {
        margin-right: 20px;
        font-size: 2rem;
        color: var(--secondary-color);
        background: var(--white);
        padding: 15px;
        border-radius: 50%;
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: var(--transition);
    }

    .auth-features li:hover i {
        transform: scale(1.1);
        color: var(--primary-color);
    }

    .auth-tabs {
        display: flex;
        margin-bottom: 40px;
        background: var(--light-color);
        border-radius: 20px;
        padding: 8px;
        position: relative;
    }

    .auth-tab {
        flex: 1;
        padding: 20px;
        cursor: pointer;
        font-weight: 600;
        color: var(--dark-color);
        transition: var(--transition);
        text-align: center;
        font-size: 1.1rem;
        border: none;
        background: none;
        outline: none;
        border-radius: 15px;
        position: relative;
        z-index: 1;
    }

    .auth-tab.active {
        color: var(--white);
        background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
        box-shadow: 0 4px 15px rgba(15, 117, 188, 0.3);
    }

    .auth-tab:not(.active):hover {
        color: var(--primary-color);
        background: rgba(15, 117, 188, 0.1);
    }

    .auth-form {
        display: none;
        animation: fadeIn 0.5s ease-out;
    }

    .auth-form.active {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .form-group {
        margin-bottom: 30px;
        position: relative;
    }

    .form-group label {
        display: block;
        margin-bottom: 12px;
        font-weight: 600;
        color: var(--dark-color);
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .form-control {
        width: 100%;
        padding: 20px;
        border: 2px solid #e0e0e0;
        border-radius: 15px;
        font-size: 1.1rem;
        transition: var(--transition);
        background: var(--light-color);
        font-family: inherit;
    }

    .form-control:focus {
        border-color: var(--primary-color);
        outline: none;
        box-shadow: 0 0 0 3px rgba(15, 117, 188, 0.1);
        background: var(--white);
    }

    .input-icon {
        position: absolute;
        right: 20px;
        top: 55px;
        color: #999;
        transition: var(--transition);
        font-size: 1.2rem;
    }

    .form-control:focus + .input-icon {
        color: var(--primary-color);
    }

    .btn {
        width: 100%;
        padding: 20px;
        border: none;
        border-radius: 15px;
        font-size: 1.2rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        margin-top: 10px;
        font-family: inherit;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary-color), var(--accent-color));
        color: var(--white);
        box-shadow: 0 6px 20px rgba(15, 117, 188, 0.3);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(15, 117, 188, 0.4);
    }

    /* ALERTES SANS ANIMATION DE TREMBLEMENT */
    .alert {
        padding: 20px 25px;
        border-radius: 15px;
        margin-bottom: 25px;
        font-weight: 500;
        font-size: 1.1rem;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideDown 0.3s ease-out;
        border: 2px solid transparent;
    }

    @keyframes slideDown {
        from { 
            opacity: 0;
            transform: translateY(-10px);
        }
        to { 
            opacity: 1;
            transform: translateY(0);
        }
    }

    .alert-error {
        background: #f8d7da;
        color: #721c24;
        border-color: #f5c6cb;
    }

    .alert-success {
        background: #d4edda;
        color: #155724;
        border-color: #c3e6cb;
    }

    .password-requirements {
        font-size: 0.9rem;
        color: #666;
        margin-top: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
        font-style: italic;
    }

    .back-link {
        text-align: center;
        margin-top: 25px;
    }

    .back-link a {
        color: var(--primary-color);
        text-decoration: none;
        font-weight: 600;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 20px;
        border-radius: 10px;
        background: var(--light-color);
    }

    .back-link a:hover {
        background: var(--primary-color);
        color: var(--white);
    }

    /* SUPPRIMER LES ANIMATIONS COMPLEXES */
    
    /* RESPONSIVE DESIGN */
    @media (max-width: 968px) {
        .auth-container {
            flex-direction: column;
            max-width: 600px;
            min-height: auto;
        }
        
        .auth-left, .auth-right {
            padding: 40px 30px;
        }
        
        .auth-logo h1 {
            font-size: 3rem;
        }
        
        .floating-books {
            display: none;
        }
    }

    @media (max-width: 640px) {
        body {
            padding: 15px;
        }
        
        .auth-left, .auth-right {
            padding: 30px 25px;
        }
        
        .auth-logo h1 {
            font-size: 2.5rem;
        }
        
        .auth-features li {
            font-size: 1rem;
            padding: 15px;
        }
        
        .auth-features i {
            font-size: 1.6rem;
            width: 50px;
            height: 50px;
            padding: 12px;
        }
    }
</style>
</head>
<body>
    <!-- Animation de livres flottants -->
    <div class="floating-books">
        <div class="book">📚</div>
        <div class="book">📖</div>
        <div class="book">📕</div>
        <div class="book">📗</div>
        <div class="book">📘</div>
    </div>

    <!-- Animation de particules -->
    <div class="particles" id="particles"></div>

    <div class="auth-container">
        <div class="auth-left">
            <div class="auth-logo">
                <h1><i class="fas fa-book-open"></i> BookSwap</h1>
                <p>Ouvrez un nouveau chapitre de partage</p>
            </div>
            <ul class="auth-features">
                <li>
                    <i class="fas fa-exchange-alt"></i>
                    <span>Échangez vos livres avec une communauté passionnée</span>
                </li>
                <li>
                    <i class="fas fa-handshake"></i>
                    <span>Rencontrez d'autres amateurs de lecture</span>
                </li>
                <li>
                    <i class="fas fa-graduation-cap"></i>
                    <span>Plateforme dédiée aux étudiants</span>
                </li>
                <li>
                    <i class="fas fa-heart"></i>
                    <span>Partagez votre passion pour la lecture</span>
                </li>
            </ul>
        </div>
        
        <div class="auth-right">
            <div class="auth-tabs">
                <button type="button" class="auth-tab active" onclick="showTab('login')">
                    <i class="fas fa-sign-in-alt"></i> Connexion
                </button>
                <button type="button" class="auth-tab" onclick="showTab('register')">
                    <i class="fas fa-user-plus"></i> Inscription
                </button>
            </div>

            <?php if($error): ?>
                <div class="alert alert-error" id="errorAlert">
                    <i class="fas fa-exclamation-triangle"></i> 
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if($success): ?>
                <div class="alert alert-success" id="successAlert">
                    <i class="fas fa-check-circle"></i> 
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <!-- Formulaire de connexion -->
            <form method="POST" class="auth-form active" id="loginForm">
                <input type="hidden" name="login" value="1">
                <div class="form-group">
                    <label for="loginEmail">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input type="email" id="loginEmail" name="email" class="form-control" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" 
                           placeholder="votre@email.com">
                    <i class="fas fa-envelope input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="loginPassword">
                        <i class="fas fa-lock"></i> Mot de passe
                    </label>
                    <input type="password" id="loginPassword" name="password" class="form-control" required
                           placeholder="Votre mot de passe">
                    <i class="fas fa-key input-icon"></i>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Se connecter
                </button>
                <div class="back-link">
                    <a href="index.php">
                        <i class="fas fa-arrow-left"></i> Retour à l'accueil
                    </a>
                </div>
            </form>

            <!-- Formulaire d'inscription -->
            <form method="POST" class="auth-form" id="registerForm">
                <input type="hidden" name="register" value="1">
                <div class="form-group">
                    <label for="regUsername">
                        <i class="fas fa-user"></i> Nom d'utilisateur
                    </label>
                    <input type="text" id="regUsername" name="username" class="form-control" required 
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           placeholder="Votre nom d'utilisateur">
                    <i class="fas fa-user input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="regEmail">
                        <i class="fas fa-envelope"></i> Email
                    </label>
                    <input type="email" id="regEmail" name="email" class="form-control" required 
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           placeholder="votre@email.com">
                    <i class="fas fa-envelope input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="regFullName">
                        <i class="fas fa-id-card"></i> Nom complet
                    </label>
                    <input type="text" id="regFullName" name="full_name" class="form-control" required 
                           value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                           placeholder="Votre nom complet">
                    <i class="fas fa-user-tie input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="regUniversity">
                        <i class="fas fa-graduation-cap"></i> Université
                    </label>
                    <input type="text" id="regUniversity" name="university" class="form-control" required 
                           value="<?php echo htmlspecialchars($_POST['university'] ?? ''); ?>"
                           placeholder="Votre université">
                    <i class="fas fa-university input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="regPhone">
                        <i class="fas fa-phone"></i> Téléphone
                    </label>
                    <input type="tel" id="regPhone" name="phone" class="form-control" 
                           value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                           placeholder="Votre numéro de téléphone">
                    <i class="fas fa-phone-alt input-icon"></i>
                </div>
                <div class="form-group">
                    <label for="regPassword">
                        <i class="fas fa-lock"></i> Mot de passe
                    </label>
                    <input type="password" id="regPassword" name="password" class="form-control" required 
                           minlength="6" placeholder="Au moins 6 caractères">
                    <i class="fas fa-shield-alt input-icon"></i>
                    <div class="password-requirements">
                        <i class="fas fa-info-circle"></i> Le mot de passe doit contenir au moins 6 caractères
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-user-plus"></i> Commencer l'aventure
                </button>
                <div class="back-link">
                    <a href="index.php">
                        <i class="fas fa-arrow-left"></i> Retour à l'accueil
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Génération de particules
        function createParticles() {
            const particlesContainer = document.getElementById('particles');
            const particleCount = 30;
            
            for (let i = 0; i < particleCount; i++) {
                const particle = document.createElement('div');
                particle.className = 'particle';
                
                // Position aléatoire
                particle.style.left = Math.random() * 100 + 'vw';
                particle.style.animationDelay = Math.random() * 8 + 's';
                particle.style.animationDuration = (Math.random() * 4 + 6) + 's';
                
                // Taille aléatoire
                const size = Math.random() * 3 + 2;
                particle.style.width = size + 'px';
                particle.style.height = size + 'px';
                
                // Couleur aléatoire
                const colors = ['#0f75bc', '#f7941d', '#153a90', '#2c3e50'];
                particle.style.background = colors[Math.floor(Math.random() * colors.length)];
                
                particlesContainer.appendChild(particle);
            }
        }

        function showTab(tabName) {
            // Masquer tous les formulaires
            document.querySelectorAll('.auth-form').forEach(form => {
                form.classList.remove('active');
            });
            
            // Désactiver tous les onglets
            document.querySelectorAll('.auth-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Afficher le formulaire sélectionné
            document.getElementById(tabName + 'Form').classList.add('active');
            
            // Activer l'onglet sélectionné
            event.currentTarget.classList.add('active');
            
            // Réinitialiser les messages d'erreur/succès
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.display = 'none';
            });
        }

        // Validation des formulaires
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const email = document.getElementById('loginEmail').value;
            const password = document.getElementById('loginPassword').value;
            
            if (!email || !password) {
                e.preventDefault();
                showMessage('Veuillez remplir tous les champs', 'error');
                return false;
            }
            return true;
        });

        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('regPassword').value;
            const email = document.getElementById('regEmail').value;
            const username = document.getElementById('regUsername').value;
            const fullName = document.getElementById('regFullName').value;
            const university = document.getElementById('regUniversity').value;
            
            if (password.length < 6) {
                e.preventDefault();
                showMessage('Le mot de passe doit contenir au moins 6 caractères', 'error');
                return false;
            }
            
            if (!email || !username || !fullName || !university) {
                e.preventDefault();
                showMessage('Veuillez remplir tous les champs obligatoires', 'error');
                return false;
            }
            
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showMessage('Veuillez entrer une adresse email valide', 'error');
                return false;
            }
            
            return true;
        });

        function showMessage(message, type) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type}`;
            alert.innerHTML = `
                <i class="fas fa-${type === 'error' ? 'exclamation-triangle' : 'check-circle'}"></i>
                <span>${message}</span>
            `;
            
            document.querySelector('.auth-right').insertBefore(alert, document.querySelector('.auth-tabs').nextSibling);
            
            setTimeout(() => {
                alert.remove();
            }, 5000);
        }

        // Animation au chargement
        document.addEventListener('DOMContentLoaded', function() {
            createParticles();
            
            document.querySelector('.auth-container').style.opacity = '0';
            document.querySelector('.auth-container').style.transform = 'scale(0.8) rotate(-5deg)';
            
            setTimeout(() => {
                document.querySelector('.auth-container').style.transition = 'all 0.8s cubic-bezier(0.34, 1.56, 0.64, 1)';
                document.querySelector('.auth-container').style.opacity = '1';
                document.querySelector('.auth-container').style.transform = 'scale(1) rotate(0deg)';
            }, 200);

            // Afficher le bon formulaire selon l'URL ou les erreurs
            <?php if(isset($_POST['register']) || $error && isset($_POST['register'])): ?>
                showTab('register');
            <?php endif; ?>
        });

        // Effets d'interaction sur les inputs
        document.querySelectorAll('.form-control').forEach(input => {
            input.addEventListener('focus', function() {
                this.parentElement.classList.add('focused');
            });
            
            input.addEventListener('blur', function() {
                if (!this.value) {
                    this.parentElement.classList.remove('focused');
                }
            });
        });

        // Masquer les alertes après 5 secondes
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                alert.style.transition = 'opacity 0.5s ease';
                setTimeout(() => alert.remove(), 500);
            });
        }, 5000);
    </script>
</body>
</html>