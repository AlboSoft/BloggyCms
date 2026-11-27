<?php

/**
* Класс для безопасной загрузки и управления отдельными файлами
* @package Core
*/
class FileUpload {

    /**
    * Строгое соответствие проверенного серверного MIME-типа каноническому расширению
    */
    private const MIME_TO_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/x-icon' => 'ico',
        'image/vnd.microsoft.icon' => 'ico',
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'video/mp4' => 'mp4',
        'application/pdf' => 'pdf',
        'application/zip' => 'zip',
        'application/x-zip-compressed' => 'zip',
    ];

    /**
    * Какие расширения соответствуют каким допустимым серверным MIME
    */
    private const EXT_TO_MIMES = [
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png' => ['image/png'],
        'gif' => ['image/gif'],
        'webp' => ['image/webp'],
        'ico' => ['image/x-icon', 'image/vnd.microsoft.icon', 'image/png'],
        'mp3' => ['audio/mpeg', 'audio/mp3'],
        'mp4' => ['video/mp4'],
        'pdf' => ['application/pdf'],
        'zip' => ['application/zip', 'application/x-zip-compressed'],
    ];

    /**
    * Запрещённые исполняемые расширения
    */
    private const FORBIDDEN_EXTENSIONS = [
        'php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps',
        'cgi', 'pl', 'py', 'sh', 'bash', 'shtml', 'htaccess', 'htpasswd',
        'asp', 'aspx', 'jsp', 'exe', 'bat', 'cmd', 'svg', 'html', 'htm', 'js'
    ];

    /**
    * Определяет реальный MIME-тип файла по его содержимому через finfo
    */
    public static function detectMimeType(string $tmpPath): string {
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return '';
        }
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $tmpPath);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return strtolower(trim($mime));
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = @mime_content_type($tmpPath);
            if (is_string($mime) && $mime !== '') {
                return strtolower(trim($mime));
            }
        }
        return '';
    }

    /**
    * Проверяет, что временный файл действительно является корректным растровым изображением,
    * и возвращает безопасное расширение (jpg/png/gif/webp/ico), вычисленное по содержимому, а не имени файла.
    */
    public static function verifyImageAndGetExtension(string $tmpPath, array $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']): ?string {
        $mime = self::detectMimeType($tmpPath);
        if ($mime === '' || !in_array($mime, $allowedMimes, true)) {
            return null;
        }
        $imgInfo = @getimagesize($tmpPath);
        if ($imgInfo === false || empty($imgInfo[0]) || empty($imgInfo[1])) {
            return null;
        }
        return self::MIME_TO_EXT[$mime] ?? null;
    }

    /**
    * Безопасная загрузка изображения: проверка размера, реального MIME и структуры изображения,
    * генерация имени без точек из клиентского расширения.
    */
    public static function uploadImage(
        array $file,
        string $uploadDir,
        int $maxSizeKb = 5120,
        array $allowedMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
        string $prefix = ''
    ): string {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $errMsg = defined('LANG_HELPER_FILEUPLOAD_UPLOAD_ERROR')
                ? sprintf(LANG_HELPER_FILEUPLOAD_UPLOAD_ERROR, self::getUploadError($file['error'] ?? -1))
                : 'File upload error';
            throw new Exception($errMsg);
        }

        if (($file['size'] ?? 0) > $maxSizeKb * 1024) {
            $errMsg = defined('LANG_HELPER_FILEUPLOAD_FILE_TOO_LARGE')
                ? sprintf(LANG_HELPER_FILEUPLOAD_FILE_TOO_LARGE, $maxSizeKb)
                : 'File too large';
            throw new Exception($errMsg);
        }

        $safeExt = self::verifyImageAndGetExtension($file['tmp_name'] ?? '', $allowedMimes);
        if ($safeExt === null) {
            $errMsg = defined('LANG_HELPER_FILEUPLOAD_INVALID_TYPE')
                ? sprintf(LANG_HELPER_FILEUPLOAD_INVALID_TYPE, 'jpg, png, gif, webp')
                : 'Invalid image type';
            throw new Exception($errMsg);
        }

        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new Exception(defined('LANG_HELPER_FILEUPLOAD_SAVE_ERROR') ? LANG_HELPER_FILEUPLOAD_SAVE_ERROR : 'Cannot create upload directory');
        }

        $stem = self::sanitizeStem(pathinfo($file['name'] ?? '', PATHINFO_FILENAME));
        $prefixPart = $prefix !== '' ? self::sanitizeStem($prefix) . '_' : '';
        $fileName = $prefixPart . bin2hex(random_bytes(8)) . ($stem !== '' ? '_' . $stem : '') . '.' . $safeExt;
        $targetPath = rtrim($uploadDir, '/\\') . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new Exception(defined('LANG_HELPER_FILEUPLOAD_SAVE_ERROR') ? LANG_HELPER_FILEUPLOAD_SAVE_ERROR : 'Failed to save uploaded file');
        }

        return $fileName;
    }

    /**
    * Загружает файл в указанную директорию и возвращает имя файла
    * @param array $file Данные файла из $_FILES
    * @param string $uploadDir Директория для загрузки
    * @param array $allowedTypes Разрешенные расширения (например ['jpg', 'png'])
    * @param int $maxSize Максимальный размер в КБ (по умолчанию 2048 = 2MB)
    * @return string Имя загруженного файла
    * @throws Exception При ошибках загрузки или валидации
    */
    public static function upload($file, $uploadDir, $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'], $maxSize = 2048) {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new Exception(sprintf(LANG_HELPER_FILEUPLOAD_UPLOAD_ERROR, self::getUploadError($file['error'] ?? -1)));
        }

        if (($file['size'] ?? 0) > $maxSize * 1024) {
            throw new Exception(sprintf(LANG_HELPER_FILEUPLOAD_FILE_TOO_LARGE, $maxSize));
        }

        if (empty($allowedTypes)) {
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        }
        $normalizedAllowed = array_values(array_diff(
            array_map('strtolower', $allowedTypes),
            self::FORBIDDEN_EXTENSIONS
        ));
        if (empty($normalizedAllowed)) {
            throw new Exception(sprintf(LANG_HELPER_FILEUPLOAD_INVALID_TYPE, implode(', ', $allowedTypes)));
        }

        $allowedMimes = [];
        foreach ($normalizedAllowed as $ext) {
            if (isset(self::EXT_TO_MIMES[$ext])) {
                foreach (self::EXT_TO_MIMES[$ext] as $m) {
                    $allowedMimes[$m] = true;
                }
            }
        }

        $detectedMime = self::detectMimeType($file['tmp_name'] ?? '');
        if ($detectedMime === '' || !isset($allowedMimes[$detectedMime])) {
            throw new Exception(sprintf(LANG_HELPER_FILEUPLOAD_INVALID_TYPE, implode(', ', $normalizedAllowed)));
        }

        if (strpos($detectedMime, 'image/') === 0 && @getimagesize($file['tmp_name']) === false) {
            throw new Exception(sprintf(LANG_HELPER_FILEUPLOAD_INVALID_TYPE, implode(', ', $normalizedAllowed)));
        }

        $canonicalExt = self::MIME_TO_EXT[$detectedMime] ?? null;
        if ($canonicalExt === null || in_array($canonicalExt, self::FORBIDDEN_EXTENSIONS, true)) {
            throw new Exception(sprintf(LANG_HELPER_FILEUPLOAD_INVALID_TYPE, implode(', ', $normalizedAllowed)));
        }

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $stem = self::sanitizeStem(pathinfo($file['name'] ?? '', PATHINFO_FILENAME));
        $fileName = bin2hex(random_bytes(8)) . ($stem !== '' ? '_' . $stem : '') . '.' . $canonicalExt;
        $targetPath = rtrim($uploadDir, '/\\') . '/' . $fileName;

        if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
            throw new Exception(LANG_HELPER_FILEUPLOAD_SAVE_ERROR);
        }

        return $fileName;
    }

    /**
    * Загружает изображение для блока поста
    */
    public static function uploadBlockImage($file, $subfolder = 'blocks') {
        $subfolder = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$subfolder) ?: 'blocks';
        $uploadDir = UPLOADS_PATH . '/images/' . $subfolder;
        $allowedTypes = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $maxSize = 5120;

        $fileName = self::upload($file, $uploadDir, $allowedTypes, $maxSize);

        return $subfolder . '/' . $fileName;
    }

    public static function delete($filePath) {
        if (file_exists($filePath) && is_file($filePath)) {
            return unlink($filePath);
        }
        return false;
    }

    public static function deleteBlockImage($fileName) {
        $cleanRel = ltrim(str_replace(['..', '\\'], ['', '/'], (string)$fileName), '/');
        $filePath = UPLOADS_PATH . '/images/' . $cleanRel;
        return self::delete($filePath);
    }

    /**
    * Очищает основу имени файла
    */
    public static function sanitizeStem(string $stem): string {
        $stem = preg_replace('/[^a-zA-Z0-9_-]/', '_', $stem);
        $stem = preg_replace('/_{2,}/', '_', (string)$stem);
        return substr(trim((string)$stem, '_-'), 0, 80);
    }

    private static function getUploadError($errorCode) {
        $errors = [
            UPLOAD_ERR_INI_SIZE => LANG_HELPER_FILEUPLOAD_ERROR_INI_SIZE,
            UPLOAD_ERR_FORM_SIZE => LANG_HELPER_FILEUPLOAD_ERROR_FORM_SIZE,
            UPLOAD_ERR_PARTIAL => LANG_HELPER_FILEUPLOAD_ERROR_PARTIAL,
            UPLOAD_ERR_NO_FILE => LANG_HELPER_FILEUPLOAD_ERROR_NO_FILE,
            UPLOAD_ERR_NO_TMP_DIR => LANG_HELPER_FILEUPLOAD_ERROR_NO_TMP_DIR,
            UPLOAD_ERR_CANT_WRITE => LANG_HELPER_FILEUPLOAD_ERROR_CANT_WRITE,
            UPLOAD_ERR_EXTENSION => LANG_HELPER_FILEUPLOAD_ERROR_EXTENSION
        ];

        return $errors[$errorCode] ?? LANG_HELPER_FILEUPLOAD_ERROR_UNKNOWN;
    }

    /**
    * Проверяет, является ли файл настоящим ZIP-архивом по содержимому (MIME + сигнатура PK)
    */
    public static function isZip($filePath) {
        if (!file_exists($filePath) || !is_file($filePath)) {
            return false;
        }
        $mimeType = self::detectMimeType($filePath);
        if ($mimeType !== 'application/zip' && $mimeType !== 'application/x-zip-compressed') {
            return false;
        }
        $fh = @fopen($filePath, 'rb');
        if (!$fh) {
            return false;
        }
        $magic = fread($fh, 4);
        fclose($fh);
        return in_array($magic, ["PK\x03\x04", "PK\x05\x06", "PK\x07\x08"], true);
    }
}