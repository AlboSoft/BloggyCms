<?php

class ConstantHelper {

    private static $missingConstants = [];

    private static $scannedFiles = [];

    public static function get($constantName, $defaultValue = null) {
        if (defined($constantName) && !isset(self::$missingConstants[$constantName])) {
            return constant($constantName);
        }

        if (!defined($constantName)) {
            self::registerMissing($constantName);
        }

        if ($defaultValue === null) {
            return $constantName;
        }

        return $defaultValue;
    }

    public static function isDefined($constantName) {
        return defined($constantName) && !isset(self::$missingConstants[$constantName]);
    }

    public static function isMissing($constantName) {
        return isset(self::$missingConstants[$constantName]) || !defined($constantName);
    }

    public static function getMissingConstants() {
        return array_keys(self::$missingConstants);
    }

    public static function registerMissing($constantName, $context = '') {
        $constantName = trim((string)$constantName, '\\');
        if ($constantName === '') {
            return;
        }

        $shortName = $constantName;
        if (strpos($constantName, '\\') !== false) {
            $shortName = substr($constantName, strrpos($constantName, '\\') + 1);
        }

        if (!defined($shortName)) {
            @define($shortName, $shortName);
            self::$missingConstants[$shortName] = true;
            $logMsg = "[LANG MISSING] Undefined language constant: {$shortName}";
            if ($context !== '') {
                $logMsg .= " ({$context})";
            }
            error_log($logMsg);
        }

        if ($constantName !== $shortName && !defined($constantName)) {
            @define($constantName, $shortName);
        }
    }

    public static function loadConstantsFromBrokenFile($filePath) {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return 0;
        }

        $content = @file_get_contents($filePath);
        if ($content === false || $content === '') {
            return 0;
        }

        $count = 0;
        $pattern = '/define\s*\(\s*([\'"])([A-Za-z_][A-Za-z0-9_]*)\1\s*,\s*([\'"])((?:\\\\.|(?!\3).)*)\3\s*\)/s';
        if (preg_match_all($pattern, $content, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $constName = $match[2];
                $quote = $match[3];
                $rawValue = $match[4];
                if ($quote === "'") {
                    $value = str_replace(["\\'", "\\\\"], ["'", "\\"], $rawValue);
                } else {
                    $value = stripcslashes($rawValue);
                }
                if (!defined($constName)) {
                    @define($constName, $value);
                    $count++;
                }
            }
        }

        return $count;
    }

    public static function ensureFileConstants($filePath) {
        if (!$filePath || isset(self::$scannedFiles[$filePath])) {
            return;
        }
        self::$scannedFiles[$filePath] = true;

        if (!is_file($filePath) || !is_readable($filePath)) {
            return;
        }

        $content = @file_get_contents($filePath);
        if ($content === false || strpos($content, 'LANG_') === false) {
            return;
        }

        if (preg_match_all('/\b(LANG_[A-Z0-9_]+)\b/', $content, $matches)) {
            foreach (array_unique($matches[1]) as $constName) {
                if (!defined($constName)) {
                    self::registerMissing($constName, $filePath);
                }
            }
        }
    }

    public static function ensureAllConstants($rootPath = null, $cacheDir = null) {
        $rootPath = $rootPath ?: (defined('ROOT_PATH') ? ROOT_PATH : dirname(__DIR__, 2));
        $cacheDir = $cacheDir ?: (defined('CACHE_DIR') ? CACHE_DIR : $rootPath . '/cache');

        $cacheFile = rtrim($cacheDir, '/\\') . '/lang_constants_scan.cache';
        $cacheData = [];
        $cacheDirty = false;

        if (is_file($cacheFile) && is_readable($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            if ($raw !== false) {
                $decoded = @unserialize($raw, ['allowed_classes' => false]);
                if (is_array($decoded)) {
                    $cacheData = $decoded;
                }
            }
        }

        $scanDirs = [
            $rootPath . '/system',
            $rootPath . '/templates'
        ];

        $allConstants = [];

        foreach ($scanDirs as $scanDir) {
            if (!is_dir($scanDir)) {
                continue;
            }

            try {
                $iterator = new RecursiveIteratorIterator(
                    new RecursiveDirectoryIterator($scanDir, FilesystemIterator::SKIP_DOTS),
                    RecursiveIteratorIterator::SELF_FIRST
                );
            } catch (\Throwable $e) {
                continue;
            }

            try {
            foreach ($iterator as $fileInfo) {
                if (!$fileInfo->isFile() || strtolower($fileInfo->getExtension()) !== 'php') {
                    continue;
                }

                $path = $fileInfo->getPathname();
                $mtime = $fileInfo->getMTime();

                if (isset($cacheData[$path]) && isset($cacheData[$path]['mtime']) && $cacheData[$path]['mtime'] === $mtime) {
                    $fileConsts = $cacheData[$path]['consts'] ?? [];
                } else {
                    $fileConsts = [];
                    $content = @file_get_contents($path);
                    if ($content !== false && strpos($content, 'LANG_') !== false) {
                        if (preg_match_all('/\b(LANG_[A-Z0-9_]+)\b/', $content, $matches)) {
                            $fileConsts = array_values(array_unique($matches[1]));
                        }
                    }
                    $cacheData[$path] = [
                        'mtime' => $mtime,
                        'consts' => $fileConsts
                    ];
                    $cacheDirty = true;
                }

                self::$scannedFiles[$path] = true;

                foreach ($fileConsts as $constName) {
                    $allConstants[$constName] = $path;
                }
            }
            } catch (\Throwable $e) {
                continue;
            }
        }

        if ($cacheDirty && is_dir($cacheDir) && is_writable($cacheDir)) {
            @file_put_contents($cacheFile, serialize($cacheData), LOCK_EX);
        }

        foreach ($allConstants as $constName => $sourcePath) {
            if (!defined($constName)) {
                self::registerMissing($constName, $sourcePath);
            }
        }
    }

    public static function handleUndefinedConstantError($error) {
        if (!($error instanceof \Throwable)) {
            return false;
        }

        $message = $error->getMessage();
        if (!preg_match('/Undefined constant [\'"]([^\'"]+)[\'"]/i', $message, $matches)) {
            return false;
        }

        $missingConst = $matches[1];
        $file = $error->getFile();
        $line = $error->getLine();

        self::registerMissing($missingConst, "{$file}:{$line}");

        if ($file && is_file($file)) {
            unset(self::$scannedFiles[$file]);
            self::ensureFileConstants($file);
        }

        return true;
    }

    public static function getDefinedLanguageConstants() {
        $allConstants = get_defined_constants();
        $langConstants = [];

        foreach ($allConstants as $name => $value) {
            if (strpos($name, 'LANG_') === 0) {
                $langConstants[$name] = $value;
            }
        }

        return $langConstants;
    }
}

function constant_safe($constantName, $defaultValue = null) {
    return ConstantHelper::get($constantName, $defaultValue);
}
