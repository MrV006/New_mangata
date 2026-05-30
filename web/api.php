<?php
require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$db = getDbConnection();
if (!$db) {
    echo json_encode([
        "status" => "error",
        "message" => "اتصال به پایگاه داده برقرار نشد."
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

// Helper function to read raw JSON input
function getJsonInput() {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?: $_POST;
}

switch ($action) {
    case 'get_forced_update':
        $res = $db->query("SELECT * FROM `system_config` WHERE `config_key` IN ('forced_update_active', 'forced_update_version', 'forced_update_message', 'forced_update_url')");
        $config = [];
        while ($row = $res->fetch_assoc()) {
            $config[$row['config_key']] = $row['config_value'];
        }
        echo json_encode([
            "status" => "success",
            "active" => (int)($config['forced_update_active'] ?? 0),
            "version" => $config['forced_update_version'] ?? '1.0.0',
            "message" => $config['forced_update_message'] ?? '',
            "url" => $config['forced_update_url'] ?? ''
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'set_forced_update':
        $inp = getJsonInput();
        $active = isset($inp['active']) ? (int)$inp['active'] : 0;
        $version = isset($inp['version']) ? $db->real_escape_string($inp['version']) : '1.1';
        $message = isset($inp['message']) ? $db->real_escape_string($inp['message']) : '';
        $url = isset($inp['url']) ? $db->real_escape_string($inp['url']) : '';

        $db->query("INSERT INTO `system_config` (`config_key`, `config_value`) VALUES ('forced_update_active', '$active') ON DUPLICATE KEY UPDATE `config_value` = '$active'");
        $db->query("INSERT INTO `system_config` (`config_key`, `config_value`) VALUES ('forced_update_version', '$version') ON DUPLICATE KEY UPDATE `config_value` = '$version'");
        $db->query("INSERT INTO `system_config` (`config_key`, `config_value`) VALUES ('forced_update_message', '$message') ON DUPLICATE KEY UPDATE `config_value` = '$message'");
        $db->query("INSERT INTO `system_config` (`config_key`, `config_value`) VALUES ('forced_update_url', '$url') ON DUPLICATE KEY UPDATE `config_value` = '$url'");

        echo json_encode(["status" => "success", "message" => "تنظیمات بروزرسانی اجباری با موفقیت ذخیره شد."]);
        break;

    case 'register':
        $inp = getJsonInput();
        $email = isset($inp['email']) ? $db->real_escape_string($inp['email']) : '';
        $pass = isset($inp['password']) ? $inp['password'] : '';

        if (empty($email) || empty($pass)) {
            echo json_encode(["status" => "error", "message" => "ایمیل و رمز عبور الزامی است."]);
            break;
        }

        // Check if user exists
        $userCheck = $db->query("SELECT id FROM `users` WHERE `email` = '$email'");
        if ($userCheck->num_rows > 0) {
            echo json_encode(["status" => "error", "message" => "این ایمیل قبلاً ثبت نام کرده است."]);
            break;
        }

        $hash = password_hash($pass, PASSWORD_BCRYPT);
        // Default register gets 50000 trial balance & 30 days VIP trial
        $trialVip = date('Y-m-d H:i:s', strtotime('+30 days'));
        
        $signUp = $db->query("INSERT INTO `users` (`email`, `password`, `vip_expires`, `balance`) VALUES ('$email', '$hash', '$trialVip', 50000.00)");
        if ($signUp) {
            $userId = $db->insert_id;
            echo json_encode([
                "status" => "success",
                "message" => "ثبت نام با موفقیت انجام شد.",
                "user" => [
                    "id" => $userId,
                    "email" => $email,
                    "vip_expires" => $trialVip,
                    "balance" => 50000.00
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "خطا در ثبت نام کاربر جدید."]);
        }
        break;

    case 'login':
        $inp = getJsonInput();
        $email = isset($inp['email']) ? $db->real_escape_string($inp['email']) : '';
        $pass = isset($inp['password']) ? $inp['password'] : '';

        if (empty($email) || empty($pass)) {
            echo json_encode(["status" => "error", "message" => "وارد کردن نام کاربری و رمز الزامی است."]);
            break;
        }

        $res = $db->query("SELECT * FROM `users` WHERE `email` = '$email' LIMIT 1");
        if ($res->num_rows === 0) {
            echo json_encode(["status" => "error", "message" => "حساب کاربری یافت نشد."]);
            break;
        }

        $user = $res->fetch_assoc();
        if (password_verify($pass, $user['password'])) {
            echo json_encode([
                "status" => "success",
                "message" => "ورود با موفقیت انجام شد.",
                "user" => [
                    "id" => (int)$user['id'],
                    "email" => $user['email'],
                    "vip_expires" => $user['vip_expires'],
                    "balance" => (float)$user['balance']
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "رمز عبور اشتباه است."]);
        }
        break;

    case 'get_manhwas':
        $manhwa_id = isset($_GET['manhwa_id']) ? (int)$_GET['manhwa_id'] : 0;
        if ($manhwa_id > 0) {
            // Detailed single manhwa
            $res = $db->query("SELECT * FROM `manhwa` WHERE id = $manhwa_id LIMIT 1");
            if ($res->num_rows === 0) {
                echo json_encode(["status" => "error", "message" => "مانهوا یافت نشد."]);
                break;
            }
            $item = $res->fetch_assoc();
            
            // Increment views
            $db->query("UPDATE `manhwa` SET views = views + 1 WHERE id = $manhwa_id");

            // Fetch chapters
            $chaptersRes = $db->query("SELECT * FROM `chapters` WHERE manhwa_id = $manhwa_id ORDER BY chapter_number ASC");
            $chapters = [];
            while ($c = $chaptersRes->fetch_assoc()) {
                $chapters[] = [
                    "id" => (int)$c['id'],
                    "chapter_number" => (float)$c['chapter_number'],
                    "title" => $c['title'],
                    "is_vip" => (int)$c['is_vip']
                ];
            }

            echo json_encode([
                "status" => "success",
                "manhwa" => [
                    "id" => (int)$item['id'],
                    "title" => $item['title'],
                    "author" => $item['author'],
                    "genre" => $item['genre'],
                    "status_text" => $item['status_text'],
                    "cover_url" => $item['cover_url'],
                    "summary" => $item['summary'],
                    "views" => (int)$item['views'] + 1,
                    "chapters" => $chapters
                ]
            ], JSON_UNESCAPED_UNICODE);
        } else {
            // Return all
            $res = $db->query("SELECT * FROM `manhwa` ORDER BY is_featured DESC, id DESC");
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $list[] = [
                    "id" => (int)$row['id'],
                    "title" => $row['title'],
                    "author" => $row['author'],
                    "genre" => $row['genre'],
                    "status_text" => $row['status_text'],
                    "cover_url" => $row['cover_url'],
                    "is_featured" => (int)$row['is_featured'],
                    "views" => (int)$row['views']
                ];
            }
            echo json_encode(["status" => "success", "manhwas" => $list], JSON_UNESCAPED_UNICODE);
        }
        break;

    case 'get_chapter':
        $chapter_id = isset($_GET['chapter_id']) ? (int)$_GET['chapter_id'] : 0;
        if ($chapter_id == 0) {
            echo json_encode(["status" => "error", "message" => "شناسه چپتر ارسال نشده است."]);
            break;
        }

        // Verify chapter
        $chapQuery = $db->query("SELECT * FROM `chapters` WHERE id = $chapter_id LIMIT 1");
        if ($chapQuery->num_rows === 0) {
            echo json_encode(["status" => "error", "message" => "چپتر یافت نشد."]);
            break;
        }
        $chapterInfo = $chapQuery->fetch_assoc();

        // Fetch pages
        $pagesQuery = $db->query("SELECT page_url FROM `chapter_pages` WHERE chapter_id = $chapter_id ORDER BY order_num ASC");
        $pages = [];
        while ($p = $pagesQuery->fetch_assoc()) {
            $pages[] = $p['page_url'];
        }

        echo json_encode([
            "status" => "success",
            "chapter_id" => (int)$chapterInfo['id'],
            "manhwa_id" => (int)$chapterInfo['manhwa_id'],
            "chapter_number" => (float)$chapterInfo['chapter_number'],
            "title" => $chapterInfo['title'],
            "is_vip" => (int)$chapterInfo['is_vip'],
            "pages" => $pages
        ], JSON_UNESCAPED_UNICODE);
        break;

    case 'sync_progress':
        $inp = getJsonInput();
        $user_id = isset($inp['user_id']) ? (int)$inp['user_id'] : 0;
        $manhwa_id = isset($inp['manhwa_id']) ? (int)$inp['manhwa_id'] : 0;
        $chapter_id = isset($inp['chapter_id']) ? (int)$inp['chapter_id'] : 0;
        $page_num = isset($inp['page_num']) ? (int)$inp['page_num'] : 1;

        if ($user_id > 0 && $manhwa_id > 0 && $chapter_id > 0) {
            $db->query("INSERT INTO `reading_progress` (`user_id`, `manhwa_id`, `chapter_id`, `page_num`) 
                VALUES ($user_id, $manhwa_id, $chapter_id, $page_num)
                ON DUPLICATE KEY UPDATE `chapter_id` = $chapter_id, `page_num` = $page_num");
            echo json_encode(["status" => "success", "message" => "پیشرفت مطالعه شما با موفقیت همگام‌سازی شد."]);
        } else {
            echo json_encode(["status" => "error", "message" => "پارامترهای نامعتبر همگام‌سازی."]);
        }
        break;

    case 'get_progress':
        $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
        if ($user_id > 0) {
            $res = $db->query("SELECT rp.*, m.title as manhwa_title, c.chapter_number, c.title as chapter_title 
                FROM `reading_progress` rp
                JOIN `manhwa` m ON m.id = rp.manhwa_id
                JOIN `chapters` c ON c.id = rp.chapter_id
                WHERE rp.user_id = $user_id");
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $list[] = [
                    "manhwa_id" => (int)$row['manhwa_id'],
                    "manhwa_title" => $row['manhwa_title'],
                    "chapter_id" => (int)$row['chapter_id'],
                    "chapter_number" => (float)$row['chapter_number'],
                    "chapter_title" => $row['chapter_title'],
                    "page_num" => (int)$row['page_num'],
                    "updated_at" => $row['updated_at']
                ];
            }
            echo json_encode(["status" => "success", "progress" => $list], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(["status" => "error", "message" => "شناسه کاربر الزامی است."]);
        }
        break;

    case 'submit_ticket':
        $inp = getJsonInput();
        $user_id = isset($inp['user_id']) ? (int)$inp['user_id'] : 0;
        $subject = isset($inp['subject']) ? $db->real_escape_string($inp['subject']) : '';
        $message = isset($inp['message']) ? $db->real_escape_string($inp['message']) : '';

        if ($user_id > 0 && !empty($subject) && !empty($message)) {
            $code = "TKT-" . rand(1000, 9999);
            $db->query("INSERT INTO `tickets` (`user_id`, `subject`, `ticket_code`) VALUES ($user_id, '$subject', '$code')");
            $ticket_id = $db->insert_id;
            
            $db->query("INSERT INTO `ticket_messages` (`ticket_id`, `sender_role`, `message`) VALUES ($ticket_id, 'user', '$message')");
            
            // Auto reply for support
            $autoReply = "سلام کاربر گرامی! پیام شما با موفقیت ثبت شد. تیکت شما توسط اپراتور به‌زودی پاسخ داده خواهد شد.";
            $db->query("INSERT INTO `ticket_messages` (`ticket_id`, `sender_role`, `message`) VALUES ($ticket_id, 'support', '$autoReply')");

            echo json_encode(["status" => "success", "message" => "تیکت شما ثبت شد و پاسخ خودکار ارسال گردید.", "ticket_code" => $code]);
        } else {
            echo json_encode(["status" => "error", "message" => "اطلاعات برای ثبت تیکت کافی نیست."]);
        }
        break;

    case 'get_tickets':
        $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
        if ($user_id > 0) {
            $res = $db->query("SELECT * FROM `tickets` WHERE user_id = $user_id ORDER BY id DESC");
            $tickets = [];
            while ($row = $res->fetch_assoc()) {
                $t_id = (int)$row['id'];
                $msgRes = $db->query("SELECT * FROM `ticket_messages` WHERE ticket_id = $t_id ORDER BY id ASC");
                $messages = [];
                while ($m = $msgRes->fetch_assoc()) {
                    $messages[] = [
                        "sender_role" => $m['sender_role'],
                        "message" => $m['message'],
                        "created_at" => $m['created_at']
                    ];
                }
                $tickets[] = [
                    "id" => $t_id,
                    "subject" => $row['subject'],
                    "status" => $row['status'],
                    "ticket_code" => $row['ticket_code'],
                    "created_at" => $row['created_at'],
                    "messages" => $messages
                ];
            }
            echo json_encode(["status" => "success", "tickets" => $tickets], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(["status" => "error", "message" => "شناسه کاربر الزامی است."]);
        }
        break;

    case 'add_manhwa':
        $inp = getJsonInput();
        $title = isset($inp['title']) ? $db->real_escape_string($inp['title']) : '';
        $author = isset($inp['author']) ? $db->real_escape_string($inp['author']) : '';
        $genre = isset($inp['genre']) ? $db->real_escape_string($inp['genre']) : '';
        $status_text = isset($inp['status_text']) ? $db->real_escape_string($inp['status_text']) : 'در حال انتشار';
        $cover_url = isset($inp['cover_url']) ? $db->real_escape_string($inp['cover_url']) : '';
        $summary = isset($inp['summary']) ? $db->real_escape_string($inp['summary']) : '';
        $is_featured = isset($inp['is_featured']) ? (int)$inp['is_featured'] : 0;

        if (!empty($title) && !empty($cover_url)) {
            $db->query("INSERT INTO `manhwa` (`title`, `author`, `genre`, `status_text`, `cover_url`, `summary`, `is_featured`) 
                VALUES ('$title', '$author', '$genre', '$status_text', '$cover_url', '$summary', $is_featured)");
            echo json_encode(["status" => "success", "message" => "مانهوا جدید ثبت شد."]);
        } else {
            echo json_encode(["status" => "error", "message" => "عنوان و لینک تصویر کاور الزامی است."]);
        }
        break;

    case 'add_chapter':
        $inp = getJsonInput();
        $manhwa_id = isset($inp['manhwa_id']) ? (int)$inp['manhwa_id'] : 0;
        $num = isset($inp['chapter_number']) ? (float)$inp['chapter_number'] : 1;
        $title = isset($inp['title']) ? $db->real_escape_string($inp['title']) : '';
        $is_vip = isset($inp['is_vip']) ? (int)$inp['is_vip'] : 0;
        $pages = isset($inp['pages']) ? $inp['pages'] : []; // Array of URLs

        if ($manhwa_id > 0 && !empty($title)) {
            $db->query("INSERT INTO `chapters` (`manhwa_id`, `chapter_number`, `title`, `is_vip`) VALUES ($manhwa_id, $num, '$title', $is_vip)");
            $chap_id = $db->insert_id;
            
            $order = 1;
            foreach ($pages as $pUrl) {
                if (!empty($pUrl)) {
                    $escUrl = $db->real_escape_string($pUrl);
                    $db->query("INSERT INTO `chapter_pages` (`chapter_id`, `page_url`, `order_num`) VALUES ($chap_id, '$escUrl', $order)");
                    $order++;
                }
            }
            echo json_encode(["status" => "success", "message" => "چپتر جدید ثبت شد."]);
        } else {
            echo json_encode(["status" => "error", "message" => "شناسه مانهوا و نام چپتر الزامی است."]);
        }
        break;

    case 'add_comment':
        $inp = getJsonInput();
        $user_id = isset($inp['user_id']) ? (int)$inp['user_id'] : 0;
        $manhwa_id = isset($inp['manhwa_id']) ? (int)$inp['manhwa_id'] : 0;
        $text = isset($inp['comment_text']) ? $db->real_escape_string($inp['comment_text']) : '';
        $rating = isset($inp['rating']) ? (int)$inp['rating'] : 5;

        if ($user_id > 0 && $manhwa_id > 0 && !empty($text)) {
            $db->query("INSERT INTO `comments` (`user_id`, `manhwa_id`, `comment_text`, `rating`) VALUES ($user_id, $manhwa_id, '$text', $rating)");
            echo json_encode(["status" => "success", "message" => "دیدگاه شما با موفقیت ثبت شد."]);
        } else {
            echo json_encode(["status" => "error", "message" => "متن دیدگاه نمی‌تواند خالی باشد."]);
        }
        break;

    case 'get_comments':
        $manhwa_id = isset($_GET['manhwa_id']) ? (int)$_GET['manhwa_id'] : 0;
        if ($manhwa_id > 0) {
            $res = $db->query("SELECT c.*, u.email FROM `comments` c JOIN `users` u ON u.id = c.user_id WHERE c.manhwa_id = $manhwa_id ORDER BY c.id DESC");
            $comments = [];
            while ($row = $res->fetch_assoc()) {
                $comments[] = [
                    "email" => $row['email'],
                    "comment_text" => $row['comment_text'],
                    "rating" => (int)$row['rating'],
                    "created_at" => $row['created_at']
                ];
            }
            echo json_encode(["status" => "success", "comments" => $comments], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(["status" => "error", "message" => "شناسه مانهوا الزامی است."]);
        }
        break;

    case 'toggle_favorite':
        $inp = getJsonInput();
        $user_id = isset($inp['user_id']) ? (int)$inp['user_id'] : 0;
        $manhwa_id = isset($inp['manhwa_id']) ? (int)$inp['manhwa_id'] : 0;

        if ($user_id > 0 && $manhwa_id > 0) {
            $check = $db->query("SELECT id FROM `favorite_manhwas` WHERE user_id = $user_id AND manhwa_id = $manhwa_id");
            if ($check->num_rows > 0) {
                $db->query("DELETE FROM `favorite_manhwas` WHERE user_id = $user_id AND manhwa_id = $manhwa_id");
                echo json_encode(["status" => "success", "favorited" => false, "message" => "از نشانه‌ها حذف شد."]);
            } else {
                $db->query("INSERT INTO `favorite_manhwas` (`user_id`, `manhwa_id`) VALUES ($user_id, $manhwa_id)");
                echo json_encode(["status" => "success", "favorited" => true, "message" => "به نشانه‌ها اضافه شد."]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "خطا در مدیریت نشانه‌گذاری."]);
        }
        break;

    case 'get_favorites':
        $user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
        if ($user_id > 0) {
            $res = $db->query("SELECT f.manhwa_id, m.title, m.cover_url, m.status_text, m.genre FROM `favorite_manhwas` f JOIN `manhwa` m ON m.id = f.manhwa_id WHERE f.user_id = $user_id");
            $list = [];
            while ($row = $res->fetch_assoc()) {
                $list[] = [
                    "manhwa_id" => (int)$row['manhwa_id'],
                    "title" => $row['title'],
                    "cover_url" => $row['cover_url'],
                    "status_text" => $row['status_text'],
                    "genre" => $row['genre']
                ];
            }
            echo json_encode(["status" => "success", "favorites" => $list], JSON_UNESCAPED_UNICODE);
        } else {
            echo json_encode(["status" => "error", "message" => "کاربر نامعتبر."]);
        }
        break;

    case 'add_balance':
        $inp = getJsonInput();
        $user_id = isset($inp['user_id']) ? (int)$inp['user_id'] : 0;
        $amount = isset($inp['amount']) ? (float)$inp['amount'] : 0;
        if ($user_id > 0 && $amount > 0) {
            $db->query("UPDATE `users` SET balance = balance + $amount WHERE id = $user_id");
            $res = $db->query("SELECT balance FROM `users` WHERE id = $user_id LIMIT 1");
            $new_bal = $res->fetch_assoc()['balance'];
            echo json_encode(["status" => "success", "balance" => (float)$new_bal, "message" => "حساب با موفقیت شارژ شد."]);
        } else {
            echo json_encode(["status" => "error", "message" => "خطا در پردازش شارژ."]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "عملیات نامعتبر است."]);
        break;
}
?>
