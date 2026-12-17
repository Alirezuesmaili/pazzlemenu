<?php
declare(strict_types=1);
header('Content-Type: text/plain; charset=utf-8');

require __DIR__ . '/db.php';
$pdo = getDB();

echo "=== FINAL RESET PRODUCTION DB ===\n\n";

$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
echo "1. FK checks off\n";

// حذف همه جدول‌ها
$tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
foreach ($tables as $t) {
    $pdo->exec("DROP TABLE IF EXISTS `$t`");
    echo "   DROP `$t`\n";
}

// ساخت جدول‌ها
$schemas = [
"plans" => "CREATE TABLE `plans` (`id` int NOT NULL AUTO_INCREMENT,`code` varchar(20) NOT NULL,`name` varchar(50) NOT NULL,`max_items` int DEFAULT NULL,`max_categories` int DEFAULT NULL,`allow_images` tinyint(1) DEFAULT 0,`allow_admin` tinyint(1) DEFAULT 0,`allow_cashier` tinyint(1) DEFAULT 0,`max_users` int DEFAULT 0,`price_monthly` bigint DEFAULT 0,PRIMARY KEY (`id`),UNIQUE KEY `code` (`code`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"platform_admins" => "CREATE TABLE `platform_admins` (`id` int NOT NULL AUTO_INCREMENT,`username` varchar(50) NOT NULL,`password_hash` varchar(255) NOT NULL,`is_active` tinyint(1) DEFAULT 1,`last_login` timestamp NULL DEFAULT NULL,`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,`recovery_code` varchar(20) DEFAULT NULL,PRIMARY KEY (`id`),UNIQUE KEY `username` (`username`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"themes" => "CREATE TABLE `themes` (`id` int NOT NULL AUTO_INCREMENT,`code` varchar(50) NOT NULL,`name` varchar(100) NOT NULL,`category` varchar(50) NOT NULL,`supports_logo` tinyint(1) DEFAULT 1,`supports_category_images` tinyint(1) DEFAULT 0,`supports_item_images` tinyint(1) DEFAULT 0,`supports_dark_mode` tinyint(1) DEFAULT 0,`colors_json` text DEFAULT NULL,`css_path` varchar(255) DEFAULT NULL,`preview_image` varchar(255) DEFAULT NULL,`is_active` tinyint(1) DEFAULT 1,`sort_order` int DEFAULT 0,`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY (`id`),UNIQUE KEY `code` (`code`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"clients" => "CREATE TABLE `clients` (`id` int NOT NULL AUTO_INCREMENT,`slug` varchar(50) NOT NULL,`name` varchar(100) NOT NULL,`plan_id` int NOT NULL,`domain` varchar(100) DEFAULT NULL,`status` enum('active','suspended') DEFAULT 'active',`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,`theme` varchar(50) DEFAULT 'default',`logo` varchar(255) DEFAULT NULL,`start_date` date DEFAULT NULL,`plan_duration_days` int DEFAULT 30,PRIMARY KEY (`id`),UNIQUE KEY `slug` (`slug`),KEY `plan_id` (`plan_id`),CONSTRAINT `clients_ibfk_1` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"users" => "CREATE TABLE `users` (`id` int NOT NULL AUTO_INCREMENT,`client_id` int NOT NULL,`username` varchar(50) NOT NULL,`password_hash` varchar(255) NOT NULL,`role` enum('admin','cashier') DEFAULT 'admin',`is_active` tinyint(1) DEFAULT 1,`last_login` timestamp NULL DEFAULT NULL,`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,`recovery_code` varchar(20) DEFAULT NULL,PRIMARY KEY (`id`),UNIQUE KEY `unique_user` (`client_id`,`username`),CONSTRAINT `users_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"categories" => "CREATE TABLE `categories` (`id` int NOT NULL AUTO_INCREMENT,`client_id` int NOT NULL,`name` varchar(100) NOT NULL,`icon` varchar(50) DEFAULT NULL,`sort_order` int DEFAULT 0,PRIMARY KEY (`id`),KEY `client_id` (`client_id`),CONSTRAINT `categories_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"items" => "CREATE TABLE `items` (`id` int NOT NULL AUTO_INCREMENT,`category_id` int NOT NULL,`name` varchar(150) NOT NULL,`description` text DEFAULT NULL,`price` bigint DEFAULT 0,`image` varchar(255) DEFAULT NULL,`is_available` tinyint(1) DEFAULT 1,`sort_order` int DEFAULT 0,PRIMARY KEY (`id`),KEY `category_id` (`category_id`),CONSTRAINT `items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"orders" => "CREATE TABLE `orders` (`id` int NOT NULL AUTO_INCREMENT,`client_id` int NOT NULL,`table_number` varchar(20) DEFAULT NULL,`status` enum('pending','preparing','served','paid','cancelled') DEFAULT 'pending',`total` bigint DEFAULT 0,`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY (`id`),KEY `client_id` (`client_id`),CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"order_items" => "CREATE TABLE `order_items` (`id` int NOT NULL AUTO_INCREMENT,`order_id` int NOT NULL,`item_id` int NOT NULL,`quantity` int DEFAULT 1,`price` bigint DEFAULT 0,PRIMARY KEY (`id`),KEY `order_id` (`order_id`),KEY `item_id` (`item_id`),CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `items` (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"tickets" => "CREATE TABLE `tickets` (`id` int NOT NULL AUTO_INCREMENT,`client_id` int NOT NULL,`user_id` int NOT NULL,`subject` varchar(200) NOT NULL,`body` text NOT NULL,`status` enum('open','answered','closed') DEFAULT 'open',`reply` text DEFAULT NULL,`replied_at` timestamp NULL DEFAULT NULL,`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY (`id`),KEY `client_id` (`client_id`),KEY `user_id` (`user_id`),CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE,CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

"activity_logs" => "CREATE TABLE `activity_logs` (`id` int NOT NULL AUTO_INCREMENT,`client_id` int NOT NULL,`user_id` int DEFAULT NULL,`action` varchar(100) NOT NULL,`details` text DEFAULT NULL,`created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY (`id`),KEY `client_id` (`client_id`),CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
];

echo "\n2. CREATE TABLES\n";
foreach ($schemas as $n => $s) {
    $pdo->exec($s);
    echo "   CREATE `$n`\n";
}

$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
echo "\n3. FK checks on\n";

echo "\n4. SEED PLANS\n";
$pdo->exec("INSERT INTO `plans` (`id`,`code`,`name`,`max_items`,`max_categories`,`allow_images`,`allow_admin`,`allow_cashier`,`max_users`,`price_monthly`) VALUES
(1,'economy','ECONOMY',25,4,0,0,0,0,990000),
(2,'standard','STANDARD',60,10,0,1,0,2,1790000),
(3,'pro','PRO',NULL,NULL,1,1,1,3,3790000),
(4,'vip','VIP',NULL,NULL,1,1,1,NULL,8790000)");

echo "5. SEED THEMES\n";
$themes = [
['cafe1','کافه گرم ۱','cafe',1,1,0,0,'themes/cafe1/theme.css',1,1],
['cafe2','کافه گرم ۲','cafe',1,1,0,0,'themes/cafe2/theme.css',1,2],
['cafe3','کافه لوچه','cafe',1,0,0,0,'themes/cafe3/theme.css',1,13],
['fastfood1','فست‌فود ۱','fastfood',1,1,0,0,'themes/fastfood1/theme.css',1,3],
['fastfood2','فست‌فود ۲','fastfood',1,1,0,0,'themes/fastfood2/theme.css',1,4],
['fitnes1','باشگاه ۱','fitnes',1,1,0,0,'themes/fitnes1/theme.css',1,5],
['fitnes2','باشگاه ۲','fitnes',1,1,0,0,'themes/fitnes2/theme.css',1,6],
['ghamadi1','قنادی ۱','ghamadi',1,1,0,0,'themes/ghamadi1/theme.css',1,7],
['ghamadi2','قنادی ۲','ghamadi',1,1,0,0,'themes/ghamadi2/theme.css',1,8],
['hotel1','هتل ۱','hotel',1,1,0,0,'themes/hotel1/theme.css',1,9],
['hotel2','هتل ۲','hotel',1,1,0,0,'themes/hotel2/theme.css',1,10],
['pizza1','پیتزا ۱','pizza',1,1,0,0,'themes/pizza1/theme.css',1,11],
['restoran1','رستوران ۱','restoran',1,1,0,0,'themes/restoran1/theme.css',1,12]
];
$s = $pdo->prepare("INSERT INTO themes (code,name,category,supports_logo,supports_category_images,supports_item_images,supports_dark_mode,css_path,is_active,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?)");
foreach ($themes as $t) $s->execute($t);

echo "6. SEED SUPERADMIN (alireza / 123456)\n";
$pdo->prepare("INSERT INTO platform_admins (username,password_hash,is_active) VALUES (?,?,1)")->execute(['alireza', password_hash('123456', PASSWORD_BCRYPT)]);

echo "7. SEED CLIENT cafe-luce\n";
$pdo->exec("INSERT INTO clients (id,slug,name,plan_id,status,theme,start_date,plan_duration_days) VALUES (1,'cafe-luce','کافه لوچه',2,'active','cafe3',CURDATE(),30)");

echo "8. SEED ADMIN (admin / 123456)\n";
$pdo->prepare("INSERT INTO users (id,client_id,username,password_hash,role,is_active) VALUES (1,1,'admin',?,'admin',1)")->execute([password_hash('123456', PASSWORD_BCRYPT)]);

echo "9. SEED CATEGORIES\n";
$cats = [[1,1,'اسپرسو بار','espresso-bar',0],[2,1,'بار گرم','bar-garm',1],[3,1,'بار سرد','bar-sard',2],[4,1,'صبحانه و میان‌وعده','sobhane-mianvade',3],[5,1,'کیک و کوکی','cake-cookie',4],[6,1,'غذا و سالاد','ghaza-salad',5],[7,1,'لوچه شاپ','luce-shop',6]];
$sc = $pdo->prepare("INSERT INTO categories (id,client_id,name,icon,sort_order) VALUES (?,?,?,?,?)");
foreach ($cats as $c) $sc->execute($c);

echo "10. SEED ITEMS\n";
$items = [
[1,1,'قهوه تک','۵۰/۵۰',200000,1,0],
[2,1,'آمریکانو','اسپرسو با آب گرم',0,1,1],
[3,2,'لاته','اسپرسو، شیر بخارپز، فوم نرم',0,1,0],
[4,2,'کاپوچینو','اسپرسو، شیر بخارپز، فوم',0,1,1],
[5,2,'موکا','اسپرسو، شکلات، شیر',0,1,2],
[6,3,'آیس لاته','اسپرسو دوبل، شیر سرد، یخ',0,1,0],
[7,3,'کولد برو','قهوه دم‌آوری سرد ۱۲ ساعته',0,1,1],
[8,3,'آیس آمریکانو','اسپرسو، آب سرد، یخ',0,1,2],
[9,4,'املت','تخم‌مرغ، گوجه، نان تست',0,1,0],
[10,4,'نان و پنیر و گردو','پنیر، گردو، سبزی خوردن',0,1,1],
[11,4,'سیب‌زمینی سرخ‌شده','با سس مخصوص',0,1,2],
[12,5,'چیزکیک','بیسکویت، پنیر خامه‌ای',0,1,0],
[13,5,'براونی','شکلات تلخ، گردو',0,1,1],
[14,5,'کوکی شکلاتی','تازه پخته‌شده',0,1,2],
[15,6,'پاستا آلفردو','خامه، قارچ، مرغ',0,1,0],
[16,6,'سالاد سزار','کاهو، پارمزان، نان تست',0,1,1],
[17,7,'پک قهوه','دانه یا آسیاب‌شده، ۲۵۰ گرم',0,1,0],
[18,7,'ماگ کافه','ماگ سرامیکی لوگوی کافه',0,1,1]
];
$si = $pdo->prepare("INSERT INTO items (id,category_id,name,description,price,is_available,sort_order) VALUES (?,?,?,?,?,?,?)");
foreach ($items as $it) $si->execute($it);

$pdo->exec("ALTER TABLE plans AUTO_INCREMENT=5");
$pdo->exec("ALTER TABLE themes AUTO_INCREMENT=14");
$pdo->exec("ALTER TABLE clients AUTO_INCREMENT=2");
$pdo->exec("ALTER TABLE users AUTO_INCREMENT=2");
$pdo->exec("ALTER TABLE categories AUTO_INCREMENT=8");
$pdo->exec("ALTER TABLE items AUTO_INCREMENT=19");

echo "\n=== DONE ===\n";
echo "superadmin: alireza / 123456\n";
echo "admin: admin / 123456\n";