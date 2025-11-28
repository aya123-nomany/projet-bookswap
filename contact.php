<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - BookSwap</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Arial', sans-serif;
        }

        body {
            background-color: #f5f5f5;
            padding: 20px;
        }

        .contact-container {
            display: flex;
            max-width: 1200px;
            margin: 0 auto;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .contact-form {
            flex: 1;
            padding: 40px;
            background: #f8f9fa;
        }

        .contact-info {
            flex: 1;
            padding: 40px;
            background: #2c3e50;
            color: white;
        }

        h2 {
            color: #2c3e50;
            margin-bottom: 20px;
            font-size: 28px;
        }

        .contact-info h2 {
            color: white;
            margin-top: 30px;
        }

        .contact-info h2:first-child {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        input:focus, textarea:focus {
            outline: none;
            border-color: #3498db;
        }

        textarea {
            height: 120px;
            resize: vertical;
        }

        .btn-send {
            background: #3498db;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.3s;
        }

        .btn-send:hover {
            background: #2980b9;
        }

        .contact-info p {
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .business-hours {
            margin-bottom: 30px;
        }

        .error {
            color: #e74c3c;
            background: #fadbd8;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #e74c3c;
        }

        .success {
            color: #27ae60;
            background: #d5f4e6;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
        }

        .social-icons {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-icon {
            width: 40px;
            height: 40px;
            background: #34495e;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            text-decoration: none;
            transition: background 0.3s;
        }

        .social-icon:hover {
            background: #3498db;
        }

        @media (max-width: 768px) {
            .contact-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php
    // Traitement du formulaire
    $errors = [];
    $success = "";
    
    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        // Récupération des données
        $name = htmlspecialchars(trim($_POST['name'] ?? ''));
        $email = htmlspecialchars(trim($_POST['email'] ?? ''));
        $subject = htmlspecialchars(trim($_POST['subject'] ?? ''));
        $message = htmlspecialchars(trim($_POST['message'] ?? ''));
        
        // Validation
        if (empty($name)) {
            $errors[] = "Le nom est obligatoire";
        }
        
        if (empty($email)) {
            $errors[] = "L'email est obligatoire";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "L'email n'est pas valide";
        }
        
        if (empty($subject)) {
            $errors[] = "Le sujet est obligatoire";
        }
        
        if (empty($message)) {
            $errors[] = "Le message est obligatoire";
        }
        
        // Si pas d'erreurs, simuler l'envoi
        if (empty($errors)) {
            // Ici tu peux ajouter la fonction mail() pour envoyer réellement
            /*
            $to = "info@bookswap.com";
            $headers = "From: $email\r\n";
            $headers .= "Reply-To: $email\r\n";
            $headers .= "Content-Type: text/plain; charset=utf-8\r\n";
            
            $email_body = "Nom: $name\n";
            $email_body .= "Email: $email\n";
            $email_body .= "Sujet: $subject\n\n";
            $email_body .= "Message:\n$message\n";
            
            if (mail($to, $subject, $email_body, $headers)) {
                $success = "Votre message a été envoyé avec succès!";
            } else {
                $errors[] = "Erreur lors de l'envoi du message";
            }
            */
            
            // Pour l'exemple, on simule juste le succès
            $success = "Votre message a été envoyé avec succès! Nous vous répondrons dans les plus brefs délais.";
            
            // Réinitialiser les champs après envoi réussi
            $name = $email = $subject = $message = '';
        }
    }
    ?>

    <div class="contact-container">
        <div class="contact-form">
            <h2>Contact Us</h2>
            <p>Have questions about BookSwap? We're here to help. Reach out to our team and we'll get back to you as soon as possible.</p>
            
            <?php if (!empty($errors)): ?>
                <div class="error">
                    <?php foreach ($errors as $error): ?>
                        <p><?php echo $error; ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="success">
                    <p><?php echo $success; ?></p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <input type="text" name="name" placeholder="Your Name" value="<?php echo isset($name) ? $name : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <input type="email" name="email" placeholder="Email Address" value="<?php echo isset($email) ? $email : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <input type="text" name="subject" placeholder="Subject" value="<?php echo isset($subject) ? $subject : ''; ?>" required>
                </div>
                
                <div class="form-group">
                    <textarea name="message" placeholder="Tell us more about your inquiry..." required><?php echo isset($message) ? $message : ''; ?></textarea>
                </div>
                
                <button type="submit" class="btn-send">Send Message</button>
            </form>
        </div>
        
        <div class="contact-info">
            <h2>Our Location</h2>
            <p>123 Book Street, Reading<br>CA 94000, United States</p>
            
            <h2>Phone Number</h2>
            <p>+1 (555) 123-4567</p>
            
            <h2>Email Address</h2>
            <p>info@bookswap.com</p>
            
            <h2>Business Hours</h2>
            <div class="business-hours">
                <p>Monday - Friday: 9:00 AM - 6:00 PM</p>
                <p>Saturday: 10:00 AM - 4:00 PM</p>
                <p>Sunday: Closed</p>
            </div>
            
            <h2>Follow Us</h2>
            <div class="social-icons">
                <a href="#" class="social-icon">FB</a>
                <a href="#" class="social-icon">TW</a>
                <a href="#" class="social-icon">IG</a>
                <a href="#" class="social-icon">IN</a>
            </div>
        </div>
    </div>

    <script>
        // Script JavaScript pour améliorer l'expérience utilisateur
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            const inputs = form.querySelectorAll('input, textarea');
            
            // Effacer les messages après 5 secondes
            setTimeout(function() {
                const messages = document.querySelectorAll('.error, .success');
                messages.forEach(function(msg) {
                    msg.style.opacity = '0';
                    msg.style.transition = 'opacity 0.5s';
                    setTimeout(function() {
                        msg.remove();
                    }, 500);
                });
            }, 5000);
            
            // Animation sur le focus
            inputs.forEach(function(input) {
                input.addEventListener('focus', function() {
                    this.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.style.transform = 'scale(1)';
                });
            });
        });
    </script>
</body>
</html>