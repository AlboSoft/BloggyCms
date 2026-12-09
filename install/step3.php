<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/helpers.php';
install_require_entrypoint();
install_enforce_lock();

$current_lang = $_SESSION['install_lang'] ?? 'ru';

$lang = [
    'ru' => [
        'title' => 'Администратор',
        'subtitle' => 'Создайте учетную запись администратора',
        'blog_settings' => 'Настройки блога',
        'site_name' => 'Название блога',
        'site_name_hint' => 'Как будет называться ваш блог',
        'site_url' => 'URL блога',
        'site_url_hint' => 'Определяется автоматически по адресу, по которому открыт установщик',
        'admin_data' => 'Данные администратора',
        'username' => 'Имя пользователя',
        'username_hint' => 'Минимум 3 символа',
        'email' => 'Email',
        'email_hint' => 'Для восстановления пароля',
        'password' => 'Пароль',
        'password_confirm' => 'Подтверждение',
        'password_confirm_hint' => 'Введите пароль еще раз',
        'password_very_weak' => 'Очень слабый',
        'password_weak' => 'Слабый',
        'password_good' => 'Хороший',
        'password_strong' => 'Надёжный',
        'password_strength_hint' => 'Используйте 12+ символов, цифры и спецсимволы',
        'generate_password' => 'Создать случайный пароль',
        'important' => 'Важно',
        'save_credentials' => 'Сохраните данные администратора в надёжном месте',
        'back' => 'Назад',
        'install' => 'Установить',
        'error' => 'Ошибка',
        'language_settings' => 'Языковые настройки',
        'admin_language' => 'Язык панели управления',
        'site_language' => 'Язык сайта',
        'admin_language_hint' => 'Язык интерфейса административной панели',
        'site_language_hint' => 'Основной язык контента сайта'
    ],
    'en' => [
        'title' => 'Administrator',
        'subtitle' => 'Create an administrator account',
        'blog_settings' => 'Blog Settings',
        'site_name' => 'Site Name',
        'site_name_hint' => 'What will your blog be called',
        'site_url' => 'Site URL',
        'site_url_hint' => 'Detected automatically from the address the installer is opened at',
        'admin_data' => 'Administrator Data',
        'username' => 'Username',
        'username_hint' => 'Minimum 3 characters',
        'email' => 'Email',
        'email_hint' => 'For password recovery',
        'password' => 'Password',
        'password_confirm' => 'Confirm Password',
        'password_confirm_hint' => 'Enter the password again',
        'password_very_weak' => 'Very weak',
        'password_weak' => 'Weak',
        'password_good' => 'Good',
        'password_strong' => 'Strong',
        'password_strength_hint' => 'Use 12+ characters, digits and special symbols',
        'generate_password' => 'Generate a random password',
        'important' => 'Important',
        'save_credentials' => 'Save your administrator credentials in a safe place',
        'back' => 'Back',
        'install' => 'Install',
        'error' => 'Error',
        'language_settings' => 'Language Settings',
        'admin_language' => 'Admin Panel Language',
        'site_language' => 'Site Language',
        'admin_language_hint' => 'Administrative panel interface language',
        'site_language_hint' => 'Main site content language'
    ]
];

$t = $lang[$current_lang];

$availableLocales = [];
$languagesPath = __DIR__ . '/../system/languages';

if (is_dir($languagesPath)) {
    $dirs = scandir($languagesPath);
    foreach ($dirs as $dir) {
        if ($dir === '.' || $dir === '..') continue;
        if (!is_dir($languagesPath . '/' . $dir)) continue;

        $langFile = $languagesPath . '/' . $dir . '/core/Language.php';
        $langName = $dir;

        if (file_exists($langFile)) {
            $langData = include $langFile;
            if (is_array($langData)) {
                if (isset($langData['native_name'])) {
                    $langName = $langData['native_name'];
                } elseif (isset($langData['name'])) {
                    $langName = $langData['name'];
                }
            }
        }

        $availableLocales[$dir] = $langName;
    }
}

if (empty($availableLocales)) {
    $availableLocales['ru_RU'] = 'Русский';
    $availableLocales['en_En'] = 'English';
}

if (!isset($_SESSION['db_connected']) || !$_SESSION['db_connected']) {
    $_SESSION['install_step'] = 2;
    header('Location: index.php');
    exit;
}

function importDemoSql(PDO $pdo, string $prefix): void {
    $demoFile = __DIR__ . '/demo.sql';
    if (!file_exists($demoFile)) {
        $isRu = ($_SESSION['install_lang'] ?? 'ru') === 'ru';
        throw new Exception($isRu ? "Файл demo.sql не найден" : "File demo.sql not found");
    }

    $sql = file_get_contents($demoFile);
    $sql = str_replace('{#}', $prefix, $sql);
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);

    $currentDateTime = date('Y-m-d H:i:s');
    $currentDate = date('Y-m-d');

    $sql = preg_replace_callback(
        "/(\d{4}-\d{2}-\d{2}) (\d{2}:\d{2}:\d{2})/",
        function($matches) use ($currentDateTime) {
            return $currentDateTime;
        },
        $sql
    );

    $sql = preg_replace_callback(
        "/(\d{4}-\d{2}-\d{2})(?![:\d])/",
        function($matches) use ($currentDate) {
            return $currentDate;
        },
        $sql
    );

    $queries = [];
    $buf = '';
    $inQuote = false;
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($ch === "'") {
            $bs = 0;
            while ($i - 1 - $bs >= 0 && $sql[$i - 1 - $bs] === '\\') {
                $bs++;
            }
            if ($bs % 2 === 0) {
                $inQuote = !$inQuote;
            }
            $buf .= $ch;
        } elseif ($ch === ';' && !$inQuote) {
            $trimmed = trim($buf);
            if ($trimmed !== '') {
                $queries[] = $trimmed;
            }
            $buf = '';
        } else {
            $buf .= $ch;
        }
    }
    if (trim($buf) !== '') {
        $queries[] = trim($buf);
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");

    foreach ($queries as $query) {
        if (!empty($query)) {
            try {
                $pdo->exec($query);
            } catch (PDOException $e) {
                $msg = $e->getMessage();
                if (strpos($msg, 'Duplicate') === false &&
                    strpos($msg, 'already exists') === false &&
                    strpos($msg, 'constraint fails') === false) {
                    throw new Exception("Demo SQL Error: " . $msg);
                }
            }
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
}

function updateSiteSettings(PDO $pdo, string $prefix, array $siteConfig): void {
    $generalSettings = [
        'site_name' => $siteConfig['site_name'],
        'date_format' => 'd.m.Y',
        'time_format' => 'H:i',
        'site_author' => $siteConfig['admin_username'],
        'contact_email' => $siteConfig['admin_email'],
        'site_tagline' => ($siteConfig['site_language'] === 'ru_RU' ? 'Мой блог' : 'My Blog'),
        'site_description' => ($siteConfig['site_language'] === 'ru_RU' ? 'Современный блог на BloggyCMS' : 'Modern blog powered by BloggyCMS'),
        'meta_keywords' => ($siteConfig['site_language'] === 'ru_RU' ? 'блог, cms, php, программирование' : 'blog, cms, php, programming'),
        'enable_sitemap' => '1',
        'enable_robots_txt' => '1',
        'maintenance_message' => ($siteConfig['site_language'] === 'ru_RU' ? 'Сайт временно недоступен. Ведутся технические работы.' : 'Site is temporarily unavailable due to scheduled maintenance.'),
        'admin_language' => $siteConfig['admin_language'],
        'site_language' => $siteConfig['site_language'],
        'allow_user_language_switch' => 1
    ];
    $generalJson = json_encode($generalSettings, JSON_UNESCAPED_UNICODE);

    $stmt = $pdo->prepare("SELECT id FROM `{$prefix}settings` WHERE group_key = 'general'");
    $stmt->execute();
    if ($stmt->fetch()) {
        $sql = "UPDATE `{$prefix}settings` SET settings = :settings WHERE group_key = 'general'";
    } else {
        $sql = "INSERT INTO `{$prefix}settings` (group_key, settings) VALUES ('general', :settings)";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':settings' => $generalJson]);

    $siteSettings = [
        'base_url' => rtrim($siteConfig['site_url'], '/'),
        'site_template' => 'default'
    ];
    $siteJson = json_encode($siteSettings, JSON_UNESCAPED_UNICODE);

    $stmt = $pdo->prepare("SELECT id FROM `{$prefix}settings` WHERE group_key = 'site'");
    $stmt->execute();
    if ($stmt->fetch()) {
        $sql = "UPDATE `{$prefix}settings` SET settings = :settings WHERE group_key = 'site'";
    } else {
        $sql = "INSERT INTO `{$prefix}settings` (group_key, settings) VALUES ('site', :settings)";
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':settings' => $siteJson]);

    try {
        $stmt = $pdo->prepare("SELECT id, settings FROM `{$prefix}html_blocks` WHERE slug = 'header' LIMIT 1");
        $stmt->execute();
        $header = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($header && !empty($header['settings'])) {
            $settings = json_decode($header['settings'], true);
            if (is_array($settings)) {
                $settings['site_name'] = $siteConfig['site_name'];
                $newSettings = json_encode($settings, JSON_UNESCAPED_UNICODE);
                $stmt = $pdo->prepare("UPDATE `{$prefix}html_blocks` SET settings = :settings WHERE id = :id");
                $stmt->execute([':settings' => $newSettings, ':id' => $header['id']]);
            }
        }

        $stmt = $pdo->prepare("SELECT id, settings FROM `{$prefix}html_blocks` WHERE slug = 'footer' LIMIT 1");
        $stmt->execute();
        $footer = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($footer && !empty($footer['settings'])) {
            $settings = json_decode($footer['settings'], true);
            if (is_array($settings)) {
                $settings['site_name'] = $siteConfig['site_name'];
                $newSettings = json_encode($settings, JSON_UNESCAPED_UNICODE);
                $stmt = $pdo->prepare("UPDATE `{$prefix}html_blocks` SET settings = :settings WHERE id = :id");
                $stmt->execute([':settings' => $newSettings, ':id' => $footer['id']]);
            }
        }
    } catch (PDOException $e) {
        error_log('HTML blocks update failed: ' . $e->getMessage());
    }
}

$errors = [];
$siteConfig = [
    'site_name' => ($current_lang === 'ru' ? 'Мой блог' : 'My Blog'),
    'site_url' => '',
    'admin_email' => '',
    'admin_username' => 'admin',
    'admin_password' => '',
    'admin_password_confirm' => '',
    'admin_language' => 'ru_RU',
    'site_language' => 'ru_RU'
];
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://';
$installBasePath = str_replace('\\', '/', (string)dirname(dirname($_SERVER['PHP_SELF'] ?? '')));
$installBasePath = rtrim($installBasePath, '/');
if ($installBasePath === '.' || $installBasePath === '/') {
    $installBasePath = '';
}
$detectedSiteUrl = rtrim($protocol . ($_SERVER['HTTP_HOST'] ?? '') . $installBasePath, '/\\');

$siteConfig['site_url'] = $detectedSiteUrl;
if (isset($_SESSION['site_config'])) $siteConfig = array_merge($siteConfig, $_SESSION['site_config']);
$siteConfig['site_url'] = $detectedSiteUrl;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!install_verify_csrf()) {
        $errors[] = $current_lang == 'ru' ? 'Недействительный токен безопасности' : 'Invalid security token';
    }
    $siteConfig = array_merge($siteConfig, [
        'site_name' => trim($_POST['site_name']),
        'site_url' => $detectedSiteUrl,
        'admin_email' => trim($_POST['admin_email']),
        'admin_username' => trim($_POST['admin_username']),
        'admin_password' => $_POST['admin_password'],
        'admin_password_confirm' => $_POST['admin_password_confirm'],
        'admin_language' => $_POST['admin_language'] ?? 'ru_RU',
        'site_language' => $_POST['site_language'] ?? 'ru_RU'
    ]);
    $_SESSION['site_config'] = $siteConfig;

    if (empty($siteConfig['site_name'])) $errors[] = $t['site_name'] . ' - ' . ($current_lang == 'ru' ? 'обязательное поле' : 'required field');
    if (empty($siteConfig['admin_email']) || !filter_var($siteConfig['admin_email'], FILTER_VALIDATE_EMAIL)) $errors[] = $t['email'] . ' - ' . ($current_lang == 'ru' ? 'некорректный email' : 'invalid email');
    if (empty($siteConfig['admin_username']) || !preg_match('/^[a-zA-Z0-9_-]{3,32}$/', $siteConfig['admin_username'])) $errors[] = $t['username'] . ' - ' . ($current_lang == 'ru' ? '3–32 символа (латинские буквы, цифры, _ или -)' : '3–32 characters (letters, digits, _ or -)');
    if (!isset($availableLocales[$siteConfig['admin_language']])) $siteConfig['admin_language'] = 'ru_RU';
    if (!isset($availableLocales[$siteConfig['site_language']])) $siteConfig['site_language'] = 'ru_RU';
    if (empty($siteConfig['admin_password'])) $errors[] = $t['password'] . ' - ' . ($current_lang == 'ru' ? 'обязательное поле' : 'required field');
    elseif (strlen($siteConfig['admin_password']) < 6) $errors[] = $t['password'] . ' - ' . ($current_lang == 'ru' ? 'минимум 6 символов' : 'minimum 6 characters');
    elseif ($siteConfig['admin_password'] !== $siteConfig['admin_password_confirm']) $errors[] = $t['password'] . ' - ' . ($current_lang == 'ru' ? 'пароли не совпадают' : 'passwords do not match');

    if (empty($errors)) {
        try {
            $db = $_SESSION['db_config'] ?? [];
            $prefix = (string)($db['prefix'] ?? '');
            if ($prefix !== '' && !preg_match('/^[a-zA-Z0-9_]{1,16}$/', $prefix)) {
                throw new Exception($current_lang == 'ru' ? 'Недопустимый префикс таблиц' : 'Invalid table prefix');
            }
            if (empty($db['name']) || !preg_match('/^[a-zA-Z0-9_$]{1,64}$/', (string)$db['name'])) {
                throw new Exception($current_lang == 'ru' ? 'Недопустимое имя базы данных' : 'Invalid database name');
            }
            $portInt = (int)($db['port'] ?? 3306);
            $dsn = "mysql:host={$db['host']};port={$portInt};dbname={$db['name']};charset=utf8mb4";
            $pdo = new PDO($dsn, $db['user'], $db['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 30]);

            $sql = file_get_contents(__DIR__ . '/install.sql');
            $sql = preg_replace('/^--.*$/m', '', $sql);
            $sql = preg_replace('/\/\*.*?\*\//s', '', $sql);
            $sql = str_replace('{#}', $prefix, $sql);
            $queries = [];
    $buf = '';
    $inQuote = false;
    $len = strlen($sql);
    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        if ($ch === "'") {
            $bs = 0;
            while ($i - 1 - $bs >= 0 && $sql[$i - 1 - $bs] === '\\') {
                $bs++;
            }
            if ($bs % 2 === 0) {
                $inQuote = !$inQuote;
            }
            $buf .= $ch;
        } elseif ($ch === ';' && !$inQuote) {
            $trimmed = trim($buf);
            if ($trimmed !== '') {
                $queries[] = $trimmed;
            }
            $buf = '';
        } else {
            $buf .= $ch;
        }
    }
    if (trim($buf) !== '') {
        $queries[] = trim($buf);
    }

            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
            $critical = [];
            foreach ($queries as $query) {
                if (!empty($query)) {
                    try { $pdo->exec($query); } catch (PDOException $e) {
                        $msg = $e->getMessage();
                        if (strpos($msg,'already exists')===false && strpos($msg,'Duplicate')===false) {
                            $critical[] = "SQL Error: " . $msg;
                        }
                    }
                }
            }
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 1");
            if (!empty($critical)) throw new Exception(implode("<br>", $critical));

            if (!empty($db['install_demo'])) {
                importDemoSql($pdo, $db['prefix']);
            }

            updateSiteSettings($pdo, $db['prefix'], $siteConfig);

            $hashedPassword = password_hash($siteConfig['admin_password'], PASSWORD_DEFAULT);
            $usersTable = $prefix . 'users';
            $pdo->query("SELECT 1 FROM `{$usersTable}` LIMIT 1");
            $stmt = $pdo->prepare("SELECT id FROM `{$usersTable}` WHERE username = ? OR email = ?");
            $stmt->execute([$siteConfig['admin_username'], $siteConfig['admin_email']]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing && !empty($db['install_demo'])) {
                $stmt = $pdo->prepare("UPDATE `{$usersTable}` SET password = ?, email = ?, is_admin = 1 WHERE id = ?");
                $stmt->execute([$hashedPassword, $siteConfig['admin_email'], $existing['id']]);
                $userId = $existing['id'];
            } elseif (!$existing) {
                $stmt = $pdo->prepare("INSERT INTO `{$usersTable}` (username, password, email, is_admin, status, created_at) VALUES (?, ?, ?, 1, 'active', NOW())");
                $stmt->execute([$siteConfig['admin_username'], $hashedPassword, $siteConfig['admin_email']]);
                $userId = $pdo->lastInsertId();
            } else {
                throw new Exception($current_lang == 'ru' ? 'Пользователь уже существует в базе данных' : 'Administrator user already exists in database');
            }

            $configDir = dirname(__DIR__) . '/system/config';
            if (!file_exists($configDir)) mkdir($configDir, 0755, true);
            if (!is_writable($configDir)) {
                throw new Exception($current_lang == 'ru' ? 'Директория system/config недоступна для записи' : 'Directory system/config is not writable');
            }
            if (file_exists($configDir . '/install.lock')) {
                throw new Exception($current_lang == 'ru' ? 'Система уже установлена' : 'System is already installed');
            }

            $dbContent = "<?php\n"
                . "define('DB_HOST', " . var_export((string)$db['host'], true) . ");\n"
                . "define('DB_NAME', " . var_export((string)$db['name'], true) . ");\n"
                . "define('DB_USER', " . var_export((string)$db['user'], true) . ");\n"
                . "define('DB_PASS', " . var_export((string)$db['pass'], true) . ");\n"
                . "define('DB_PREFIX', " . var_export($prefix, true) . ");\n"
                . "define('DB_CHARSET', 'utf8mb4');\n"
                . "define('DB_COLLATE', 'utf8mb4_unicode_ci');\n";
            file_put_contents($configDir . '/database.php', $dbContent, LOCK_EX);

            $cleanSiteUrl = rtrim((string)$siteConfig['site_url'], '/');
            $configContent = "<?php\n"
                . "define('BASE_PATH', dirname(dirname(__DIR__)));\n"
                . "define('SYSTEM_PATH', BASE_PATH . '/system');\n"
                . "define('TEMPLATES_PATH', BASE_PATH . '/templates');\n"
                . "define('UPLOADS_PATH', BASE_PATH . '/uploads');\n"
                . "define('BASE_URL', " . var_export($cleanSiteUrl, true) . ");\n"
                . "define('ADMIN_URL', BASE_URL . '/admin');\n"
                . "define('DEFAULT_TEMPLATE', 'default');\n"
                . "define('USER_ONLINE_INTERVAL', 300);\n"
                . "define('CACHE_DIR', BASE_PATH . '/cache');\n"
                . "define('ADDONS_TEMP_DIR', UPLOADS_PATH . '/temp_addon/');\n"
                . "define('LANGUAGES_PATH', BASE_PATH . '/system/languages');\n"
                . "if (!is_dir(CACHE_DIR)) @mkdir(CACHE_DIR, 0755, true);\n";
            file_put_contents($configDir . '/config.php', $configContent, LOCK_EX);
            file_put_contents($configDir . '/install.lock', date('Y-m-d H:i:s') . "\n", LOCK_EX);
            unset($_SESSION['install_in_progress'], $_SESSION['user_id'], $_SESSION['username'], $_SESSION['is_admin'], $_SESSION['user_avatar']);

            $_SESSION['install_step'] = 4;
            $_SESSION['install_complete'] = true;
            header('Location: index.php');
            exit;
        } catch (Exception $e) {
            $errors[] = ($current_lang == 'ru' ? 'Ошибка установки' : 'Installation error') . ": " . $e->getMessage();
        }
    }
}
?>

<h2><?php echo icon('bs', 'person-badge', '24', 'var(--accent)', '', 'style="margin-right: 8px;"'); ?> <?php echo $t['title']; ?></h2>
<p class="step-subtitle"><?php echo $t['subtitle']; ?></p>

<?php if (!empty($errors)) { ?>
    <div class="alert alert-error"><?php echo icon('bs', 'exclamation-circle', '20'); ?><div><strong><?php echo $t['error']; ?></strong><ul style="margin-top:8px;margin-left:20px"><?php foreach($errors as $e) { ?><li><?php echo htmlspecialchars($e); ?></li><?php } ?></ul></div></div>
<?php } ?>

<form method="post" class="needs-validation" novalidate>
    <?php echo install_csrf_field(); ?>
    <h3><?php echo icon('bs', 'globe2', '16'); ?> <?php echo $t['blog_settings']; ?></h3>
    <div class="form-row">
        <div class="form-group">
            <label class="form-label"><?php echo $t['site_name']; ?> <span class="required">*</span></label>
            <input type="text" name="site_name" class="form-input" value="<?php echo htmlspecialchars($siteConfig['site_name']); ?>" required placeholder="<?php echo $current_lang === 'ru' ? 'Мой блог' : 'My Blog'; ?>">
            <div class="form-hint"><?php echo icon('bs', 'info-circle', '14'); ?> <?php echo $t['site_name_hint']; ?></div>
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo $t['site_url']; ?> <span class="required">*</span></label>
            <input type="url" name="site_url" id="site_url" class="form-input" value="<?php echo htmlspecialchars($siteConfig['site_url']); ?>" readonly aria-readonly="true" title="<?php echo htmlspecialchars($t['site_url_hint']); ?>">
            <div class="form-hint"><?php echo icon('bs', 'info-circle', '14'); ?> <?php echo $t['site_url_hint']; ?></div>
        </div>
    </div>

    <h3 style="margin-top: 30px;"><?php echo icon('bs', 'translate', '16'); ?> <?php echo $t['language_settings']; ?></h3>
    <div class="form-row">
        <div class="form-group">
            <label class="form-label"><?php echo $t['admin_language']; ?></label>
            <select name="admin_language" class="form-select" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface);">
                <?php foreach ($availableLocales as $code => $name) { ?>
                    <option value="<?php echo $code; ?>" <?php echo $siteConfig['admin_language'] == $code ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($name); ?>
                    </option>
                <?php } ?>
            </select>
            <div class="form-hint"><?php echo icon('bs', 'info-circle', '14'); ?> <?php echo $t['admin_language_hint']; ?></div>
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo $t['site_language']; ?></label>
            <select name="site_language" class="form-select" style="width: 100%; padding: 10px; border-radius: 8px; border: 1px solid var(--border); background: var(--surface);">
                <?php foreach ($availableLocales as $code => $name) { ?>
                    <option value="<?php echo $code; ?>" <?php echo $siteConfig['site_language'] == $code ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($name); ?>
                    </option>
                <?php } ?>
            </select>
            <div class="form-hint"><?php echo icon('bs', 'info-circle', '14'); ?> <?php echo $t['site_language_hint']; ?></div>
        </div>
    </div>

    <h3 style="margin-top: 30px;"><?php echo icon('bs', 'person-lock', '16'); ?> <?php echo $t['admin_data']; ?></h3>
    <div class="form-row">
        <div class="form-group">
            <label class="form-label"><?php echo $t['username']; ?> <span class="required">*</span></label>
            <input type="text" name="admin_username" class="form-input" value="<?php echo htmlspecialchars($siteConfig['admin_username']); ?>" required minlength="3">
            <div class="form-hint"><?php echo icon('bs', 'info-circle', '14'); ?> <?php echo $t['username_hint']; ?></div>
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo $t['email']; ?> <span class="required">*</span></label>
            <input type="email" name="admin_email" class="form-input" value="<?php echo htmlspecialchars($siteConfig['admin_email']); ?>" required>
            <div class="form-hint"><?php echo icon('bs', 'info-circle', '14'); ?> <?php echo $t['email_hint']; ?></div>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label class="form-label"><?php echo $t['password']; ?> <span class="required">*</span></label>
            <div class="password-wrapper password-wrapper--with-generator">
                <input type="password" name="admin_password" id="admin_password"
                       class="form-input" required minlength="6">
                <button type="button" class="password-generate"
                        onclick="generatePassword()"
                        title="<?php echo $t['generate_password']; ?>"
                        aria-label="<?php echo $t['generate_password']; ?>">
                    <?php echo icon('solid', 'dice', '16'); ?>
                </button>
                <button type="button" class="password-toggle" title="<?php echo $t['password']; ?>">
                    <?php echo icon('bs', 'eye', '16'); ?>
                </button>
            </div>
            <div class="password-strength" id="password-strength" data-level="0"
                 data-labels="<?php echo htmlspecialchars(json_encode([
                    '1' => $t['password_very_weak'],
                    '2' => $t['password_weak'],
                    '3' => $t['password_good'],
                    '4' => $t['password_strong'],
                 ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>">
                <div class="strength-meter" aria-hidden="true">
                    <span class="strength-segment"></span>
                    <span class="strength-segment"></span>
                    <span class="strength-segment"></span>
                    <span class="strength-segment"></span>
                </div>
                <div class="strength-text" role="status" aria-live="polite">
                    <span class="strength-text__label"></span>
                    <span class="strength-text__hint"><?php echo $t['password_strength_hint']; ?></span>
                </div>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label"><?php echo $t['password_confirm']; ?> <span class="required">*</span></label>
            <div class="password-wrapper">
                <input type="password" name="admin_password_confirm" id="admin_password_confirm"
                       class="form-input" required>
                <button type="button" class="password-toggle" title="<?php echo $t['password_confirm']; ?>">
                    <?php echo icon('bs', 'eye', '16'); ?>
                </button>
            </div>
            <div class="form-hint"><?php echo $t['password_confirm_hint']; ?></div>
        </div>
    </div>

    <div class="alert alert-info" style="margin-top:24px">
        <?php echo icon('bs', 'shield-check', '16'); ?>
        <div><strong><?php echo $t['important']; ?>:</strong> <?php echo $t['save_credentials']; ?></div>
    </div>

    <div class="mt-4 flex-between">
        <a href="?back=2" class="btn btn-outline"><?php echo icon('bs', 'arrow-left', '16'); ?> <?php echo $t['back']; ?></a>
        <div class="flex">
            <button type="submit" class="btn btn-primary" id="install-btn">
                <?php echo $t['install']; ?> <?php echo icon('bs', 'check-lg', '16'); ?>
            </button>
        </div>
    </div>
</form>

<script>
    document.querySelectorAll('.password-toggle').forEach(btn => btn.addEventListener('click', function() {
        const wrapper = this.closest('.password-wrapper');
        const input = wrapper ? wrapper.querySelector('input') : null;
        const icon = this.querySelector('svg use');

        if (!input) return;

        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';

        if (icon) {
            const href = icon.getAttribute('href') || '../templates/default/admin/icons/bs.svg#eye';
            const iconPath = href.split('#')[0];
            icon.setAttribute('href', iconPath + '#' + (isHidden ? 'eye-slash' : 'eye'));
        }
    }));

    document.querySelector('form').addEventListener('submit', function(e) {
        const p1 = document.getElementById('admin_password').value;
        const p2 = document.getElementById('admin_password_confirm').value;
        if (p1 !== p2) {
            e.preventDefault();
            showNotification('<?php echo $t['password_confirm']; ?> - ' + ('<?php echo $current_lang; ?>' === 'ru' ? 'пароли не совпадают' : 'passwords do not match'), 'error');
            return;
        }
        if (p1.length < 6) {
            e.preventDefault();
            showNotification('<?php echo $t['password']; ?> - ' + ('<?php echo $current_lang; ?>' === 'ru' ? 'минимум 6 символов' : 'minimum 6 characters'), 'error');
            return;
        }
        const btn = document.getElementById('install-btn');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner"></span> <?php echo $t['install']; ?>...';
    });
</script>