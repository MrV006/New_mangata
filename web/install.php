<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');

$db = getDbConnection();
if (!$db) {
    echo json_encode([
        "status" => "error",
        "message" => "Database connection failed. Please check host, credentials, or if the database exists."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$queries = [];

// 1. Users Table
$queries[] = "CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `email` VARCHAR(191) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `vip_expires` DATETIME DEFAULT NULL,
    `balance` DECIMAL(10, 2) DEFAULT 0.00,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 2. Manhwa Table
$queries[] = "CREATE TABLE IF NOT EXISTS `manhwa` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `author` VARCHAR(255) DEFAULT 'مترجمین مانگاتا',
    `genre` VARCHAR(100) DEFAULT 'اکشن',
    `status_text` VARCHAR(50) DEFAULT 'در حال انتشار',
    `cover_url` TEXT NOT NULL,
    `summary` TEXT DEFAULT NULL,
    `is_featured` TINYINT DEFAULT 0,
    `views` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 3. Chapters Table
$queries[] = "CREATE TABLE IF NOT EXISTS `chapters` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `manhwa_id` INT NOT NULL,
    `chapter_number` FLOAT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `is_vip` TINYINT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`manhwa_id`) REFERENCES `manhwa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 4. Chapter Pages Table
$queries[] = "CREATE TABLE IF NOT EXISTS `chapter_pages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `chapter_id` INT NOT NULL,
    `page_url` TEXT NOT NULL,
    `order_num` INT NOT NULL,
    FOREIGN KEY (`chapter_id`) REFERENCES `chapters`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 5. Reading Progress Sync Table
$queries[] = "CREATE TABLE IF NOT EXISTS `reading_progress` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `manhwa_id` INT NOT NULL,
    `chapter_id` INT NOT NULL,
    `page_num` INT DEFAULT 1,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `user_manhwa` (`user_id`, `manhwa_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`manhwa_id`) REFERENCES `manhwa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 6. Tickets Table
$queries[] = "CREATE TABLE IF NOT EXISTS `tickets` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `subject` VARCHAR(255) NOT NULL,
    `status` VARCHAR(50) DEFAULT 'در حال بررسی',
    `ticket_code` VARCHAR(50) NOT NULL UNIQUE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 7. Ticket Messages Table
$queries[] = "CREATE TABLE IF NOT EXISTS `ticket_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `ticket_id` INT NOT NULL,
    `sender_role` VARCHAR(50) NOT NULL, -- 'user' or 'support'
    `message` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`ticket_id`) REFERENCES `tickets`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 8. System Config Table (Forced Update & Globals)
$queries[] = "CREATE TABLE IF NOT EXISTS `system_config` (
    `config_key` VARCHAR(191) PRIMARY KEY,
    `config_value` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 9. Comments Table
$queries[] = "CREATE TABLE IF NOT EXISTS `comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `manhwa_id` INT NOT NULL,
    `comment_text` TEXT NOT NULL,
    `rating` INT DEFAULT 5,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`manhwa_id`) REFERENCES `manhwa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

// 10. Favorites Table
$queries[] = "CREATE TABLE IF NOT EXISTS `favorite_manhwas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `manhwa_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `user_fav` (`user_id`, `manhwa_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`manhwa_id`) REFERENCES `manhwa`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";


$results = [];
foreach ($queries as $q) {
    if ($db->query($q) === TRUE) {
        $results[] = "Success";
    } else {
        $results[] = "Error: " . $db->error;
    }
}

// Check and seed default configurations
$db->query("INSERT IGNORE INTO `system_config` (`config_key`, `config_value`) VALUES 
('forced_update_active', '0'),
('forced_update_version', '1.1'),
('forced_update_message', 'جهت ادامه و مطالعه، به نسخه جدید ۱.۱ بروز کنید!'),
('forced_update_url', 'https://mr-v.ir/mangata-latest.apk');");

// Clear existing tables and insert authentic elements if table is empty
$countCheckJson = $db->query("SELECT COUNT(*) FROM `manhwa` LIMIT 1");
$count = $countCheckJson ? $countCheckJson->fetch_row()[0] : 0;

if ($count == 0) {
    // Seed Authentic Manhwa Data
    $db->query("INSERT INTO `manhwa` (`id`, `title`, `author`, `genre`, `status_text`, `cover_url`, `summary`, `is_featured`, `views`) VALUES
    (1, 'ظهور یک اسطوره', 'روبرت کرکمن', 'اکشن / نبردی', 'در حال انتشار', 'https://lh3.googleusercontent.com/aida-public/AB6AXuCUaSHOKtSOJHvYne5VEzeNIU2ctLfTyIOfwUDR0eW-uF2q9FJTNl2oKhtC1jbU79Jp-OSrKv6SYbF3jNV-xXRUxM2JuQ3Czfaidao7q0jsGeZg3G-FjdM7b2FGzC0lOy6q0gzF4MQfJ2NNe9iqTb1IbNQKdHEri-SVNHB_fV46fNInkhw8Vkm32Cv3W34Ujqe_vH7SdfPYI2DmF654XxKBa5ySkkFgKmIbBnK2_kr7-n0NLzMwc1WgYubU7MNUTRsjBCuCWrl0EeX_','در دنیایی که هیولاها از دروازه‌های تاریک هجوم می‌آورند، ضعیف‌ترین شکارچی جهان باید برای بقا بجنگد. اما سیستم مخفی بیداری او را انتخاب کرده است تا به اوجی بی‌نظیر دست یابد.', 1, 1540),
    (2, 'مبارز ابدی', 'کیم وو', 'فانتزی و تخیلی', 'در حال انتشار', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDZ3lkr24VjSRZhXnC3S0X0TYS9E138P_RTg-gIQ4v64s102eSvU4qL5tFJXNRANtrFRkq7emF7VSvMwQOTaqzEE0g3krZG1l_bUXdi2yQi77yqRja1su4zp2Tf2usDJk3NJ6DtqCmaEX-MWuv-pEy6ma4sEJSMDXS2UMBoVShlMqSBW0SvQ6JDo37qqKwc3INb8nh8bwpThPMBBPVSR8YnZgLNHiXo7tOCgMGSQ_NbrEcDdA6zJhsmRrPmvfh9_hb2P92q7soCHuUr', 'مبارزی باستانی بعد از هزاران سال خواب بیدار شده و متوجه دگرگونی زمین شده است. او حال با تبرزین پولادین خود دوباره مسیر عدالت را در میان جنگ‌های قبیله‌ای طی می‌کند.', 0, 890),
    (3, 'شاهزاده خانم در مدرسه', 'مینگ لی', 'درام / عاشقانه', 'در حال انتشار', 'https://lh3.googleusercontent.com/aida-public/AB6AXuDc99z5bzmsrYrYlcUPOjTjEsHTHBKoH-wQhYLDNWYq8zbROCgcBPqDAP4-OEtNWghx2XRa0SYBuDKlw1_poYjjTEoasXFNaJRFn7ecSc_BCJyp1eNZIDp02ctvyWaq1uopvYrqogZXQKJsP_IQn9auUlwRzZGlPzbxFGmtPIu6z5xpcEwHwG-o1qbc3sscg275cExNHrFG5zIea7mW7bGplqCHEEDBx5kStR1NNXVTIxz-baOjntAa9EsyqrtuutnGzvGhsnmJNXdl', 'داستانی جذاب از دختری اشراف‌زاده که هویت سلطنتی خود را مخفی نگه داشته تا بتواند مانند یک انسان عادی در مدرسه‌ای نوین درس بخواند، اما ورود به شورای دانش‌آموزی همه‌چیز را پیچیده می‌کند.', 0, 1120);");

    // Seed Chapters
    $db->query("INSERT INTO `chapters` (`id`, `manhwa_id`, `chapter_number`, `title`, `is_vip`) VALUES
    (1, 1, 1.0, 'بیداری روح باستانی', 0),
    (2, 1, 2.0, 'دریچه اول سیاهکوه', 0),
    (3, 1, 3.0, 'برخورد تبر و تیغه (اشتراکی)', 1),
    (4, 2, 1.0, 'بازگشت پس از هزاره غیبت', 0),
    (5, 3, 1.0, 'اولین روز کلاس اشرافی', 0);");

    // Seed Chapter Pages
    $db->query("INSERT INTO `chapter_pages` (`chapter_id`, `page_url`, `order_num`) VALUES
    (1, 'https://lh3.googleusercontent.com/aida-public/AB6AXuAMgHDEf5vIBCdnB6TCGLn0UBWwBi3kqF9hShxzqT_DrYkla0UBITrpv4jjW6E8SZ5liK4tinFh-mBT0QS9e43Lvg6I3IgFs6udnuEWOpYjoCmtnbs3B0-T8nWEJon9DMoGMa91t2aXRpOjn0Vwpynvsz8m-xC4qnDjYfIhhOClR4YZlgmfdQ2rOWJ5mtvDF_50QkGoaR5Yhzz2Ov0svUyLtiBIqklkJmK-8jBaoHFjJGR-NdxmLgBzA32UEghGz7d9NyKtmYxmw3VY', 1),
    (1, 'https://lh3.googleusercontent.com/aida-public/AB6AXuCziwMH_VkyJpnCLMbGV8JBUjvaAqko5Fbr2Qp5FE1-_wAGlPLsdzTT2fHNmY_DZJVfbxTNLbV0YOV493Xt6td-4D4oSk3ipN5pHeE9xQ7gfhwk16N4pWNM7-B1KXjocKjSB2Lqjq9ZxPkAyxCTl2_7SHnrywKOeG6BDPfL9VG_tRQfKOvldBWsS384H7GjAbIoL6MOYJvlVDnzNaoBioRy18kFlSKJXhutySuJEqcJzhC0AXrJLVZ_BP4af9mBEZQV2Gwq2kLKhMPg', 2),
    (2, 'https://lh3.googleusercontent.com/aida-public/AB6AXuAMgHDEf5vIBCdnB6TCGLn0UBWwBi3kqF9hShxzqT_DrYkla0UBITrpv4jjW6E8SZ5liK4tinFh-mBT0QS9e43Lvg6I3IgFs6udnuEWOpYjoCmtnbs3B0-T8nWEJon9DMoGMa91t2aXRpOjn0Vwpynvsz8m-xC4qnDjYfIhhOClR4YZlgmfdQ2rOWJ5mtvDF_50QkGoaR5Yhzz2Ov0svUyLtiBIqklkJmK-8jBaoHFjJGR-NdxmLgBzA32UEghGz7d9NyKtmYxmw3VY', 1),
    (4, 'https://lh3.googleusercontent.com/aida-public/AB6AXuCziwMH_VkyJpnCLMbGV8JBUjvaAqko5Fbr2Qp5FE1-_wAGlPLsdzTT2fHNmY_DZJVfbxTNLbV0YOV493Xt6td-4D4oSk3ipN5pHeE9xQ7gfhwk16N4pWNM7-B1KXjocKjSB2Lqjq9ZxPkAyxCTl2_7SHnrywKOeG6BDPfL9VG_tRQfKOvldBWsS384H7GjAbIoL6MOYJvlVDnzNaoBioRy18kFlSKJXhutySuJEqcJzhC0AXrJLVZ_BP4af9mBEZQV2Gwq2kLKhMPg', 1),
    (5, 'https://lh3.googleusercontent.com/aida-public/AB6AXuAMgHDEf5vIBCdnB6TCGLn0UBWwBi3kqF9hShxzqT_DrYkla0UBITrpv4jjW6E8SZ5liK4tinFh-mBT0QS9e43Lvg6I3IgFs6udnuEWOpYjoCmtnbs3B0-T8nWEJon9DMoGMa91t2aXRpOjn0Vwpynvsz8m-xC4qnDjYfIhhOClR4YZlgmfdQ2rOWJ5mtvDF_50QkGoaR5Yhzz2Ov0svUyLtiBIqklkJmK-8jBaoHFjJGR-NdxmLgBzA32UEghGz7d9NyKtmYxmw3VY', 1);");
}

echo json_encode([
    "status" => "success",
    "message" => "All tables created and authentic data seeded in MySQL!",
    "results" => $results
], JSON_UNESCAPED_UNICODE);
?>
