<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('ROOT_PATH', __DIR__);

set_error_handler(function($errno, $errstr, $errfile, $errline) {
    if (($errno === E_WARNING || $errno === E_NOTICE) && 
        (strpos($errstr, 'Undefined constant') !== false || 
         strpos($errstr, 'Use of undefined constant') !== false)) {
        error_log("[LANG WARNING] $errstr in $errfile on line $errline");
        return true;
    }
    return false;
}, E_ALL);

if (!file_exists(ROOT_PATH . '/system/config/config.php') || 
    !file_exists(ROOT_PATH . '/system/config/database.php')) {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    header('Location: ' . ($scriptDir !== '' ? $scriptDir : '') . '/install/');
    exit;
}

require_once ROOT_PATH . '/system/config/database.php';
require_once ROOT_PATH . '/system/config/config.php';

$requiredConstants = [
    'BASE_PATH', 'SYSTEM_PATH', 'DB_HOST', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_PREFIX'
];
foreach ($requiredConstants as $const) {
    if (!defined($const)) {
        die("Критическая ошибка: Не определена константа {$const}");
    }
}

if (!defined('ADMIN_URL')) {
    define('ADMIN_URL', BASE_URL . '/admin');
}
if (!defined('USER_ONLINE_INTERVAL')) {
    define('USER_ONLINE_INTERVAL', 300);
}
if (!defined('CACHE_DIR')) {
    define('CACHE_DIR', BASE_PATH . '/cache');
    if (!is_dir(CACHE_DIR)) {
        @mkdir(CACHE_DIR, 0755, true);
    }
}

$requiredDirs = [
    BASE_PATH . '/cache',
    BASE_PATH . '/uploads',
    BASE_PATH . '/system/logs'
];
foreach ($requiredDirs as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
}

$earlyCoreClasses = [
    'Event',
    'Database'
];

foreach ($earlyCoreClasses as $className) {
    $filePath = SYSTEM_PATH . '/core/' . $className . '.php';
    if (file_exists($filePath)) {
        require_once $filePath;
    } else {
        die("Критическая ошибка: Не найден файл {$filePath}");
    }
}

try {
    $db = Database::getInstance();
} catch (Throwable $e) {
    die("Ошибка подключения к базе данных: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}

spl_autoload_register(function ($class) {
    static $classMap = null;
    static $helperSubdirs = null;
    static $modulePaths = null;
    static $modelMap = null;

    if ($class === 'AchievementTriggers') {
        $file = ROOT_PATH . '/system/controllers/users/AchievementTriggers.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }

    if ($classMap === null) {
        $classMap = [];
        $helperSubdirs = [];
        $modulePaths = [];
        $modelMap = [];

        $helpersDir = ROOT_PATH . '/system/helpers';
        if (is_dir($helpersDir)) {
            foreach (glob($helpersDir . '/*', GLOB_ONLYDIR) as $subdir) {
                $helperSubdirs[] = $subdir;
            }
            foreach (glob($helpersDir . '/*.php') as $file) {
                $name = basename($file, '.php');
                $classMap[$name] = $file;
            }
        }

        $controllersDir = ROOT_PATH . '/system/controllers';
        if (is_dir($controllersDir)) {
            foreach (glob($controllersDir . '/*', GLOB_ONLYDIR) as $moduleDir) {
                $moduleName = basename($moduleDir);
                $modulePaths[] = $moduleDir;

                foreach (glob($moduleDir . '/*.php') as $file) {
                    $name = basename($file, '.php');
                    $classMap[$name] = $file;
                }
                foreach (glob($moduleDir . '/models/*.php') as $file) {
                    $name = basename($file, '.php');
                    $classMap[$name] = $file;
                }
                foreach (glob($moduleDir . '/actions/*.php') as $file) {
                    $name = basename($file, '.php');
                    $classMap[$name] = $file;
                }
            }
        }

        $coreDir = ROOT_PATH . '/system/core';
        if (is_dir($coreDir)) {
            foreach (glob($coreDir . '/*.php') as $file) {
                $name = basename($file, '.php');
                $classMap[$name] = $file;
            }
        }

        $systemDir = ROOT_PATH . '/system';
        foreach (glob($systemDir . '/*.php') as $file) {
            $name = basename($file, '.php');
            $classMap[$name] = $file;
        }

        $fieldsDir = ROOT_PATH . '/system/fields';
        if (is_dir($fieldsDir)) {
            foreach (glob($fieldsDir . '/*.php') as $file) {
                $name = basename($file, '.php');
                $classMap[$name] = $file;
            }
        }

        $htmlBlocksDir = ROOT_PATH . '/system/html_blocks';
        if (is_dir($htmlBlocksDir)) {
            foreach (glob($htmlBlocksDir . '/*.php') as $file) {
                $name = basename($file, '.php');
                $classMap[$name] = $file;
            }
        }

        $postBlocksDir = ROOT_PATH . '/system/post_blocks';
        if (is_dir($postBlocksDir)) {
            foreach (glob($postBlocksDir . '/*.php') as $file) {
                $name = basename($file, '.php');
                $classMap[$name] = $file;
            }
        }

        $modelMap = [
            'Post' => 'posts/Model.php',
            'User' => 'users/Model.php',
            'Category' => 'categories/Model.php',
            'Comment' => 'comments/Model.php',
            'Page' => 'pages/Model.php',
            'Tag' => 'tags/Tag.php',
            'Field' => 'fields/Model.php',
            'Setting' => 'settings/Model.php',
            'Auth' => 'auth/Model.php',
        ];
    }

    if (isset($classMap[$class])) {
        require_once $classMap[$class];
        return;
    }

    if (preg_match('/(.+?)Model$/', $class, $matches)) {
        $baseName = $matches[1];
        $classNameWithoutModel = str_replace('Model', '', $class);

        if (isset($modelMap[$baseName])) {
            $file = ROOT_PATH . '/system/controllers/' . $modelMap[$baseName];
            if (file_exists($file)) {
                require_once $file;
                return;
            }
        }

        $controllerDirs = glob(ROOT_PATH . '/system/controllers/*', GLOB_ONLYDIR);
        $possibleFiles = [
            $class . '.php',
            $classNameWithoutModel . 'Model.php',
            'Model.php'
        ];

        foreach ($controllerDirs as $controllerDir) {
            foreach ($possibleFiles as $fileName) {
                $fullPath = $controllerDir . '/' . $fileName;
                if (file_exists($fullPath)) {
                    require_once $fullPath;
                    if (class_exists($class)) {
                        return;
                    }
                }

                $modelSubdirPath = $controllerDir . '/models/' . $fileName;
                if (file_exists($modelSubdirPath)) {
                    require_once $modelSubdirPath;
                    if (class_exists($class)) {
                        return;
                    }
                }
            }
        }

        $modelName = strtolower($baseName);
        $modelDir = ROOT_PATH . '/system/controllers/' . $modelName;

        if (is_dir($modelDir)) {
            foreach ($possibleFiles as $fileName) {
                $modelFile = $modelDir . '/' . $fileName;
                if (file_exists($modelFile)) {
                    require_once $modelFile;
                    if (class_exists($class)) {
                        return;
                    }
                }

                $modelSubdirFile = $modelDir . '/models/' . $fileName;
                if (file_exists($modelSubdirFile)) {
                    require_once $modelSubdirFile;
                    if (class_exists($class)) {
                        return;
                    }
                }
            }
        }
    }

    $classPath = str_replace('\\', '/', $class);
    $basePaths = array_merge([
        ROOT_PATH . '/system/controllers',
        ROOT_PATH . '/system',
        ROOT_PATH . '/system/core',
    ], $helperSubdirs, $modulePaths, [
        ROOT_PATH . '/system/fields',
        ROOT_PATH . '/system/html_blocks',
        ROOT_PATH . '/system/post_blocks'
    ]);

    $possibleFiles = [
        $classPath . '.php',
        $class . '.php',
        basename($classPath) . '.php',
    ];

    foreach ($basePaths as $basePath) {
        foreach ($possibleFiles as $file) {
            $fullPath = $basePath . '/' . $file;
            if (file_exists($fullPath)) {
                require_once $fullPath;
                return;
            }
        }
    }
});

require_once SYSTEM_PATH . '/helpers/Shortcodes.php';
require_once SYSTEM_PATH . '/helpers/FragmentHelper.php';

if (class_exists('FragmentHelper') && class_exists('ShortcodeRegistry')) {
    FragmentHelper::registerShortcodes();
}

function resolveBloggyLocale($candidate): ?string {
    $clean = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$candidate);
    if ($clean === '') {
        return null;
    }
    $languagesRoot = SYSTEM_PATH . '/languages';
    if (is_dir($languagesRoot . '/' . $clean)) {
        return $clean;
    }
    foreach (array_diff(@scandir($languagesRoot) ?: [], ['.', '..']) as $dir) {
        if (strcasecmp($dir, $clean) === 0 && is_dir($languagesRoot . '/' . $dir)) {
            return $dir;
        }
    }
    return null;
}

$currentLocale = 'ru_RU';
$reqPathForLang = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePathForLang = rtrim((string)(parse_url(defined('BASE_URL') ? BASE_URL : '', PHP_URL_PATH) ?? ''), '/');
if ($basePathForLang !== '' && ($reqPathForLang === $basePathForLang || strpos($reqPathForLang, $basePathForLang . '/') === 0)) {
    $reqPathForLang = substr($reqPathForLang, strlen($basePathForLang)) ?: '/';
}
$isAdminPathForLang = ($reqPathForLang === '/admin' || strpos($reqPathForLang, '/admin/') === 0);

try {
    $settingsModel = new SettingsModel($db);
    $generalSettings = $settingsModel->get('general');
} catch (Throwable $e) {
    $generalSettings = [];
}

if ($isAdminPathForLang) {
    $resolved = resolveBloggyLocale($_SESSION['admin_language'] ?? ($generalSettings['admin_language'] ?? ''));
    if ($resolved !== null) {
        $currentLocale = $resolved;
    }
} else {
    $resolved = resolveBloggyLocale($_SESSION['user_language'] ?? ($generalSettings['site_language'] ?? ''));
    if ($resolved !== null) {
        $currentLocale = $resolved;
    }
}
define('ADMIN_LANGUAGE', resolveBloggyLocale($_SESSION['admin_language'] ?? ($generalSettings['admin_language'] ?? 'ru_RU')) ?? 'ru_RU');

$loadedLanguageFiles = [];
$loadedLanguageConstants = [];

function loadLanguageFiles($dir, &$loadedFiles, &$loadedConstants = []) {
    if (!is_dir($dir)) {
        return;
    }
    
    $items = scandir($dir);
    
    $manifestFiles = [];
    $languageFiles = [];
    $subdirs = [];
    
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        
        $fullPath = $dir . '/' . $item;
        
        if (is_dir($fullPath)) {
            $subdirs[] = $fullPath;
        } elseif ($item === 'manifest.php') {
            $manifestFiles[] = $fullPath;
        } elseif (pathinfo($item, PATHINFO_EXTENSION) === 'php') {
            $languageFiles[] = $fullPath;
        }
    }
    
    foreach ($manifestFiles as $manifestFile) {
        $realPath = realpath($manifestFile);
        if ($realPath) {
            $relativePath = str_replace(BASE_PATH . '/', '', $realPath);
            if (!in_array($relativePath, $loadedFiles)) {
                $loadedFiles[] = $relativePath;
                try {
                    require_once $realPath;
                } catch (Throwable $e) {
                    error_log("[LANG ERROR] Failed to load language file: $realPath - " . $e->getMessage());
                }
            }
        }
    }
    
    foreach ($languageFiles as $langFile) {
        $realPath = realpath($langFile);
        if ($realPath) {
            $relativePath = str_replace(BASE_PATH . '/', '', $realPath);
            if (!in_array($relativePath, $loadedFiles)) {
                $loadedFiles[] = $relativePath;
                try {
                    require_once $realPath;
                } catch (Throwable $e) {
                    error_log("[LANG ERROR] Failed to load language file: $realPath - " . $e->getMessage());
                }
            }
        }
    }
    
    foreach ($subdirs as $subdir) {
        loadLanguageFiles($subdir, $loadedFiles, $loadedConstants);
    }
}

$languagePath = SYSTEM_PATH . '/languages/' . $currentLocale;

if (is_dir($languagePath)) {
    loadLanguageFiles($languagePath, $loadedLanguageFiles, $loadedLanguageConstants);
} else {
    $fallbackPath = SYSTEM_PATH . '/languages/ru_RU';
    if (is_dir($fallbackPath)) {
        loadLanguageFiles($fallbackPath, $loadedLanguageFiles, $loadedLanguageConstants);
    }
}

define('CURRENT_LOCALE', $currentLocale);

$templatesLanguageRoot = ROOT_PATH . '/templates';
if (is_dir($templatesLanguageRoot)) {
    foreach (scandir($templatesLanguageRoot) as $themeDirectory) {
        if ($themeDirectory === '.' || $themeDirectory === '..') {
            continue;
        }

        $themePath = realpath($templatesLanguageRoot . '/' . $themeDirectory);
        if ($themePath === false || !is_dir($themePath)) {
            continue;
        }

        $themeLanguagePath = $themePath . '/languages/' . $currentLocale;
        if (is_dir($themeLanguagePath)) {
            loadLanguageFiles($themeLanguagePath, $loadedLanguageFiles, $loadedLanguageConstants);
        }
    }
}

require_once SYSTEM_PATH . '/helpers/ConstantHelper.php';
try {
    ConstantHelper::ensureAllConstants(ROOT_PATH, CACHE_DIR);
} catch (Throwable $e) {}

$coreClasses = [
    'Middleware',
    'AdminAuthMiddleware',
    'RouteManager',
    'Controller',
    'Router',
    'App',
    'AdminForm'
];

foreach ($coreClasses as $className) {
    $filePath = SYSTEM_PATH . '/core/' . $className . '.php';
    if (file_exists($filePath)) {
        require_once $filePath;
    } else {
        die("Критическая ошибка: Не найден файл {$filePath}");
    }
}

function loadAllHelpers($dir) {
    if (!is_dir($dir)) return;
    
    $files = scandir($dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        
        $fullPath = $dir . '/' . $file;
        
        if (is_dir($fullPath)) {
            loadAllHelpers($fullPath);
        } elseif (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
            if ($file === 'Shortcodes.php' || $file === 'FragmentHelper.php') {
                continue;
            }
            require_once $fullPath;
        }
    }
}

$helpersPath = ROOT_PATH . '/system/helpers';
if (is_dir($helpersPath)) {
    loadAllHelpers($helpersPath);
}

define('CONTROLLERS_PATH', ROOT_PATH . '/system/controllers');
$permissionsFiles = glob(CONTROLLERS_PATH . '/*/permissions.php');
foreach ($permissionsFiles as $file) {
    if (file_exists($file) && is_readable($file)) {
        require_once $file;
    }
}

if (isset($_SESSION['user_id'])) {
    if (file_exists(SYSTEM_PATH . '/core/UserActivityManager.php')) {
        require_once SYSTEM_PATH . '/core/UserActivityManager.php';
        if (class_exists('UserActivityManager')) {
            $activityManager = UserActivityManager::getInstance($db);
            if ($activityManager) {
                $activityManager->touch($_SESSION['user_id']);
            }
        }
    }
}

if (class_exists('AssetManager')) {
    AssetManager::getInstance()->clear();
}

try {
    if (class_exists('DatabaseRegistry')) {
        DatabaseRegistry::init($db);
    }
    
    $app = new App();
    $app->run();
    
} catch (Throwable $e) {
    error_log('[BloggyCMS Fatal] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (defined('DEBUG') && DEBUG === true) {
        echo '<h1>Error</h1>';
        echo '<p>' . htmlspecialchars($e->getMessage()) . '</p>';
        echo '<pre>' . htmlspecialchars($e->getTraceAsString()) . '</pre>';
    } else {
        header("HTTP/1.0 500 Internal Server Error");
        if (file_exists(ROOT_PATH . '/templates/' . DEFAULT_TEMPLATE . '/500.php')) {
            require ROOT_PATH . '/templates/' . DEFAULT_TEMPLATE . '/500.php';
        } else {
            echo '<h1>500 Internal Server Error</h1>';
        }
    }
}