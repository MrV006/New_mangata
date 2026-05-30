<?php
require_once __DIR__ . '/db.php';
$db = getDbConnection();

// Initial configurations loaded from DB
$forced_active = 0;
$forced_version = "1.0.0";
$forced_message = "";
$forced_url = "";

if ($db) {
    $res = $db->query("SELECT * FROM `system_config` WHERE `config_key` IN ('forced_update_active', 'forced_update_version', 'forced_update_message', 'forced_update_url')");
    $configs = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $configs[$row['config_key']] = $row['config_value'];
        }
    }
    $forced_active = (int)($configs['forced_update_active'] ?? 0);
    $forced_version = $configs['forced_update_version'] ?? '1.1';
    $forced_message = $configs['forced_update_message'] ?? '';
    $forced_url = $configs['forced_update_url'] ?? '';

    // Load featured manhwas for SSR rendering
    $manhwaRes = $db->query("SELECT * FROM `manhwa` ORDER BY is_featured DESC, id DESC");
    $manhwas = [];
    if ($manhwaRes) {
        while ($r = $manhwaRes->fetch_assoc()) {
            $manhwas[] = $r;
        }
    }
}
?>
<!DOCTYPE html>
<html class="dark" dir="rtl" lang="fa">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>پلتفرم یکپارچه مانگاتا - Mangata Hub</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <!-- Material Symbols Outlined -->
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com" rel="preconnect"/>
    <link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;600;700&amp;family=Inter:wght@400;500;600&amp;family=JetBrains+Mono:wght@400;500;700&amp;display=swap" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.0.3/Vazirmatn-font-face.css" rel="stylesheet" type="text/css"/>

    <script id="tailwind-config">
        tailwind.config = {
          darkMode: "class",
          theme: {
            extend: {
              colors: {
                "surface": "#131313",
                "surface-dim": "#131313",
                "surface-bright": "#3a3939",
                "surface-container-lowest": "#0e0e0e",
                "surface-container-low": "#1c1b1b",
                "surface-container": "#201f1f",
                "surface-container-high": "#2a2a2a",
                "surface-container-highest": "#353534",
                "on-surface": "#e5e2e1",
                "on-surface-variant": "#e2bfb0",
                "inverse-surface": "#e5e2e1",
                "inverse-on-surface": "#313030",
                "outline": "#a98a7d",
                "outline-variant": "#5a4136",
                "surface-tint": "#ffb693",
                "primary": "#ffb693",
                "on-primary": "#561f00",
                "primary-container": "#ff6b00",
                "on-primary-container": "#572000",
                "inverse-primary": "#a04100",
                "secondary": "#c8c6c5",
                "on-secondary": "#313030",
                "secondary-container": "#474746",
                "on-secondary-container": "#b7b5b4",
                "tertiary": "#c8c6c6",
                "on-tertiary": "#303030",
                "tertiary-container": "#9a9999",
                "on-tertiary-container": "#313131",
                "error": "#ffb4ab",
                "on-error": "#690005",
                "error-container": "#93000a",
                "on-error-container": "#ffdad6",
                "primary-fixed": "#ffdbcc",
                "primary-fixed-dim": "#ffb693",
                "on-primary-fixed": "#351000",
                "on-primary-fixed-variant": "#7a3000",
                "secondary-fixed": "#e5e2e1",
                "secondary-fixed-dim": "#c8c6c5",
                "on-secondary-fixed": "#1c1b1b",
                "on-secondary-fixed-variant": "#474746",
                "tertiary-fixed": "#e4e2e1",
                "tertiary-fixed-dim": "#c8c6c6",
                "on-tertiary-fixed": "#1b1c1c",
                "on-tertiary-fixed-variant": "#474747",
                "background": "#131313",
                "on-background": "#e5e2e1",
                "surface-variant": "#353534",
              },
              spacing: {
                "base": "8px",
                "gutter": "16px",
                "margin-mobile": "16px",
                "margin-desktop": "48px",
                "container-max": "1440px"
              },
              fontFamily: {
                "vazir": ["Vazirmatn", "sans-serif"],
                "space": ["Space Grotesk", "sans-serif"],
                "inter": ["Inter", "sans-serif"],
                "mono": ["JetBrains Mono", "monospace"]
              }
            }
          }
        }
    </script>
    <style>
        body {
            font-family: 'Vazirmatn', 'Inter', sans-serif;
            background-color: #131313;
            color: #e5e2e1;
            user-select: none;
        }
        /* Scrollbar customization */
        ::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        ::-webkit-scrollbar-track {
            background: #131313;
        }
        ::-webkit-scrollbar-thumb {
            background: #201f1f;
            border-radius: 4px;
            border: 1px solid #353534;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #ff6b00;
        }
        .hide-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .hide-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col md:flex-row overflow-x-hidden">

    <!-- FORCED UPDATE BARRIER OVERLAY -->
    <div id="forced-update-barrier" class="<?php echo ($forced_active === 1) ? 'flex' : 'hidden'; ?> fixed inset-0 z-[1000] bg-surface-container-lowest/95 backdrop-blur-md items-center justify-center p-6 text-center">
        <div class="bg-surface-container border border-error/50 p-8 rounded-2xl max-w-md w-full space-y-6">
            <span class="material-symbols-outlined text-6xl text-error animate-pulse">system_update</span>
            <h2 class="text-2xl font-bold text-error">بروزرسانی اجباری مورد نیاز است</h2>
            <p class="text-sm text-on-surface-variant leading-relaxed">
                <?php echo htmlspecialchars($forced_message ?: 'جهت حفظ امنیت و ارتقای سرعت سیستم مانگاتا، پاکسازی کش و نصب نسخه جدید در مرورگر الزامی است.'); ?>
            </p>
            <div class="border-t border-outline-variant pt-4 space-y-3">
                <p class="text-xs text-on-surface-variant font-mono">نسخه مورد نیاز: <?php echo htmlspecialchars($forced_version); ?></p>
                <!-- Automatic clearing of caches on clicking Update. User account status persists -->
                <button onclick="performWebsiteForcedUpdate()" class="w-full bg-primary text-on-primary font-bold py-3 rounded-lg shadow-[0_0_20px_rgba(255,107,0,0.4)] hover:bg-opacity-90 transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined">restart_alt</span>
                    <span>بروزرسانی اتوماتیک و پاکسازی کش</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Top AppBar (Mobile Only Header) -->
    <header class="md:hidden fixed top-0 w-full z-50 bg-surface border-b border-outline-variant h-16 flex items-center justify-between px-margin-mobile">
        <button onclick="toggleMobileDrawer()" class="text-primary hover:bg-surface-container-high p-2 rounded-full transition-colors">
            <span class="material-symbols-outlined text-[24px]">menu</span>
        </button>
        <span class="font-space text-[22px] font-bold text-primary tracking-tight">Mangata</span>
        <div class="flex items-center gap-1">
            <button onclick="switchView('view-profile')" class="text-primary hover:bg-surface-container-high p-2 rounded-full transition-colors relative">
                <span id="mobile-wallet-badge" class="material-symbols-outlined text-[24px]">account_balance_wallet</span>
            </button>
        </div>
    </header>

    <!-- Navigation Drawer (Desktop Fixed Sidebar / Mobile Slide Drawer) -->
    <aside id="main-drawer" class="fixed inset-y-0 right-0 z-50 w-72 bg-surface-container border-l border-outline-variant transform translate-x-full md:translate-x-0 transition-transform duration-300 md:sticky md:h-screen md:top-0 flex flex-col justify-between">
        <div class="flex flex-col h-full overflow-y-auto">
            <!-- Brand Info / Profile -->
            <div class="p-6 border-b border-outline-variant flex items-center gap-4 flex-row-reverse">
                <div id="user-avatar-badge" class="w-12 h-12 rounded-full bg-primary-container flex items-center justify-center border border-primary text-on-primary-container font-bold text-lg">
                    MA
                </div>
                <div class="text-right flex-1">
                    <h2 id="drawer-user-name" class="font-space text-lg font-bold text-primary">پنل مانگاتا</h2>
                    <p id="drawer-user-email" class="text-xs text-on-surface-variant font-mono">نامشخص (مهمان)</p>
                </div>
                <!-- Close Button Mobile Only -->
                <button onclick="toggleMobileDrawer()" class="md:hidden text-primary p-1 rounded-full hover:bg-surface-variant">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-4 space-y-6">
                <!-- Group 1: User Experience -->
                <div>
                    <h3 class="text-xs text-on-surface-variant uppercase tracking-wider mb-2 px-3 font-mono">بخش کاربری</h3>
                    <ul class="space-y-1">
                        <li>
                            <button onclick="switchView('view-home')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-primary bg-surface-container-high font-bold transition-all" id="nav-btn-home">
                                <span class="material-symbols-outlined text-[20px]">home</span>
                                <span class="text-sm">خانه</span>
                            </button>
                        </li>
                        <li>
                            <button onclick="switchView('view-explore')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-explore">
                                <span class="material-symbols-outlined text-[20px]">search</span>
                                <span class="text-sm">اکتشاف و ژانرها</span>
                            </button>
                        </li>
                        <li>
                            <button onclick="switchView('view-profile')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-profile">
                                <span class="material-symbols-outlined text-[20px]">person</span>
                                <span class="text-sm">کتابخانه و پروفایل</span>
                            </button>
                        </li>
                        <li>
                            <button onclick="switchView('view-faq')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-faq">
                                <span class="material-symbols-outlined text-[20px]">help_center</span>
                                <span class="text-sm">سوالات متداول (FAQ)</span>
                            </button>
                        </li>
                        <li id="auth-nav-item">
                            <button onclick="switchView('view-auth')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-error hover:bg-surface-container-high transition-all" id="nav-btn-auth">
                                <span class="material-symbols-outlined text-[20px]">login</span>
                                <span class="text-sm">ورود / عضویت</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Group 2: Creator & Support -->
                <div>
                    <h3 class="text-xs text-on-surface-variant uppercase tracking-wider mb-2 px-3 font-mono">پشتیبانی و تیم</h3>
                    <ul class="space-y-1">
                        <li>
                            <button onclick="switchView('view-support')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-support">
                                <span class="material-symbols-outlined text-[20px]">forum</span>
                                <span class="text-sm">مرکز پشتیبانی تیکت</span>
                            </button>
                        </li>
                        <li>
                            <button onclick="switchView('view-team-portal')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-team-portal">
                                <span class="material-symbols-outlined text-[20px]">handshake</span>
                                <span class="text-sm">پنل وظایف مترجمین</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <!-- Group 3: Administration -->
                <div>
                    <h3 class="text-xs text-on-surface-variant uppercase tracking-wider mb-2 px-3 font-mono">پنل مدیریت</h3>
                    <ul class="space-y-1">
                        <li>
                            <button onclick="switchView('view-admin-dashboard')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-admin-dashboard">
                                <span class="material-symbols-outlined text-[20px]">dashboard</span>
                                <span class="text-sm">داشبورد سیستم کل</span>
                            </button>
                        </li>
                        <li>
                            <button onclick="switchView('view-add-manhwa-admin')" class="nav-btn w-full text-right flex items-center gap-3 px-3 py-2 rounded-lg text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high transition-all" id="nav-btn-add-manhwa">
                                <span class="material-symbols-outlined text-[20px]">library_add</span>
                                <span class="text-sm">درج مانهوا / چپتر جدید</span>
                            </button>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>
        <!-- Footer Info -->
        <div class="p-4 border-t border-outline-variant bg-surface-container-low text-center">
            <span class="text-[11px] text-on-surface-variant font-mono">نسخه یکپارچه ۲.۴.۰ • ۲۰۲۶</span>
        </div>
    </aside>

    <!-- Overlay backdrop for mobile drawer -->
    <div id="drawer-backdrop" onclick="toggleMobileDrawer()" class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm hidden transition-all"></div>

    <!-- Main Content App Area -->
    <main class="flex-1 w-full pt-16 md:pt-0 overflow-y-auto min-h-screen">

        <!-- ============================================== -->
        <!-- VIEW: LOGIN/REGISTER (AuthScreen) -->
        <!-- ============================================== -->
        <div id="view-auth" class="app-view p-6 max-w-md mx-auto my-12 space-y-8 hidden">
            <div class="bg-surface-container border border-outline-variant p-8 rounded-2xl space-y-6 text-right">
                <div class="text-center">
                    <span class="material-symbols-outlined text-5xl text-primary mb-2">account_circle</span>
                    <h2 id="auth-title" class="text-2xl font-bold">ورود به حساب مانگاتا</h2>
                    <p class="text-xs text-on-surface-variant mt-1.5">لطفا اطلاعات خود را وارد یا ثبت‌نام کنید</p>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-on-surface-variant mb-1.5">ایمیل (نام کاربری)</label>
                        <input id="auth-email" type="email" placeholder="example@gmail.com" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-3 text-on-surface placeholder:text-gray-600 focus:outline-none focus:border-primary text-left font-mono" />
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-on-surface-variant mb-1.5">رمز عبور</label>
                        <input id="auth-password" type="password" placeholder="••••••••" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-3 text-on-surface placeholder:text-gray-600 focus:outline-none focus:border-primary text-left font-mono" />
                    </div>
                    <button onclick="handleAuthSubmit()" class="w-full bg-primary text-on-primary font-bold py-3.5 rounded-lg hover:bg-opacity-95 transition-all">
                        تایید و ادامه
                    </button>
                </div>

                <div class="text-center pt-2">
                    <button id="auth-toggle-mode" onclick="toggleAuthMode()" class="text-xs text-primary hover:underline">
                        حساب کاربری جدید بسازید (ثبت‌نام)
                    </button>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 1: HOME (Landing Page) -->
        <!-- ============================================== -->
        <div id="view-home" class="app-view p-6 max-w-container-max mx-auto space-y-10">
            <!-- Hero Carousel Area -->
            <section class="relative rounded-2xl overflow-hidden aspect-[4/3] md:aspect-[21/9] bg-surface-container border border-outline-variant">
                <div class="absolute inset-0 bg-cover bg-center" style="background-image: url('https://lh3.googleusercontent.com/aida-public/AB6AXuAihcMxOk7EaF05ojKScR1Os49ZdyhFviuDK414g3gbbMXt9ove7958pcC9NHvTTgj4r-JslnHdpkZelh2KAHVMAoQh8RtimTT5HXlFD-clk0cDsc8Iqf8htsSNL0QXB7S8vmm3E-Gmjn9NQQKe9nfifg9MUcuG-xr06G-yZXFRUScyIPG_wZiFPCwoM_RXU2d-LJ5f266SK9PnsloMPw4icyut1OuXuM6cT7oGx1NMkRusJos3tUg2Ru4nTmOGGWtN5lq-eucD-9HE')"></div>
                <div class="absolute inset-0 bg-gradient-to-t from-background/95 via-background/40 to-transparent"></div>
                <div class="absolute bottom-0 left-0 right-0 p-6 md:p-10 flex flex-col items-start gap-4">
                    <div class="flex gap-2">
                        <span class="bg-primary/20 text-primary border border-primary/40 text-xs px-2.5 py-1 rounded-full font-bold">پیشنهادی</span>
                        <span class="bg-surface-variant text-on-surface-variant text-xs px-2.5 py-1 rounded-full font-bold">فانتزی / نبردی</span>
                    </div>
                    <h1 class="font-space text-2xl md:text-4xl font-bold text-white leading-none">ظهور یک اسطوره</h1>
                    <p class="text-sm text-on-surface-variant max-w-xl text-right line-clamp-2 md:line-clamp-3">در دنیایی که هیولاها از دروازه‌های تاریک هجوم می‌آورند، ضعیف‌ترین شکارچی جهان باید برای بقا بجنگد. اما سیستم مخفی بیداری او را انتخاب کرده است تا به اوجی بی‌نظیر دست یابد.</p>
                    <button onclick="loadManhwaDetail(1)" class="bg-primary-container text-on-primary-container hover:bg-primary font-bold px-6 py-3 rounded flex items-center gap-2 transition-colors">
                        <span class="material-symbols-outlined text-[20px]">auto_stories</span>
                        <span>شروع خواندن</span>
                    </button>
                </div>
            </section>

            <!-- Latest Updates Section (SSRs & AJAX backup) -->
            <section class="space-y-4">
                <div class="flex justify-between items-end border-b border-outline-variant pb-2">
                    <h2 class="font-space text-xl font-bold text-on-surface flex items-center gap-2">
                        <span class="w-1.5 h-6 bg-primary rounded-full inline-block"></span>
                        کاتالوگ مانهوای مَنگاتا (تایید شده)
                    </h2>
                    <button onclick="switchView('view-explore')" class="text-sm text-primary hover:text-primary-container flex items-center gap-1">
                        مشاهده همه
                        <span class="material-symbols-outlined text-sm">chevron_left</span>
                    </button>
                </div>
                <div id="manhwa-grid-container" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-gutter">
                    <?php if (!empty($manhwas)): ?>
                        <?php foreach ($manhwas as $m): ?>
                            <div onclick="loadManhwaDetail(<?php echo $m['id']; ?>)" class="group cursor-pointer flex flex-col gap-2">
                                <div class="relative w-full aspect-[2/3] rounded-xl overflow-hidden border border-outline-variant group-hover:border-primary transition-all duration-300 bg-surface-container-lowest">
                                    <img alt="<?php echo htmlspecialchars($m['title']); ?>" class="w-full h-full object-cover" src="<?php echo htmlspecialchars($m['cover_url']); ?>"/>
                                    <div class="absolute top-2 right-2 bg-background/90 text-primary border border-outline-variant text-[11px] px-2 py-0.5 rounded backdrop-blur-sm">
                                        <?php echo htmlspecialchars($m['status_text']); ?>
                                    </div>
                                </div>
                                <div class="text-right">
                                    <h3 class="text-sm font-bold text-on-surface group-hover:text-primary transition-colors line-clamp-1"><?php echo htmlspecialchars($m['title']); ?></h3>
                                    <p class="text-xs text-on-surface-variant mt-1"><?php echo htmlspecialchars($m['genre']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-span-full py-12 text-center text-on-surface-variant">
                            هیچ مانهوایی یافت نشد. به پنل مدیریت رفته و مانهوای جدید درج کنید!
                        </div>
                    <?php endif; ?>
                </div>
            </section>

            <!-- Contributors Section -->
            <section class="bg-surface-container rounded-2xl p-6 border border-outline-variant space-y-4">
                <h3 class="font-space text-lg font-bold text-primary">برترین همکاران مانیست</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="flex items-center gap-3 p-3 bg-surface rounded-lg border border-outline-variant">
                        <span class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold">۱</span>
                        <div class="flex-1 text-right">
                            <h4 class="text-sm font-bold">Wetigo</h4>
                            <p class="text-xs text-on-surface-variant">۲۲۹ چپتر ترجمه شده</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-surface rounded-lg border border-outline-variant">
                        <span class="w-8 h-8 rounded-full bg-surface-variant text-on-surface flex items-center justify-center font-bold">۲</span>
                        <div class="flex-1 text-right">
                            <h4 class="text-sm font-bold">Abyss</h4>
                            <p class="text-xs text-on-surface-variant">۲۰۹ چپتر ویرایش شده</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-3 p-3 bg-surface rounded-lg border border-outline-variant">
                        <span class="w-8 h-8 rounded-full bg-surface-variant text-on-surface flex items-center justify-center font-bold">۳</span>
                        <div class="flex-1 text-right">
                            <h4 class="text-sm font-bold">chark</h4>
                            <p class="text-xs text-on-surface-variant">۱۴۷ چپتر پاکسازی شده</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 2: MANGA DETAIL -->
        <!-- ============================================== -->
        <div id="view-manga-detail" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <button onclick="switchView('view-home')" class="inline-flex items-center gap-2 text-primary hover:text-primary-container">
                <span class="material-symbols-outlined">arrow_forward</span>
                <span>بازگشت به خانه</span>
            </button>

            <div class="flex flex-col md:flex-row gap-8">
                <!-- Cover and Primary Actions -->
                <div class="w-full md:w-1/3 space-y-4">
                    <div class="aspect-[2/3] w-full rounded-2xl overflow-hidden border border-outline-variant shadow-lg bg-surface-container-lowest">
                        <img id="detail-cover" alt="Manga Detail Cover" class="w-full h-full object-cover" src=""/>
                    </div>
                    
                    <div class="flex gap-2">
                        <button id="btn-favorite" onclick="toggleFavorite()" class="flex-1 bg-surface-container border border-outline-variant hover:border-primary font-bold py-3.5 rounded-lg flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-primary" id="detail-fav-icon">bookmark_border</span>
                            <span id="detail-fav-text">نشانه‌گذاری</span>
                        </button>
                    </div>
                </div>

                <!-- Info and Chapter List -->
                <div class="flex-1 space-y-6 text-right">
                    <div>
                        <h1 id="detail-title" class="text-3xl font-bold text-on-surface">عنوان اصلی</h1>
                        <p id="detail-meta" class="text-sm text-primary mt-2">نویسنده: ... • وضعیت: ...</p>
                    </div>

                    <div class="bg-surface-container rounded-xl p-6 border border-outline-variant space-y-3">
                        <h2 class="text-lg font-bold text-primary">خلاصه مصور</h2>
                        <p id="detail-summary" class="text-sm text-on-surface-variant leading-relaxed">...</p>
                    </div>

                    <!-- Chapters List -->
                    <div class="space-y-3">
                        <h3 class="text-xl font-bold text-on-surface border-b border-outline-variant pb-2">لیست چپترها</h3>
                        <div id="chapters-list-container" class="flex flex-col gap-2 max-h-[300px] overflow-y-auto">
                            <!-- Chaps will render here -->
                        </div>
                    </div>

                    <!-- Comments Section -->
                    <div class="space-y-4 pt-4 border-t border-outline-variant">
                        <h3 class="text-xl font-bold text-on-surface">دیدگاه‌های کاربران</h3>
                        
                        <!-- Add Comment form -->
                        <div id="add-comment-box" class="bg-surface-container p-4 rounded-xl border border-outline-variant space-y-3">
                            <textarea id="comment-text-input" placeholder="نقد و بررسی خود را برای این اثر وارد کنید..." class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-3 text-sm focus:outline-none focus:border-primary text-right" rows="3"></textarea>
                            <div class="flex justify-between items-center">
                                <button onclick="submitUserComment()" class="bg-primary text-on-primary px-4 py-2 rounded text-xs font-bold">ثبت دیدگاه</button>
                                <div class="flex items-center gap-1">
                                    <span class="text-xs text-on-surface-variant font-mono">امتیاز:</span>
                                    <select id="comment-rating-input" class="bg-surface-container-low border border-outline-variant rounded text-xs text-primary p-1">
                                        <option value="5">۵ ستاره</option>
                                        <option value="4">۴ ستاره</option>
                                        <option value="3">۳ ستاره</option>
                                        <option value="2">۲ ستاره</option>
                                        <option value="1">۱ ستاره</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Render list of comments -->
                        <div id="comments-render-list" class="space-y-2">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 3: READER (Theater Mode Webtoon Viewer) -->
        <!-- ============================================== -->
        <div id="view-reader" class="app-view hidden relative bg-surface-container-lowest min-h-screen pb-32">
            <!-- Top Controls -->
            <div class="bg-surface-container-low/95 border-b border-outline-variant px-6 py-4 flex items-center justify-between z-10 sticky top-0">
                <button onclick="goBackToDetail()" class="text-primary hover:bg-surface-container-high p-2 rounded-full flex items-center justify-center">
                    <span class="material-symbols-outlined">arrow_forward</span>
                </button>
                <div class="text-center">
                    <h2 id="reader-chapter-title" class="text-sm font-bold text-on-surface">بارگذاری...</h2>
                    <p id="reader-manhwa-title" class="text-xs text-on-surface-variant font-mono">در حال واکشی اطلاعات...</p>
                </div>
                <div class="w-10 h-10"></div> <!-- Placeholder -->
            </div>

            <!-- Long Strip Webtoon Pages -->
            <div id="webtoon-pages-container" class="max-w-[700px] mx-auto flex flex-col items-center">
                <!-- Pages dynamic load -->
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 4: EXPLORE / GENRES -->
        <!-- ============================================== -->
        <div id="view-explore" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <!-- Search input -->
            <div class="relative w-full max-w-2xl mx-auto">
                <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-on-surface-variant">search</span>
                <input id="search-input-field" oninput="performLiveFilterSearch()" type="text" class="w-full bg-surface-container border border-outline-variant rounded-full py-3.5 pr-12 pl-6 text-sm text-on-surface focus:outline-none focus:border-primary transition-all placeholder:text-on-surface-variant" placeholder="جستجو بر اساس نام مانهوا، ژانر، نویسنده و ..."/>
            </div>

            <!-- Filter list -->
            <section class="space-y-4">
                <h3 class="font-space text-lg font-bold text-on-surface text-right">کشف سریع مانهوا با فیلتر ژانرها</h3>
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div onclick="filterByGenre('اکشن')" class="bg-surface-container rounded-xl p-6 border border-outline-variant hover:border-primary transition-colors cursor-pointer text-center">
                        <span class="material-symbols-outlined text-primary-container text-[36px] mb-2">bolt</span>
                        <h4 class="text-sm font-bold">اکشن / نبردی</h4>
                    </div>
                    <div onclick="filterByGenre('فانتزی')" class="bg-surface-container rounded-xl p-6 border border-outline-variant hover:border-primary transition-colors cursor-pointer text-center">
                        <span class="material-symbols-outlined text-primary-container text-[36px] mb-2">auto_fix_high</span>
                        <h4 class="text-sm font-bold">فانتزی و تخیلی</h4>
                    </div>
                    <div onclick="filterByGenre('روانشناختی')" class="bg-surface-container rounded-xl p-6 border border-outline-variant hover:border-primary transition-colors cursor-pointer text-center">
                        <span class="material-symbols-outlined text-primary-container text-[36px] mb-2">psychology</span>
                        <h4 class="text-sm font-bold">روانشناختی</h4>
                    </div>
                    <div onclick="filterByGenre('عاشقانه')" class="bg-surface-container rounded-xl p-6 border border-outline-variant hover:border-primary transition-colors cursor-pointer text-center">
                        <span class="material-symbols-outlined text-primary-container text-[36px] mb-2">favorite</span>
                        <h4 class="text-sm font-bold">درام / عاشقانه</h4>
                    </div>
                </div>
            </section>

            <!-- Results -->
            <section class="space-y-4 pt-4">
                <h3 id="explore-results-heading" class="text-md text-on-surface-variant text-right">همه موارد مانهوا</h3>
                <div id="explore-cards-container" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-gutter">
                </div>
            </section>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 5: PROFILE & LIBRARY -->
        <!-- ============================================== -->
        <div id="view-profile" class="app-view p-6 max-w-container-max mx-auto space-y-10 hidden">
            <!-- User Info (Vip Card) -->
            <div class="bg-surface-container-high rounded-2xl p-6 border border-outline-variant flex flex-col sm:flex-row items-center gap-6 flex-row-reverse text-right relative">
                <div class="w-18 h-18 rounded-full bg-primary flex items-center justify-center font-bold text-on-primary text-xl" id="profile-avatar-letters">
                    MA
                </div>
                <div class="flex-1 space-y-1 text-center sm:text-right">
                    <h2 id="profile-user-name" class="text-2xl font-bold">کاربر مهمان</h2>
                    <p id="profile-user-email" class="text-sm text-on-surface-variant font-mono">لطفا برای بازگشایی امکانات وارد اکانت شوید.</p>
                    <span id="profile-vip-badge" class="inline-block bg-primary/10 text-primary text-xs font-bold px-3 py-1 rounded-full border border-primary/20 mt-2">پلن کاربری پایه</span>
                </div>
                <!-- Profile Action Buttons -->
                <div class="flex flex-col gap-2 shrink-0 w-full sm:w-auto">
                    <!-- Update Cache Button (keeps session cookie intact!) -->
                    <button onclick="performWebsiteProfileUpdate()" class="bg-surface-container border border-primary text-primary hover:bg-primary hover:text-on-primary text-xs font-bold px-4 py-2.5 rounded-lg flex items-center justify-center gap-2 transition-all">
                        <span class="material-symbols-outlined text-sm">cached</span>
                        <span>ارتقا و پاکسازی کش وب‌سایت</span>
                    </button>
                    <!-- Log Out Button -->
                    <button onclick="logoutSession()" class="bg-error/10 border border-error/30 text-error hover:bg-error hover:text-on-error text-xs font-italic px-4 py-2 rounded-lg py-2">
                        خروج از حساب کاربری
                    </button>
                </div>
            </div>

            <!-- Wallet & Favorites Lists -->
            <section class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Wallet block -->
                <div class="bg-surface-container rounded-xl p-6 border border-outline-variant space-y-6">
                    <div class="flex justify-between items-center flex-row-reverse">
                        <span class="material-symbols-outlined text-primary text-[32px]">account_balance_wallet</span>
                        <div class="text-right">
                            <p class="text-xs text-on-surface-variant">موجودی کیف پول شما</p>
                            <h3 id="profile-wallet-balance" class="text-2xl font-bold text-on-surface mt-1">۰ <span class="text-sm font-normal text-on-surface-variant">تومان</span></h3>
                        </div>
                    </div>
                    <div class="flex gap-2">
                        <input id="charge-amount-input" type="number" placeholder="مبلغ شارژ (تومان)" class="flex-1 bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-sm text-right focus:outline-none focus:border-primary" />
                        <button onclick="chargeWalletReal()" class="bg-primary-container text-on-primary-container hover:bg-primary font-bold px-4 py-2.5 rounded-lg text-xs flex items-center gap-1 transition-all">
                            <span class="material-symbols-outlined text-sm">add_circle</span>
                            <span>شارژ کارت شتاب</span>
                        </button>
                    </div>
                </div>

                <!-- Personal Bookmarks List -->
                <div class="bg-surface-container rounded-xl p-6 border border-outline-variant space-y-4 text-right">
                    <h3 class="text-lg font-bold text-primary border-b border-outline-variant pb-2 flex items-center justify-between">
                        <span>قفسه مانهواهای محبوب من</span>
                        <span class="material-symbols-outlined text-primary text-sm">bookmark</span>
                    </h3>
                    <div id="favorites-profile-list" class="flex flex-col gap-3 min-h-[100px] justify-center">
                        <p class="text-xs text-on-surface-variant text-center">هیچ مانهوایی را نشانه‌گذاری نکرده‌اید.</p>
                    </div>
                </div>
            </section>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 6: FAQ -->
        <!-- ============================================== -->
        <div id="view-faq" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <h2 class="text-2xl font-bold text-primary text-right">سوالات متداول (FAQ)</h2>
            <div class="space-y-4">
                <div class="bg-surface-container rounded-xl p-6 border border-outline-variant space-y-2 text-right">
                    <h4 class="font-bold text-on-surface">آیا همگام‌سازی مانهواها واقعی است؟</h4>
                    <p class="text-sm text-on-surface-variant leading-relaxed">بله. مَنگاتا مجهز به هماهنگ‌ساز لایو است که به دیتابیس MySQL هاست شما متصل است. هرگونه پیشرفت مطالعه بلافاصله بین کلاینت وب‌سایت و اپلیکیشن اندروید جابجا می‌شود.</p>
                </div>
                <div class="bg-surface-container rounded-xl p-6 border border-outline-variant space-y-2 text-right">
                    <h4 class="font-bold text-on-surface">چگونه اعتبار VIP دریافت کنم؟</h4>
                    <p class="text-sm text-on-surface-variant leading-relaxed">بر بستر نسخه آزمایشی، در هنگام ثبت‌نام اولیه، هر کاربر ۳۰ روز اعتبار طلایی VIP و مبلغ ۵۰,۰۰۰ تومان هدیه دریافت می‌کند که در بخش مشخصات پنل بالا ثبت می‌گردد.</p>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 7: SUPPORT TICKETS -->
        <!-- ============================================== -->
        <div id="view-support" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <div class="flex justify-between items-center border-b border-outline-variant pb-4">
                <h2 class="text-2xl font-bold text-on-surface">مرکز پشتیبانی تیکت</h2>
                <button onclick="switchView('view-create-ticket')" class="bg-primary text-on-primary-container hover:bg-primary-container font-bold px-4 py-2 rounded flex items-center gap-2">
                    <span class="material-symbols-outlined text-sm">add</span>
                    <span>تیکت جدید</span>
                </button>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Ticket List -->
                <div class="space-y-4 w-full" id="support-tickets-container">
                    <!-- Loaded via AJAX -->
                    <p class="text-xs text-on-surface-variant text-right">برای مشاهده تیکت‌های پشتیبانی زنده به حساب وارد شوید.</p>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 8: CREATE TICKET -->
        <!-- ============================================== -->
        <div id="view-create-ticket" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <h2 class="text-2xl font-bold text-primary text-right">ثبت تیکت پشتیبانی جدید</h2>
            <div class="space-y-6 max-w-2xl mx-auto text-right">
                <div>
                    <label class="block text-sm font-bold text-on-surface-variant mb-2">موضوع تیکت</label>
                    <input id="ticket-subject" type="text" class="w-full bg-surface-container border border-outline-variant rounded-lg p-3 text-on-surface focus:outline-none focus:border-primary" placeholder="مثال: عدم همگام‌سازی جزئیات در دسکتاپ"/>
                </div>
                <div>
                    <label class="block text-sm font-bold text-on-surface-variant mb-2">شرح پیام</label>
                    <textarea id="ticket-message" class="w-full bg-surface-container border border-outline-variant rounded-lg p-3 text-on-surface focus:outline-none focus:border-primary" rows="6" placeholder="توضیحات کامل مشکل خود را در این بخش بنویسید..."></textarea>
                </div>
                <div class="flex justify-end gap-3">
                    <button type="button" onclick="switchView('view-support')" class="px-6 py-2.5 bg-surface-container border border-outline-variant hover:bg-surface-variant text-on-surface rounded-lg">انصراف</button>
                    <button type="button" onclick="submitNewSupportTicket()" class="px-6 py-2.5 bg-primary text-on-primary font-bold rounded-lg hover:bg-primary-container">ارسال تیکت</button>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 9: TICKET CHAT -->
        <!-- ============================================== -->
        <div id="view-ticket-chat" class="app-view p-6 max-w-container-max mx-auto space-y-6 hidden">
            <button onclick="switchView('view-support')" class="inline-flex items-center gap-2 text-primary hover:text-primary-container">
                <span class="material-symbols-outlined">arrow_forward</span>
                <span>بازگشت به تیکتها</span>
            </button>

            <!-- Chat messages box -->
            <div class="bg-surface-container rounded-2xl p-6 border border-outline-variant min-h-[400px] flex flex-col justify-between">
                <div id="ticket-chat-scrollbox" class="space-y-4 max-h-[350px] overflow-y-auto">
                    <!-- Ticket dialogs loaded dynamically -->
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 10: TEAM PORTAL -->
        <!-- ============================================== -->
        <div id="view-team-portal" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <div class="flex justify-between items-center border-b border-outline-variant pb-4">
                <h2 class="text-2xl font-bold text-on-surface">پنل وظایف تیم اجرایی</h2>
                <span class="px-3 py-1 bg-surface-container text-primary rounded border border-outline-variant text-sm">مترجم و ادیتور</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-surface-container p-6 rounded-xl border border-outline-variant space-y-4 text-right">
                    <h3 class="font-space text-lg font-bold text-primary border-b border-outline-variant pb-2">وظایف در حال انجام</h3>
                    <div class="p-4 bg-surface rounded-lg border border-outline-variant space-y-2">
                        <div class="flex justify-between items-center">
                            <span class="text-xs bg-primary-container/20 text-primary border border-primary/40 px-2 py-0.5 rounded">ترجمه</span>
                            <h4 class="font-bold">Solo Leveling - چپتر ۲</h4>
                        </div>
                        <p class="text-xs text-on-surface-variant">آماده انتشار بر روی دیتابیس کلاینت</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 11: ADMIN DASHBOARD (SYSTEM GENERAL) -->
        <!-- ============================================== -->
        <div id="view-admin-dashboard" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <h2 class="text-2xl font-bold text-primary text-right font-space">داشبورد جامع مدیریت کل سیستم</h2>

            <!-- Maintenance Mode & Forced Update Controls -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-right">
                <!-- Forced Update Setting Fields -->
                <div class="bg-surface-container p-6 rounded-xl border border-outline-variant space-y-4">
                    <h3 class="font-bold text-primary">تنظیمات آپدیت اجباری (اندروید و وب)</h3>
                    
                    <div class="flex justify-between items-center bg-surface p-4 rounded-lg border border-outline-variant">
                        <div>
                            <p class="text-sm font-bold text-on-surface">وضعیت فعال بودن آپدیت اجباری</p>
                            <p class="text-xs text-on-surface-variant">در صورت تیک زدن، تمامی بخش‌های سیستم بلاک می‌گردند</p>
                        </div>
                        <input id="admin-forced-checkbox" type="checkbox" <?php echo ($forced_active === 1) ? 'checked' : ''; ?> class="w-6 h-6 text-primary bg-surface-container-low border-outline-variant rounded focus:ring-0" />
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs text-on-surface-variant block">نسخه آپدیت (مانند ۱.۱)</label>
                        <input id="admin-forced-version" type="text" value="<?php echo htmlspecialchars($forced_version); ?>" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-left font-mono" />
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs text-on-surface-variant block">پیغام نوتیفیکیشن برای کاربران</label>
                        <input id="admin-forced-message" type="text" value="<?php echo htmlspecialchars($forced_message); ?>" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-right" placeholder="برای ادامه به نسخه جدید آپدیت کنید!" />
                    </div>

                    <div class="space-y-2">
                        <label class="text-xs text-on-surface-variant block">لینک دانلود فایل APK (برای اندروید)</label>
                        <input id="admin-forced-url" type="text" value="<?php echo htmlspecialchars($forced_url); ?>" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-left font-mono" />
                    </div>

                    <button onclick="saveAdminForcedUpdateConfig()" class="w-full bg-primary text-on-primary font-bold py-2.5 rounded-lg text-xs hover:opacity-90 transition-all">
                        ذخیره پیکربندی اجباری
                    </button>
                </div>

                <!-- Fast Statistics -->
                <div class="bg-surface-container p-6 rounded-xl border border-outline-variant space-y-4">
                    <h3 class="font-bold text-primary">آمار زنده هاست</h3>
                    <div class="grid grid-cols-2 gap-4">
                        <div class="bg-surface p-4 rounded-lg border border-outline-variant">
                            <span class="text-xs text-on-surface-variant block">کل بازدید مانهواها</span>
                            <span class="text-2xl font-bold font-mono text-primary">۳,۵۵۰</span>
                        </div>
                        <div class="bg-surface p-4 rounded-lg border border-outline-variant">
                            <span class="text-xs text-on-surface-variant block">درآمد کل کیف پول</span>
                            <span class="text-2xl font-bold font-mono text-primary">۴۵۰K</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================== -->
        <!-- VIEW 12: ADD MANHWA ADMIN -->
        <!-- ============================================== -->
        <div id="view-add-manhwa-admin" class="app-view p-6 max-w-container-max mx-auto space-y-8 hidden">
            <h2 class="text-2xl font-bold text-primary text-right font-space">درج آثار و فصول جدید در دیتابیس</h2>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-right">
                <!-- Part 1: Add Manhwa -->
                <div class="bg-surface-container p-6 rounded-xl border border-outline-variant space-y-4">
                    <h3 class="font-bold text-primary border-b border-outline-variant pb-2">ثبت اثر مانهوا جدید</h3>
                    <div class="space-y-3">
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">عنوان فارسی مانهوا</label>
                            <input id="add-m-title" type="text" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-right" placeholder="Solo Leveling" />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">نویسنده / استودیو</label>
                            <input id="add-m-author" type="text" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-right" placeholder="Chugong" />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">ژانر اثر</label>
                            <input id="add-m-genre" type="text" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-right" placeholder="اکشن / نبردی" />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">لینک مستقیم کاور (PNG/JPG)</label>
                            <input id="add-m-cover" type="text" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-left font-mono" placeholder="https://..." />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">خلاصه داستان تایید شده</label>
                            <textarea id="add-m-summary" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-right" rows="4" placeholder="بدون کلمات بیهوده یا تصادفی..."></textarea>
                        </div>
                        <button onclick="submitNewManhwa()" class="w-full bg-primary text-on-primary font-bold py-2.5 rounded-lg text-xs">ثبت و ایجاد گالری</button>
                    </div>
                </div>

                <!-- Part 2: Add Chapter and Pages -->
                <div class="bg-surface-container p-6 rounded-xl border border-outline-variant space-y-4">
                    <h3 class="font-bold text-primary border-b border-outline-variant pb-2">ثبت فصل و فریم‌های تصویر</h3>
                    <div class="space-y-3">
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">انتخاب اثر (شناسه مانهوا)</label>
                            <input id="add-c-manhwa-id" type="number" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-left font-mono" placeholder="مثلا 1" />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">شماره چپتر (FLOAT)</label>
                            <input id="add-c-number" type="number" step="0.1" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-left font-mono" placeholder="4" />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">عنوان چپتر</label>
                            <input id="add-c-title" type="text" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-right" placeholder="چپتر چهارم: نبرد مرگ" />
                        </div>
                        <div class="flex justify-between items-center bg-surface p-3 rounded-lg border border-outline-variant">
                            <span class="text-xs font-bold">چپتر مخصوص کاربران VIP</span>
                            <input id="add-c-vip" type="checkbox" class="w-5 h-5 text-primary bg-surface-container-low border-outline-variant rounded focus:ring-0" />
                        </div>
                        <div>
                            <label class="text-xs text-on-surface-variant block mb-1">لینک مستقیم فریم تصویر (یک URL در هر خط)</label>
                            <textarea id="add-c-pages" class="w-full bg-surface-container-low border border-outline-variant rounded-lg p-2.5 text-xs text-left font-mono" rows="4" placeholder="https://img.com/page1.jpg"></textarea>
                        </div>
                        <button onclick="submitNewChapter()" class="w-full bg-primary-container text-on-primary-container font-bold py-2.5 rounded-lg text-xs">ثبت و هماهنگ‌سازی فریم‌ها</button>
                    </div>
                </div>
            </div>
        </div>

    </main>

    <!-- UI Logic & Real Sync Scripts -->
    <script>
        // Global State Variables (Completely integrated)
        let currentUser = null;
        let currentDetailManhwaId = null;
        let cachedCatalog = [];

        // Check active session on initial load
        window.onload = function() {
            const stored = localStorage.getItem('mangata_user');
            if (stored) {
                currentUser = JSON.parse(stored);
                updateDrawerAndProfileUi();
            }
            refreshManhwaCatalog();
        };

        function switchView(viewId) {
            // Hide all
            document.querySelectorAll('.app-view').forEach(v => v.classList.add('hidden'));
            // Remove navigation highlight
            document.querySelectorAll('.nav-btn').forEach(b => {
                b.classList.remove('text-primary', 'bg-surface-container-high', 'font-bold');
                b.classList.add('text-on-surface-variant');
            });

            // Show target
            const view = document.getElementById(viewId);
            if (view) view.classList.remove('hidden');

            // Apply highlights to nav matching the view
            const mapping = {
                'view-home': 'nav-btn-home',
                'view-explore': 'nav-btn-explore',
                'view-profile': 'nav-btn-profile',
                'view-faq': 'nav-btn-faq',
                'view-support': 'nav-btn-support',
                'view-team-portal': 'nav-btn-team-portal',
                'view-admin-dashboard': 'nav-btn-admin-dashboard',
                'view-add-manhwa-admin': 'nav-btn-add-manhwa'
            };
            const btnId = mapping[viewId];
            if (btnId) {
                const btn = document.getElementById(btnId);
                if (btn) {
                    btn.classList.add('text-primary', 'bg-surface-container-high', 'font-bold');
                    btn.classList.remove('text-on-surface-variant');
                }
            }

            // Execute custom view scripts
            if (viewId === 'view-explore') {
                performLiveFilterSearch();
            } else if (viewId === 'view-support') {
                fetchSupportTickets();
            } else if (viewId === 'view-profile') {
                fetchFavoritesInProfile();
            }

            // Close Mobile Drawers
            document.getElementById('main-drawer').classList.add('translate-x-full');
            document.getElementById('drawer-backdrop').classList.add('hidden');
        }

        function toggleMobileDrawer() {
            const d = document.getElementById('main-drawer');
            const b = document.getElementById('drawer-backdrop');
            if (d.classList.contains('translate-x-full')) {
                d.classList.remove('translate-x-full');
                b.classList.remove('hidden');
            } else {
                d.classList.add('translate-x-full');
                b.classList.add('hidden');
            }
        }

        // ==============================================
        // SYNCHRONIZED AUTHENTICATION LOGIC (AuthScreen)
        // ==============================================
        let authMode = "login"; // "login" or "register"

        function toggleAuthMode() {
            const title = document.getElementById('auth-title');
            const toggleBtn = document.getElementById('auth-toggle-mode');
            if (authMode === "login") {
                authMode = "register";
                title.innerText = "ثبت‌نام در حساب مَنگاتا";
                toggleBtn.innerText = "عضو هستید؟ وارد شوید";
            } else {
                authMode = "login";
                title.innerText = "ورود به حساب مانگاتا";
                toggleBtn.innerText = "حساب کاربری جدید بسازید (ثبت‌نام)";
            }
        }

        function handleAuthSubmit() {
            const email = document.getElementById('auth-email').value.trim();
            const password = document.getElementById('auth-password').value.trim();

            if (!email || !password) {
                alert("لطفاً همه فیلدها را پر کنید.");
                return;
            }

            const url = `api.php?action=${authMode}`;
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ email: email, password: password })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    currentUser = data.user;
                    localStorage.setItem('mangata_user', JSON.stringify(currentUser));
                    updateDrawerAndProfileUi();
                    alert(data.message);
                    switchView('view-home');
                } else {
                    alert(data.message || "خطایی رخ داد.");
                }
            })
            .catch(err => {
                console.error(err);
                alert("خطای دسترسی به وب‌سرویس");
            });
        }

        function logoutSession() {
            currentUser = null;
            localStorage.removeItem('mangata_user');
            updateDrawerAndProfileUi();
            alert("از حساب کاربری خارج شدید.");
            switchView('view-home');
        }

        function updateDrawerAndProfileUi() {
            const dName = document.getElementById('drawer-user-name');
            const dEmail = document.getElementById('drawer-user-email');
            const pName = document.getElementById('profile-user-name');
            const pEmail = document.getElementById('profile-user-email');
            const pVip = document.getElementById('profile-vip-badge');
            const pBal = document.getElementById('profile-wallet-balance');
            const avatar = document.getElementById('user-avatar-badge');
            const profileAvatar = document.getElementById('profile-avatar-letters');
            const authNavItem = document.getElementById('auth-nav-item');

            if (currentUser) {
                const letters = currentUser.email.substring(0, 2).toUpperCase();
                dName.innerText = "پنل کاربری مَنگاتا";
                dEmail.innerText = currentUser.email;
                pName.innerText = "کاربر فعال مانگاتا";
                pEmail.innerText = currentUser.email;
                avatar.innerText = letters;
                if (profileAvatar) profileAvatar.innerText = letters;

                // Set VIP state
                if (currentUser.vip_expires) {
                    pVip.innerText = `عضو طلایی VIP (تا ${currentUser.vip_expires.split(' ')[0]})`;
                    pVip.className = "inline-block bg-primary/20 text-primary text-xs font-bold px-3 py-1 rounded-full border border-primary/20 mt-2";
                } else {
                    pVip.innerText = "عضو پایه";
                }

                // Balance format
                pBal.innerHTML = `${Number(currentUser.balance).toLocaleString()} <span class="text-sm font-normal text-on-surface-variant">تومان</span>`;
                authNavItem.classList.add('hidden');
            } else {
                dName.innerText = "پنل مانگاتا";
                dEmail.innerText = "نامشخص (مهمان)";
                pName.innerText = "کاربر مهمان";
                pEmail.innerText = "لطفا برای بازگشایی امکانات وارد اکانت شوید.";
                avatar.innerText = "MA";
                if (profileAvatar) profileAvatar.innerText = "MA";
                pVip.innerText = "بدون عضویت فعال";
                pVip.className = "inline-block bg-surface-variant text-on-surface-variant text-xs font-bold px-3 py-1 rounded-full mt-2";
                pBal.innerHTML = `۰ <span class="text-sm font-normal text-on-surface-variant">تومان</span>`;
                authNavItem.classList.remove('hidden');
            }
        }

        // ==============================================
        // CATALOG LOADING & PROFILE UPDATE LOGICS
        // ==============================================
        function refreshManhwaCatalog() {
            fetch('api.php?action=get_manhwas')
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    cachedCatalog = data.manhwas;
                    renderCatalogToHtml();
                }
            });
        }

        function renderCatalogToHtml() {
            const container = document.getElementById('manhwa-grid-container');
            if (!container) return;

            if (cachedCatalog.length === 0) {
                container.innerHTML = `<div class="col-span-full py-12 text-center text-on-surface-variant">هیچ مانهوایی یافت نشد.</div>`;
                return;
            }

            container.innerHTML = cachedCatalog.map(m => `
                <div onclick="loadManhwaDetail(${m.id})" class="group cursor-pointer flex flex-col gap-2">
                    <div class="relative w-full aspect-[2/3] rounded-xl overflow-hidden border border-outline-variant group-hover:border-primary transition-all duration-300 bg-surface-container-lowest">
                        <img alt="${m.title}" class="w-full h-full object-cover" src="${m.cover_url}"/>
                        <div class="absolute top-2 right-2 bg-background/90 text-primary border border-outline-variant text-[11px] px-2 py-0.5 rounded backdrop-blur-sm">
                            ${m.status_text}
                        </div>
                    </div>
                    <div class="text-right">
                        <h3 class="text-sm font-bold text-on-surface group-hover:text-primary transition-colors line-clamp-1">${m.title}</h3>
                        <p class="text-xs text-on-surface-variant mt-1">${m.genre}</p>
                    </div>
                </div>
            `).join('');
        }

        // ==============================================
        // DETAIL VIEW, CHAPTERS & COMMENTS LOGIC
        // ==============================================
        function loadManhwaDetail(manhwaId) {
            currentDetailManhwaId = manhwaId;
            switchView('view-manga-detail');

            // Load Detail Meta
            fetch(`api.php?action=get_manhwas&manhwa_id=${manhwaId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    const m = data.manhwa;
                    document.getElementById('detail-cover').src = m.cover_url;
                    document.getElementById('detail-title').innerText = m.title;
                    document.getElementById('detail-meta').innerText = `نویسنده: ${m.author || 'ناشناس'} • وضعیت: ${m.status_text} • ژانر: ${m.genre} • بازدید: ${m.views}`;
                    document.getElementById('detail-summary').innerText = m.summary || "توضیحات توسط مدیریت تایید نشده است.";

                    // Render Chapters
                    const chapsBox = document.getElementById('chapters-list-container');
                    if (m.chapters && m.chapters.length > 0) {
                        chapsBox.innerHTML = m.chapters.map(c => `
                            <div onclick="openChapterReader(${c.id})" class="p-4 bg-surface-container-low border border-outline-variant rounded-lg flex justify-between items-center hover:bg-surface-container transition-colors cursor-pointer">
                                <div>
                                    <h4 class="text-sm font-bold text-on-surface">فصل ${c.chapter_number}: ${c.title}</h4>
                                    <p class="text-xs text-on-surface-variant mt-1">${c.is_vip === 1 ? 'مخصوص کاربران ویژه VIP' : 'رایگان'}</p>
                                </div>
                                <span class="material-symbols-outlined text-primary">${c.is_vip === 1 ? 'lock' : 'check_circle'}</span>
                            </div>
                        `).join('');
                    } else {
                        chapsBox.innerHTML = `<p class="text-xs text-on-surface-variant py-4 text-center">هیچ فصلی برای این اثر منتشر نشده است.</p>`;
                    }

                    // Check favorite state
                    updateBookmarkButtonState(manhwaId);
                    // Fetch Comments
                    fetchAndRenderComments(manhwaId);
                }
            });
        }

        function updateBookmarkButtonState(manhwaId) {
            const icon = document.getElementById('detail-fav-icon');
            const text = document.getElementById('detail-fav-text');
            if (!currentUser) {
                icon.innerText = "bookmark_border";
                text.innerText = "نشانه‌گذاری";
                return;
            }

            fetch(`api.php?action=get_favorites&user_id=${currentUser.id}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success" && data.favorites) {
                    const found = data.favorites.some(f => f.manhwa_id === manhwaId);
                    if (found) {
                        icon.innerText = "bookmark";
                        text.innerText = "نشانه‌گذاری شده";
                    } else {
                        icon.innerText = "bookmark_border";
                        text.innerText = "نشانه‌گذاری";
                    }
                }
            });
        }

        function toggleFavorite() {
            if (!currentUser) {
                alert("جهت ذخیره نشانه‌گذاری‌ها در هاست، ابتدا وارد اکانت خود شوید.");
                switchView('view-auth');
                return;
            }

            fetch('api.php?action=toggle_favorite', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: currentUser.id, manhwa_id: currentDetailManhwaId })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    updateBookmarkButtonState(currentDetailManhwaId);
                    alert(data.message);
                }
            });
        }

        function fetchAndRenderComments(manhwaId) {
            const box = document.getElementById('comments-render-list');
            if (!box) return;

            fetch(`api.php?action=get_comments&manhwa_id=${manhwaId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success" && data.comments && data.comments.length > 0) {
                    box.innerHTML = data.comments.map(c => `
                        <div class="p-3 bg-surface rounded-lg border border-outline-variant text-right">
                            <div class="flex justify-between items-center text-xs mb-1.5 flex-row-reverse">
                                <span class="text-primary font-mono">${c.email}</span>
                                <span class="bg-primary-container/10 text-primary px-2 py-0.5 rounded">${c.rating} ستاره</span>
                            </div>
                            <p class="text-sm text-on-surface-variant font-vazir leading-relaxed">${c.comment_text}</p>
                        </div>
                    `).join('');
                } else {
                    box.innerHTML = `<p class="text-xs text-on-surface-variant p-2 text-center">دیدگاهی برای این اثر ثبت نشده است. اولین نقد را شما بنویسید!</p>`;
                }
            });
        }

        function submitUserComment() {
            if (!currentUser) {
                alert("برای ثبت دیدگاه ابتدا وارد شوید.");
                switchView('view-auth');
                return;
            }

            const txt = document.getElementById('comment-text-input').value.trim();
            const rating = document.getElementById('comment-rating-input').value;

            if (!txt) {
                alert("متن دیدگاه نمی‌تواند خالی باشد.");
                return;
            }

            fetch('api.php?action=add_comment', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: currentUser.id,
                    manhwa_id: currentDetailManhwaId,
                    comment_text: txt,
                    rating: parseInt(rating)
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    document.getElementById('comment-text-input').value = "";
                    fetchAndRenderComments(currentDetailManhwaId);
                    alert(data.message);
                }
            });
        }

        // ==============================================
        // WEBTOON CONTINUOUS IMAGE READER
        // ==============================================
        let activeChapId = null;

        function openChapterReader(chapterId) {
            activeChapId = chapterId;
            switchView('view-reader');

            const container = document.getElementById('webtoon-pages-container');
            container.innerHTML = `<div class="py-12 text-center text-on-surface-variant">در حال بارگیری لوبر فریم‌های تصاویر...</div>`;

            fetch(`api.php?action=get_chapter&chapter_id=${chapterId}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    document.getElementById('reader-chapter-title').innerText = `فصل ${data.chapter_number}: ${data.title}`;
                    document.getElementById('reader-manhwa-title').innerText = "تایید وب سرور مانگاتا";

                    if (data.pages && data.pages.length > 0) {
                        container.innerHTML = data.pages.map((imgUrl, order) => `
                            <img class="w-full h-auto object-contain border-b border-surface-container-low" src="${imgUrl}" alt="Page ${order + 1}"/>
                        `).join('');

                        // Automatically sync progress with database if user logged in
                        if (currentUser) {
                            fetch('api.php?action=sync_progress', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    user_id: currentUser.id,
                                    manhwa_id: data.manhwa_id,
                                    chapter_id: chapterId,
                                    page_num: 1
                                })
                            });
                        }
                    } else {
                        container.innerHTML = `<div class="py-12 text-center text-error">فریمی برای این چپتر یافت نشد.</div>`;
                    }
                } else {
                    alert(data.message || "خطا در بارگیری چپتر.");
                    goBackToDetail();
                }
            });
        }

        function goBackToDetail() {
            if (currentDetailManhwaId) {
                loadManhwaDetail(currentDetailManhwaId);
            } else {
                switchView('view-home');
            }
        }

        // ==============================================
        // EXPLORE AND LIVE BENTO FILTER SEARCH
        // ==============================================
        let activeGenreFilter = null;

        function filterByGenre(genre) {
            activeGenreFilter = genre;
            document.getElementById('explore-results-heading').innerText = `ژانر انتخابی: ${genre}`;
            performLiveFilterSearch();
        }

        function performLiveFilterSearch() {
            const query = document.getElementById('search-input-field').value.trim().toLowerCase();
            const container = document.getElementById('explore-cards-container');
            if (!container) return;

            let filtered = cachedCatalog;
            if (activeGenreFilter) {
                filtered = filtered.filter(m => m.genre.includes(activeGenreFilter));
            }
            if (query) {
                filtered = filtered.filter(m => 
                    m.title.toLowerCase().includes(query) || 
                    m.genre.toLowerCase().includes(query) || 
                    (m.author && m.author.toLowerCase().includes(query))
                );
            }

            container.innerHTML = filtered.map(m => `
                <div onclick="loadManhwaDetail(${m.id})" class="group cursor-pointer flex flex-col gap-2">
                    <div class="relative w-full aspect-[2/3] rounded-xl overflow-hidden border border-outline-variant group-hover:border-primary transition-all duration-300 bg-surface-container-lowest">
                        <img alt="${m.title}" class="w-full h-full object-cover" src="${m.cover_url}"/>
                        <div class="absolute top-2 right-2 bg-background/90 text-primary border border-outline-variant text-[11px] px-2 py-0.5 rounded backdrop-blur-sm">
                            ${m.status_text}
                        </div>
                    </div>
                    <div class="text-right">
                        <h3 class="text-sm font-bold text-on-surface group-hover:text-primary transition-colors line-clamp-1">${m.title}</h3>
                        <p class="text-xs text-on-surface-variant mt-1">${m.genre}</p>
                    </div>
                </div>
            `).join('');
        }

        // ==============================================
        // PROFILE REAL INTERACTIONS (WALLET & BOOKMARKS)
        // ==============================================
        function fetchFavoritesInProfile() {
            const box = document.getElementById('favorites-profile-list');
            if (!currentUser) {
                box.innerHTML = `<p class="text-xs text-on-surface-variant text-center">برای دیدن قفسه شخصی ابتدا وارد شوید.</p>`;
                return;
            }

            fetch(`api.php?action=get_favorites&user_id=${currentUser.id}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success" && data.favorites && data.favorites.length > 0) {
                    box.innerHTML = data.favorites.map(f => `
                        <div onclick="loadManhwaDetail(${f.manhwa_id})" class="flex justify-between items-center p-3 bg-surface rounded-lg cursor-pointer border border-outline-variant hover:border-primary transition-all flex-row-reverse">
                            <span class="text-xs text-on-surface-variant">${f.status_text} • ${f.genre}</span>
                            <span class="text-sm font-bold text-on-surface">${f.title}</span>
                        </div>
                    `).join('');
                } else {
                    box.innerHTML = `<p class="text-xs text-on-surface-variant text-center">قفسه نشانه‌گذاری شما خالیست.</p>`;
                }
            });
        }

        function chargeWalletReal() {
            if (!currentUser) {
                alert("ابتدا وارد شوید.");
                return;
            }
            const amt = parseFloat(document.getElementById('charge-amount-input').value);
            if (isNaN(amt) || amt <= 0) {
                alert("مبلغ معتبر وارد کنید.");
                return;
            }

            fetch('api.php?action=add_balance', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: currentUser.id, amount: amt })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    currentUser.balance = data.balance;
                    localStorage.setItem('mangata_user', JSON.stringify(currentUser));
                    updateDrawerAndProfileUi();
                    document.getElementById('charge-amount-input').value = "";
                    alert(data.message);
                }
            });
        }

        // ==============================================
        // FORCED UPDATE MECHANISMS & CACHE CLEANING
        // ==============================================
        function performWebsiteProfileUpdate() {
            // Clears browser caches and site data but keeps user authentication credentials safe
            if (window.caches) {
                caches.keys().then(names => {
                    for (let name of names) caches.delete(name);
                });
            }
            alert("تمامی کدهای استاتیک و پایگاه داده های لوکال بازسازی شد. ارتباط شما بدون از دست رفتن حساب هماهنگ گردید!");
            location.reload();
        }

        function performWebsiteForcedUpdate() {
            // Clear local client storage completely, keep authentication credentials
            const creds = localStorage.getItem('mangata_user');
            localStorage.clear();
            sessionStorage.clear();
            if (creds) {
                localStorage.setItem('mangata_user', creds);
            }
            // Clear cache API
            if (window.caches) {
                caches.keys().then(names => { names.forEach(n => caches.delete(n)); });
            }
            alert("دیتابیس مرورگر سازماندهی شد و کوکی بازنشانی گردید.");
            location.reload();
        }

        function saveAdminForcedUpdateConfig() {
            const activeVal = document.getElementById('admin-forced-checkbox').checked ? 1 : 0;
            const versionVal = document.getElementById('admin-forced-version').value;
            const messageVal = document.getElementById('admin-forced-message').value;
            const urlVal = document.getElementById('admin-forced-url').value;

            fetch('api.php?action=set_forced_update', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    active: activeVal,
                    version: versionVal,
                    message: messageVal,
                    url: urlVal
                })
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                location.reload();
            });
        }

        // ==============================================
        // TICKETING SUPPORT LOGICS (REAL DB POSTS)
        // ==============================================
        function fetchSupportTickets() {
            const container = document.getElementById('support-tickets-container');
            if (!currentUser) {
                container.innerHTML = `<p class="text-xs text-on-surface-variant text-right">برای برقراری گفتگوهای زنده و ثبت تیکت‌های پشتیبانی به حساب وارد شوید.</p>`;
                return;
            }

            fetch(`api.php?action=get_tickets&user_id=${currentUser.id}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success" && data.tickets && data.tickets.length > 0) {
                    container.innerHTML = data.tickets.map(t => `
                        <div onclick="openTicketChatbox(${t.id})" class="p-5 bg-surface-container rounded-xl border border-outline-variant hover:border-primary transition-all cursor-pointer text-right">
                            <div class="flex justify-between items-start mb-3 flex-row-reverse">
                                <span class="text-xs text-on-surface-variant font-mono">شناسه: #${t.ticket_code}</span>
                                <span class="px-2 py-0.5 bg-primary/25 text-primary rounded text-xs">${t.status}</span>
                            </div>
                            <h4 class="font-bold text-on-surface mb-2">${t.subject}</h4>
                            <p class="text-xs text-on-surface-variant">روی تیکت ضربه بزنید تا صفحه پیام‌ها باز شود.</p>
                        </div>
                    `).join('');
                } else {
                    container.innerHTML = `<p class="text-xs text-on-surface-variant text-right">هیچ تیکت ثبت شده‌ای در هاست شما یافت نشد.</p>`;
                }
            });
        }

        function submitNewSupportTicket() {
            if (!currentUser) return;
            const sub = document.getElementById('ticket-subject').value.trim();
            const msg = document.getElementById('ticket-message').value.trim();

            if (!sub || !msg) {
                alert("موضوع و متن پیام نمی‌تواند خالی باشد.");
                return;
            }

            fetch('api.php?action=submit_ticket', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    user_id: currentUser.id,
                    subject: sub,
                    message: msg
                })
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    document.getElementById('ticket-subject').value = "";
                    document.getElementById('ticket-message').value = "";
                    alert(data.message);
                    switchView('view-support');
                }
            });
        }

        function openTicketChatbox(ticketId) {
            switchView('view-ticket-chat');
            const chatbox = document.getElementById('ticket-chat-scrollbox');
            chatbox.innerHTML = `<div class="text-center text-xs text-on-surface-variant">در حال بازیابی گفتگو...</div>`;

            fetch(`api.php?action=get_tickets&user_id=${currentUser.id}`)
            .then(res => res.json())
            .then(data => {
                if (data.status === "success") {
                    const ticket = data.tickets.find(t => t.id === ticketId);
                    if (ticket) {
                        chatbox.innerHTML = ticket.messages.map(m => `
                            <div class="flex gap-3 items-start ${m.sender_role === 'user' ? 'justify-start' : 'justify-end flex-row-reverse'} max-w-[85%] mx-auto py-2">
                                <div class="w-10 h-10 rounded-full ${m.sender_role === 'user' ? 'bg-primary' : 'bg-primary-container'} flex items-center justify-center shrink-0">
                                    <span class="material-symbols-outlined text-black font-bold">${m.sender_role === 'user' ? 'person' : 'support_agent'}</span>
                                </div>
                                <div class="bg-surface p-4 rounded-xl rounded-tr-none text-right border border-outline-variant">
                                    <p class="text-xs font-bold text-primary mb-1">${m.sender_role === 'user' ? 'من (کاربر)' : 'پشتیبان فنی سیستم'}</p>
                                    <p class="text-sm leading-relaxed">${m.message}</p>
                                </div>
                            </div>
                        `).join('');
                    }
                }
            });
        }

        // ==============================================
        // ADMIN NEW DATA INSERTS
        // ==============================================
        function submitNewManhwa() {
            const title = document.getElementById('add-m-title').value.trim();
            const author = document.getElementById('add-m-author').value.trim();
            const genre = document.getElementById('add-m-genre').value.trim();
            const cover = document.getElementById('add-m-cover').value.trim();
            const summary = document.getElementById('add-m-summary').value.trim();

            if (!title || !cover) {
                alert("عنوان مانهوا و لینک مستقیم تصویر کاور الزامی است.");
                return;
            }

            fetch('api.php?action=add_manhwa', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    title: title,
                    author: author,
                    genre: genre,
                    cover_url: cover,
                    summary: summary,
                    is_featured: 1
                })
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if (data.status === "success") {
                    refreshManhwaCatalog();
                    switchView('view-home');
                }
            });
        }

        function submitNewChapter() {
            const manhwaId = document.getElementById('add-c-manhwa-id').value;
            const num = document.getElementById('add-c-number').value;
            const title = document.getElementById('add-c-title').value.trim();
            const isVip = document.getElementById('add-c-vip').checked ? 1 : 0;
            const pagesRaw = document.getElementById('add-c-pages').value.trim();

            if (!manhwaId || !title) {
                alert("شناسه مانهوا و عنوان چپتر الزامی است.");
                return;
            }

            const pagesAr = pagesRaw.split('\n').map(p => p.trim()).filter(p => p.length > 0);

            fetch('api.php?action=add_chapter', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    manhwa_id: parseInt(manhwaId),
                    chapter_number: parseFloat(num),
                    title: title,
                    is_vip: isVip,
                    pages: pagesAr
                })
            })
            .then(res => res.json())
            .then(data => {
                alert(data.message);
                if (data.status === "success" && currentDetailManhwaId === parseInt(manhwaId)) {
                    loadManhwaDetail(currentDetailManhwaId);
                }
            });
        }
    </script>
</body>
</html>
