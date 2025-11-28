-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Hôte : sql306.infinityfree.com
-- Généré le :  ven. 28 nov. 2025 à 03:52
-- Version du serveur :  11.4.7-MariaDB
-- Version de PHP :  7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données :  `if0_40367952_bookshare`
--

-- --------------------------------------------------------

--
-- Structure de la table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `author` varchar(100) NOT NULL,
  `type` enum('prêt','vente','échange') NOT NULL,
  `condition` enum('neuf','très bon','bon','acceptable') NOT NULL,
  `price` decimal(10,2) DEFAULT 0.00,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT 'default_book.jpg',
  `owner_id` int(11) NOT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `category` enum('literature','science','history','art','children') DEFAULT 'literature',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_owner` (`owner_id`),
  KEY `idx_book_type` (`type`),
  KEY `idx_available` (`is_available`),
  KEY `idx_category` (`category`),
  KEY `idx_title` (`title`(191)),
  CONSTRAINT `books_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `type`, `condition`, `price`, `description`, `image`, `owner_id`, `is_available`, `category`, `created_at`, `updated_at`) VALUES
(21, 'التحوّل', 'Franz Kafka', 'échange', 'très bon', '0.00', 'رواية كلاسيكية عن التحول الغريب لغريغور سامسا', 'assets/uploads/books/book_5_1763071399.jpg', 5, 1, 'literature', '2025-11-13 22:03:19', '2025-11-13 22:03:19'),
(23, 'الليالي البيضاء', 'دوستويفسكي', 'vente', 'très bon', '150.00', 'قصة رومانسية قصيرة عن شاب وحيد في سان بطرسبورغ يقع في حب فتاة تظهر له خلال أربع ليالٍ. الرواية هادئة وجميلة، وتميل إلى الحزن والأحلام الضائعة.', 'assets/uploads/books/book_10_1763243869.jpg', 10, 1, 'literature', '2025-11-15 21:57:49', '2025-11-15 21:57:49'),
(24, 'رسائل من القرآن', 'أدهم الشرقاوي', 'échange', 'bon', '0.00', 'كتاب \"رسائل من القرآن\" هو مجموعة من التأملات الجميلة في آيات مختلفة من القرآن الكريم. المؤلف كياخذ كل آية، وكيشرح الرسالة اللي كتعطيها للإنسان فالحياة اليومية: كيف تصبر؟ كيف تتفاءل؟ كيف تقاوم الحزن؟ كيف تتقرب لله؟\r\n\r\nالكتاب ماشي تفسير ديني تقليدي، بل أسلوبه أدبي، روحاني، سهل، كيعطيك الإحساس وكأن القرآن كيهضر معاك مباشرة.\r\nكل رسالة قصيرة وعميقة، كتخليك ترجع للقرآن بالقلب قبل العقل.', 'assets/uploads/books/book_10_1763244720.jpg', 10, 1, 'literature', '2025-11-15 22:12:00', '2025-11-15 22:12:00'),
(25, 'الجريمة والعقاب', 'دوستويفسكي', 'prêt', 'neuf', '0.00', 'رواية نفسية-فلسفية تتبع شاب فقير في بطرسبورغ يُدعى راسكولنيكوف، يرتكب جريمة قتل معتقدًا أنه \"فوق القانون\"، ثم يعيش صراعًا داخليًا رهيبًا بين الضمير والذنب ومحاولة تبرير فعلته. الرواية تحفر بعمق داخل النفس البشرية.', 'assets/uploads/books/book_10_1763244861.jpg', 10, 1, 'history', '2025-11-15 22:14:21', '2025-11-15 22:14:21'),
(26, 'الطفلة إيمان', 'حزام بن راشد', 'vente', 'très bon', '45.00', 'رواية \"الطفلة إيمان\" تحكي قصة مأساوية لطفلة اسمها إيمان، تعرضت للاختطاف وهي صغيرة. الرواية تتبع رحلة إيمان بين أماكن وظروف صعبة، حيث تعيش تجربة الاستغلال والمعاناة، وفي نفس الوقت تكشف عن قوة الأمل والصبر والقدرة على مواجهة الصعاب.', 'assets/uploads/books/book_10_1763245365.jpeg', 10, 1, 'children', '2025-11-15 22:22:45', '2025-11-16 17:31:19'),
(32, 'عداء الطائرة الورقية', 'خالد الحسيني', 'prêt', 'acceptable', '0.00', 'تحكي الرواية قصة أمير، صبي من طبقة غنية في كابول، وصديقه حسن خادم عائلي ورفيق الطفولة. منذ صغرهم، تجمعهما علاقة صداقة قوية، ولكن الفوارق الاجتماعية تلعب دورها في حياتهما.\r\nأمير يخيّر في موقف صعب عندما يتعرّض حسن للظلم والإيذاء، فيتصرف بجبن ويبقى صامتًا، مما يترك أثرًا نفسيًا عميقًا عليه مدى الحياة.\r\n\r\nبعد سنوات، مع اندلاع الحروب في أفغانستان وهجرته إلى أمريكا، يعود أمير لمواجهة ماضيه، ويبحث عن الاختيار بين الخوف والوفاء، والندم والخلاص. الرواية تركز على موضوعات الصداقة والخيانة والغفران والخلاص الشخصي، وتعرض جانبًا من التاريخ والثقافة الأفغانية', 'assets/uploads/books/book_10_1763467994.jpg', 10, 1, 'history', '2025-11-18 12:13:15', '2025-11-18 12:13:15'),
(34, 'اللص والكلاب', 'نجيب محفوظ', 'vente', 'très bon', '50.00', 'تحكي الرواية قصة صالح عبد السلام، لص خرج من السجن بعد أن أُسِر ظلماً. بعد خروجه، يقرر الانتقام من كل من خانوه أو ظلموه في حياته، بمن فيهم زوجته السابقة وصديقه السابق. يواجه صالح صراعات داخلية ومجتمعية، ويكتشف أن الانتقام لا يجلب له السعادة، بل يزيد من شعوره بالخذلان والضياع', 'assets/uploads/books/book_10_1763468678.jpg', 10, 1, 'literature', '2025-11-18 12:24:38', '2025-11-18 12:24:38');

-- --------------------------------------------------------

--
-- Structure de la table `book_actions`
--

CREATE TABLE `book_actions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `action_type` enum('ajout','modification','suppression') NOT NULL,
  `details` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `book_id` (`book_id`),
  KEY `idx_action_type` (`action_type`),
  KEY `idx_created_at` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `book_actions`
--

INSERT INTO `book_actions` (`id`, `user_id`, `book_id`, `action_type`, `details`, `created_at`) VALUES
(1, 10, 27, 'ajout', 'Nouveau livre \'aya book\' ajouté', '2025-11-16 17:32:52'),
(2, 5, 28, 'ajout', 'Nouveau livre \'khawf\' ajouté', '2025-11-16 17:50:55'),
(3, 5, 28, 'suppression', 'Livre \'khawf\' supprimé', '2025-11-16 17:51:24'),
(4, 5, 29, 'ajout', 'Nouveau livre \'khawf\' ajouté', '2025-11-16 17:52:07'),
(5, 5, 29, 'suppression', 'Livre \'khawf\' supprimé', '2025-11-16 17:58:26'),
(6, 10, 27, 'suppression', 'Livre \'aya book\' supprimé', '2025-11-16 18:07:55'),
(7, 5, 30, 'ajout', 'Nouveau livre \'khawf\' ajouté', '2025-11-16 18:17:21'),
(8, 10, 31, 'ajout', 'Nouveau livre \'aya book\' ajouté', '2025-11-16 19:39:49'),
(9, 10, 32, 'ajout', 'Nouveau livre \'عداء الطائرة الورقية\' ajouté', '2025-11-18 12:13:15'),
(10, 10, 33, 'ajout', 'Nouveau livre \'Notre-Dame de Paris\' ajouté', '2025-11-18 12:20:21'),
(11, 10, 34, 'ajout', 'Nouveau livre \'اللص والكلاب\' ajouté', '2025-11-18 12:24:38'),
(12, 10, 35, 'ajout', 'Nouveau livre \'aya book\' ajouté', '2025-11-19 20:25:50'),
(13, 10, 35, 'suppression', 'Livre \'aya book\' supprimé', '2025-11-19 20:26:27'),
(14, 10, 36, 'ajout', 'Nouveau livre \'qaya\' ajouté', '2025-11-21 11:08:35'),
(15, 10, 36, 'suppression', 'Livre \'qaya\' supprimé', '2025-11-21 11:08:51');

-- --------------------------------------------------------

--
-- Structure de la table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_cart_item` (`user_id`,`book_id`),
  KEY `book_id` (`book_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `exchanges`
--

CREATE TABLE `exchanges` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `book_id` int(11) NOT NULL,
  `borrower_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('en attente','en cours','terminé','annulé') DEFAULT 'en attente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `exchange_type` enum('prêt','échange') NOT NULL DEFAULT 'prêt',
  `proposed_book_id` int(11) DEFAULT NULL COMMENT 'Pour les échanges seulement',
  `message` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `owner_id` (`owner_id`),
  KEY `idx_book` (`book_id`),
  KEY `idx_borrower` (`borrower_id`),
  KEY `idx_status` (`status`),
  KEY `idx_exchange_type` (`exchange_type`),
  KEY `idx_proposed_book` (`proposed_book_id`),
  CONSTRAINT `exchanges_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exchanges_ibfk_2` FOREIGN KEY (`borrower_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exchanges_ibfk_3` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exchanges_ibfk_4` FOREIGN KEY (`proposed_book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `exchanges`
--

INSERT INTO `exchanges` (`id`, `book_id`, `borrower_id`, `owner_id`, `start_date`, `end_date`, `status`, `created_at`, `updated_at`, `exchange_type`, `proposed_book_id`, `message`) VALUES
(1, 21, 10, 5, '2025-11-20', '2025-12-04', 'en cours', '2025-11-20 10:00:00', '2025-11-20 10:00:00', 'prêt', NULL, 'Je souhaite emprunter ce livre pour 2 semaines'),
(2, 24, 5, 10, '2025-11-21', NULL, 'en attente', '2025-11-21 11:00:00', '2025-11-21 11:00:00', 'échange', 21, 'Je propose d\'échanger contre mon livre التحوّل'),
(3, 32, 16, 10, '2025-11-22', '2025-12-06', 'terminé', '2025-11-22 14:30:00', '2025-11-28 14:30:00', 'prêt', NULL, 'Emprunt terminé avec succès');

-- --------------------------------------------------------

--
-- Structure de la table `favorites`
--

CREATE TABLE `favorites` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_favorite` (`user_id`,`book_id`),
  KEY `book_id` (`book_id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `favorites_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `favorites`
--

INSERT INTO `favorites` (`id`, `user_id`, `book_id`, `created_at`) VALUES
(1, 5, 23, '2025-11-20 09:00:00'),
(2, 10, 21, '2025-11-20 10:30:00'),
(3, 16, 32, '2025-11-21 15:20:00'),
(4, 10, 25, '2025-11-22 11:45:00'),
(5, 5, 34, '2025-11-23 16:10:00');

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `book_id` int(11) DEFAULT NULL,
  `content` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `deleted_by_sender` tinyint(4) DEFAULT 0,
  `deleted_by_receiver` tinyint(4) DEFAULT 0,
  `message_type` enum('text','exchange_request','system') DEFAULT 'text',
  PRIMARY KEY (`id`),
  KEY `book_id` (`book_id`),
  KEY `idx_sender` (`sender_id`),
  KEY `idx_receiver` (`receiver_id`),
  KEY `idx_conversation` (`sender_id`,`receiver_id`),
  KEY `idx_message_type` (`message_type`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `receiver_id`, `book_id`, `content`, `is_read`, `created_at`, `deleted_by_sender`, `deleted_by_receiver`, `message_type`) VALUES
(36, 10, 5, NULL, 'Bonjour, je suis intéressé par votre livre التحوّل', 1, '2025-11-21 11:07:28', 0, 0, 'text'),
(37, 5, 10, NULL, 'Bonjour ! Oui, il est disponible pour échange', 1, '2025-11-21 11:07:41', 0, 0, 'text'),
(38, 16, 10, NULL, 'Salut, je voudrais emprunter عداء الطائرة الورقية', 1, '2025-11-21 17:11:08', 0, 0, 'text'),
(39, 10, 16, NULL, 'Avec plaisir ! On peut se voir demain ?', 1, '2025-11-25 11:29:44', 0, 0, 'text'),
(40, 10, 5, 21, 'Demande d\'échange pour le livre التحوّل', 1, '2025-11-20 09:45:00', 0, 0, 'exchange_request'),
(41, 5, 10, 24, 'Je propose رسائل من القرآن en échange', 1, '2025-11-20 10:15:00', 0, 0, 'exchange_request'),
(42, 16, 10, 32, 'Demande de prêt pour عداء الطائرة الورقية', 1, '2025-11-21 14:20:00', 0, 0, 'exchange_request'),
(43, 10, 5, NULL, 'Merci pour l\'échange !', 1, '2025-11-22 16:30:00', 0, 0, 'text'),
(44, 5, 10, NULL, 'De rien, à bientôt !', 1, '2025-11-22 16:35:00', 0, 0, 'text');

-- --------------------------------------------------------

--
-- Structure de la table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `related_id` int(11) DEFAULT NULL,
  `related_type` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_read` (`is_read`),
  KEY `idx_related` (`related_type`,`related_id`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `related_id`, `related_type`, `created_at`) VALUES
(1, 5, 'Nouvelle demande d\'échange', 'aaya souhaite échanger avec votre livre التحوّل', 'info', 1, 1, 'exchange', '2025-11-20 09:45:00'),
(2, 10, 'Demande d\'échange acceptée', 'noura a accepté votre demande d\'échange', 'success', 1, 2, 'exchange', '2025-11-20 10:30:00'),
(3, 16, 'Prêt approuvé', 'Votre demande de prêt pour عداء الطائرة الورقية a été approuvée', 'success', 1, 3, 'exchange', '2025-11-21 14:45:00'),
(4, 10, 'Livre ajouté aux favoris', 'noura a ajouté votre livre الليالي البيضاء à ses favoris', 'info', 1, 23, 'book', '2025-11-20 09:00:00'),
(5, 5, 'Nouveau message', 'Vous avez reçu un nouveau message de aaya', 'info', 1, 36, 'message', '2025-11-21 11:07:28'),
(6, 10, 'Échange terminé', 'L\'échange pour التحوّل a été complété avec succès', 'success', 1, 1, 'exchange', '2025-11-28 10:00:00'),
(7, 16, 'Retour de livre', 'N\'oubliez pas de retourner عداء الطائرة الورقية avant le 2025-12-06', 'warning', 0, 3, 'exchange', '2025-11-25 09:00:00');

-- --------------------------------------------------------

--
-- Structure de la table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','cancelled','refunded') DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `shipping_city` varchar(100) NOT NULL,
  `shipping_postal_code` varchar(20) NOT NULL,
  `shipping_cost` decimal(10,2) DEFAULT 5.00,
  `payment_method` enum('paypal','card') NOT NULL,
  `payment_id` varchar(255) DEFAULT NULL,
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  KEY `idx_status` (`status`),
  KEY `idx_payment_status` (`payment_status`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `orders`
--

INSERT INTO `orders` (`id`, `user_id`, `total_amount`, `status`, `shipping_address`, `shipping_city`, `shipping_postal_code`, `shipping_cost`, `payment_method`, `payment_id`, `payment_status`, `created_at`, `updated_at`) VALUES
(14, 4, '603.00', 'completed', '78 Boulevard Al Massira', 'Rabat', '10000', '5.00', 'paypal', 'PAYID-MOCK123', 'completed', '2025-11-08 13:43:26', '2025-11-08 13:43:26'),
(15, 10, '150.00', 'completed', '45 Rue des Fleurs', 'Casablanca', '20000', '5.00', 'paypal', 'PAYID-MOCK456', 'completed', '2025-11-16 10:30:00', '2025-11-16 10:30:00'),
(16, 5, '50.00', 'pending', '123 Avenue Hassan II', 'Marrakech', '40000', '5.00', 'card', NULL, 'pending', '2025-11-18 15:20:00', '2025-11-18 15:20:00');

-- --------------------------------------------------------

--
-- Structure de la table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `book_id` (`book_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `book_id`, `quantity`, `unit_price`, `total_price`) VALUES
(1, 14, 23, 1, '150.00', '150.00'),
(2, 14, 34, 1, '50.00', '50.00'),
(3, 15, 23, 1, '150.00', '150.00'),
(4, 16, 34, 1, '50.00', '50.00');

-- --------------------------------------------------------

--
-- Structure de la table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `payment_method` enum('paypal','card') NOT NULL,
  `payment_gateway` varchar(50) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `currency` varchar(3) DEFAULT 'MAD',
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `gateway_response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_order` (`order_id`),
  KEY `idx_transaction` (`transaction_id`),
  KEY `idx_status` (`status`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `payment_method`, `payment_gateway`, `transaction_id`, `amount`, `currency`, `status`, `gateway_response`, `created_at`, `updated_at`) VALUES
(1, 14, 'paypal', 'paypal_standard', 'PAYID-MOCK123', '603.00', 'MAD', 'completed', 'Payment completed successfully', '2025-11-08 13:43:26', '2025-11-08 13:43:26'),
(2, 15, 'paypal', 'paypal_standard', 'PAYID-MOCK456', '150.00', 'MAD', 'completed', 'Payment completed successfully', '2025-11-16 10:30:00', '2025-11-16 10:30:00');

-- --------------------------------------------------------

--
-- Structure de la table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reviewer_id` int(11) NOT NULL,
  `reviewed_user_id` int(11) NOT NULL,
  `exchange_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_review` (`reviewer_id`,`exchange_id`),
  KEY `reviewed_user_id` (`reviewed_user_id`),
  KEY `exchange_id` (`exchange_id`),
  KEY `idx_rating` (`rating`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewed_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`exchange_id`) REFERENCES `exchanges` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `reviews`
--

INSERT INTO `reviews` (`id`, `reviewer_id`, `reviewed_user_id`, `exchange_id`, `rating`, `comment`, `created_at`, `updated_at`) VALUES
(1, 10, 5, 1, 5, 'Très bon échange, livre en excellent état !', '2025-11-28 10:05:00', '2025-11-28 10:05:00'),
(2, 5, 10, 1, 4, 'Échange agréable, personne sérieuse', '2025-11-28 10:10:00', '2025-11-28 10:10:00'),
(3, 16, 10, 3, 5, 'Prêt parfait, merci beaucoup !', '2025-11-28 14:35:00', '2025-11-28 14:35:00');

-- --------------------------------------------------------

--
-- Structure de la table `shipping_addresses`
--

CREATE TABLE `shipping_addresses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `country` varchar(50) DEFAULT 'Maroc',
  `phone` varchar(20) DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_user` (`user_id`),
  CONSTRAINT `shipping_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `shipping_addresses`
--

INSERT INTO `shipping_addresses` (`id`, `user_id`, `full_name`, `address`, `city`, `postal_code`, `country`, `phone`, `is_default`, `created_at`) VALUES
(1, 2, 'Karim Alami', '123 Avenue Hassan II', 'Casablanca', '20000', 'Maroc', '+212611111111', 1, '2025-11-08 09:21:30'),
(2, 3, 'Sara Benali', '45 Rue Mohammed V', 'Marrakech', '40000', 'Maroc', '+212622222222', 1, '2025-11-08 09:21:30'),
(3, 4, 'Mehdi Khouyi', '78 Boulevard Al Massira', 'Rabat', '10000', 'Maroc', '+212633333333', 1, '2025-11-08 09:21:30'),
(4, 10, 'aaya', '45 Rue des Fleurs', 'Casablanca', '20000', 'Maroc', '+212600000000', 1, '2025-11-16 10:25:00'),
(5, 5, 'noura', '123 Avenue Hassan II', 'Marrakech', '40000', 'Maroc', '+212623726382', 1, '2025-11-18 15:15:00');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `university` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(50) DEFAULT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT 'default_avatar.jpg',
  `rating` decimal(3,2) DEFAULT 5.00,
  `is_admin` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_blocked` tinyint(4) DEFAULT 0,
  `last_login` timestamp NULL DEFAULT NULL,
  `bio` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_username` (`username`),
  KEY `idx_email` (`email`),
  KEY `idx_rating` (`rating`),
  KEY `idx_last_login` (`last_login`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `university`, `phone`, `address`, `city`, `postal_code`, `profile_picture`, `rating`, `is_admin`, `created_at`, `updated_at`, `is_blocked`, `last_login`, `bio`) VALUES
(1, 'admin', 'admin@bookshare.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrateur BookShare', 'UM6P', '+212500000000', 'Siège BookShare', 'Casablanca', '20000', 'assets/uploads/profiles/admin_avatar.jpg', '5.00', 1, '2025-11-08 09:21:30', '2025-11-28 15:00:00', 0, '2025-11-28 14:55:00', 'Administrateur de la plateforme BookShare'),
(4, 'mehdi_books', 'mehdi@bookshare.ma', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Mehdi Khouyi', 'ENCG Casablanca', '+212633333333', NULL, NULL, NULL, 'default_avatar.jpg', '5.00', 0, '2025-11-08 09:21:30', '2025-11-08 09:21:30', 0, '2025-11-20 09:00:00', NULL),
(5, 'noura', 'noura@gmail.com', '$2y$10$8rL.UNA2xPYTgpWHCZsMx.zVTTzYATUXuLb7bdyWoycwY2ocdVPSi', 'Noura', 'CMC', '+212623726382', '123 Avenue Hassan II', 'Marrakech', '40000', 'assets/uploads/profiles/profile_5_1763315182.png', '4.67', 0, '2025-11-08 22:53:02', '2025-11-28 15:00:00', 0, '2025-11-28 14:50:00', 'Passionnée de littérature classique'),
(10, 'ayaty', 'aaya123@gmail.com', '$2y$10$IoTO7GsBnW4gm0tx/RGDTuMYpdq3bGcbEigkF7NiqcNmEJmgQq4ES', 'Aaya', 'CMC', '+212600000000', '45 Rue des Fleurs', 'Casablanca', '20000', 'assets/uploads/profiles/profile_10_1763723291.jpg', '4.50', 0, '2025-11-13 22:15:54', '2025-11-28 15:00:00', 0, '2025-11-28 14:48:00', 'Amateur de romans et d\'échanges culturels'),
(16, 'Sopi', 'shop.wadan@gmail.com', '$2y$10$hnETtNAliDgJ6eoQ8CCgl.CuPAkKjxhdaG93bbmLzWpjb6.97DyaK', 'SopiR', 'Université Hassan II', '+212634452462', NULL, 'Casablanca', NULL, 'default_avatar.jpg', '5.00', 0, '2025-11-21 17:09:31', '2025-11-28 15:00:00', 0, '2025-11-28 14:45:00', 'Nouveau sur BookShare');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `book_actions`
--
ALTER TABLE `book_actions`
  ADD CONSTRAINT `book_actions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `book_actions_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_3` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Index pour la table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Index pour la table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Index pour la table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`reviewer_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`reviewed_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`exchange_id`) REFERENCES `exchanges` (`id`) ON DELETE CASCADE;

--
-- Index pour la table `shipping_addresses`
--
ALTER TABLE `shipping_addresses`
  ADD CONSTRAINT `shipping_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;