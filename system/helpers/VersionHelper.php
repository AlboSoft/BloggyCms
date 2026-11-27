<?php

class VersionHelper {

    private static $versionData = null;

    private static function loadVersionData() {
        if (self::$versionData !== null) {
            return;
        }

        $versionFile = BASE_PATH . '/system/config/version.ini';

        if (file_exists($versionFile)) {
            $data = parse_ini_file($versionFile, true);
            if ($data !== false) {
                self::$versionData = $data;
                return;
            }
        }

        self::$versionData = [
            'version' => [
                'major' => 1,
                'minor' => 0,
                'patch' => 0,
                'suffix' => '',
                'build' => 0,
                'date' => date('Y-m-d'),
                'name' => defined('LANG_HELPER_VERSION_DEFAULT_NAME') ? LANG_HELPER_VERSION_DEFAULT_NAME : 'BloggyCMS'
            ]
        ];
    }

    public static function getVersion() {
        self::loadVersionData();
        $v = self::$versionData['version'];
        $version = $v['major'] . '.' . $v['minor'] . '.' . $v['patch'];
        if (!empty($v['suffix'])) {
            $version .= '-' . $v['suffix'];
        }
        return $version;
    }

    public static function getBuild() {
        self::loadVersionData();
        return (int)(self::$versionData['version']['build'] ?? 0);
    }

    public static function getVersionName() {
        self::loadVersionData();
        return self::$versionData['version']['name'] ?? '';
    }

    public static function getVersionDate() {
        self::loadVersionData();
        return self::$versionData['version']['date'] ?? '';
    }

    /**
    * Реальная проверка обновлений ядра через GitHub Releases API (или custom update_url из version.ini)
    * @param bool|null $force Принудительно обновить кеш
    * @return array
    */
    public static function checkUpdates(?bool $force = null): array {
        self::loadVersionData();
        $currentVersion = self::getVersion();
        $currentBuild = self::getBuild();

        if ($force === null) {
            $force = !empty($_GET['force']);
        }

        $cacheDir = defined('CACHE_DIR') ? CACHE_DIR : (BASE_PATH . '/cache');
        $cacheFile = rtrim($cacheDir, '/\\') . '/core_update_check.json';

        if (!$force && is_file($cacheFile) && (time() - filemtime($cacheFile)) < 600) {
            $cached = json_decode((string)@file_get_contents($cacheFile), true);
            if (is_array($cached) && ($cached['current_version'] ?? '') === $currentVersion) {
                return $cached;
            }
        }

        $repo = self::$versionData['updates']['repository'] ?? 'AlboSoft/BloggyOfficial';
        $customUrl = self::$versionData['updates']['check_url'] ?? '';
        $apiUrl = $customUrl !== ''
            ? $customUrl
            : ('https://api.github.com/repos/' . trim($repo, '/') . '/releases/latest');

        $remote = self::fetchJson($apiUrl);
        $result = [
            'has_update' => false,
            'current_version' => $currentVersion,
            'latest_version' => $currentVersion,
            'changelog' => '',
            'download_url' => '',
            'checked_at' => date('Y-m-d H:i:s'),
            'message' => defined('LANG_HELPER_VERSION_NO_UPDATES') ? LANG_HELPER_VERSION_NO_UPDATES : 'Up to date'
        ];

        if (is_array($remote) && !empty($remote['tag_name'])) {
            $latestRaw = ltrim(trim((string)$remote['tag_name']), 'vV');
            $hasUpdate = self::isNewerVersion($latestRaw, $currentVersion, (int)($remote['build'] ?? 0), $currentBuild);
            $result['has_update'] = $hasUpdate;
            $result['latest_version'] = $latestRaw !== '' ? $latestRaw : $currentVersion;
            $result['changelog'] = (string)($remote['body'] ?? '');
            $result['download_url'] = (string)($remote['html_url'] ?? ($remote['zipball_url'] ?? ''));
            if ($hasUpdate) {
                $result['message'] = defined('LANG_TEMPLATE_UPDATES_CHECK_UPDATE_AVAILABLE_TITLE')
                    ? LANG_TEMPLATE_UPDATES_CHECK_UPDATE_AVAILABLE_TITLE
                    : ('New version available: ' . $latestRaw);
            }
        } else {
            $rawIniUrl = 'https://raw.githubusercontent.com/' . trim($repo, '/') . '/main/system/config/version.ini';
            $rawIni = self::fetchRaw($rawIniUrl);
            if ($rawIni !== null) {
                $parsed = @parse_ini_string($rawIni, true);
                if (is_array($parsed) && isset($parsed['version']['major'])) {
                    $rv = $parsed['version'];
                    $latestVer = $rv['major'] . '.' . ($rv['minor'] ?? 0) . '.' . ($rv['patch'] ?? 0);
                    if (!empty($rv['suffix'])) {
                        $latestVer .= '-' . $rv['suffix'];
                    }
                    $remoteBuild = (int)($rv['build'] ?? 0);
                    $hasUpdate = self::isNewerVersion($latestVer, $currentVersion, $remoteBuild, $currentBuild);
                    $result['has_update'] = $hasUpdate;
                    $result['latest_version'] = $latestVer;
                    $result['download_url'] = 'https://github.com/' . trim($repo, '/') . '/releases';
                    if ($hasUpdate) {
                        $result['message'] = defined('LANG_TEMPLATE_UPDATES_CHECK_UPDATE_AVAILABLE_TITLE')
                            ? LANG_TEMPLATE_UPDATES_CHECK_UPDATE_AVAILABLE_TITLE
                            : ('New version available: ' . $latestVer);
                    }
                }
            }
        }

        if (is_dir($cacheDir) || @mkdir($cacheDir, 0755, true)) {
            @file_put_contents($cacheFile, json_encode($result, JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        return $result;
    }

    /**
    * Сравнение семантических версий (включая суффиксы RC/beta и номер сборки)
    */
    public static function isNewerVersion(string $candidate, string $current, int $candidateBuild = 0, int $currentBuild = 0): bool {
        $normCandidate = strtolower(str_replace([' ', '_'], '-', trim($candidate)));
        $normCurrent = strtolower(str_replace([' ', '_'], '-', trim($current)));
        if (version_compare($normCandidate, $normCurrent, '>')) {
            return true;
        }
        if (version_compare($normCandidate, $normCurrent, '==') && $candidateBuild > 0 && $candidateBuild > $currentBuild) {
            return true;
        }
        return false;
    }

    public static function fetchJson(string $url, int $timeout = 5): ?array {
        $raw = self::fetchRaw($url, $timeout, ['Accept: application/vnd.github+json']);
        if ($raw === null) {
            return null;
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : null;
    }

    public static function fetchRaw(string $url, int $timeout = 5, array $extraHeaders = []): ?string {
        if (!preg_match('#^https://#i', $url)) {
            return null;
        }
        $headers = array_merge([
            'User-Agent: BloggyCMS/' . self::getVersion()
        ], $extraHeaders);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_SSL_VERIFYPEER => true,
            ]);
            $body = curl_exec($ch);
            $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if (is_string($body) && $code >= 200 && $code < 300) {
                return $body;
            }
            return null;
        }

        $ctx = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => implode("\r\n", $headers) . "\r\n",
                'timeout' => $timeout,
                'ignore_errors' => true,
            ]
        ]);
        $body = @file_get_contents($url, false, $ctx);
        return is_string($body) && $body !== '' ? $body : null;
    }
}