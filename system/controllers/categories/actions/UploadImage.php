<?php

namespace categories\actions;

/**
* Действие загрузки изображения для категории
* @package categories\actions
*/
class UploadImage extends CategoryAction {

    public function execute() {
        header('Content-Type: application/json');

        if (!isset($_FILES['upload']) || $_FILES['upload']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['error' => ['message' => LANG_ACTION_CATEGORIES_UPLOADIMAGE_UPLOAD_ERROR]]);
            return;
        }

        $file = $_FILES['upload'];
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            echo json_encode(['error' => ['message' => LANG_ACTION_CATEGORIES_UPLOADIMAGE_UPLOAD_ERROR]]);
            return;
        }

        $safeExt = \FileUpload::verifyImageAndGetExtension($file['tmp_name']);
        if ($safeExt === null) {
            echo json_encode(['error' => ['message' => LANG_ACTION_CATEGORIES_UPLOADIMAGE_INVALID_TYPE]]);
            return;
        }

        $uploadDir = UPLOADS_PATH . '/images/categories/';
        try {
            $fileName = \FileUpload::uploadImage($file, $uploadDir, 5120);
            echo json_encode(['url' => BASE_URL . '/uploads/images/categories/' . $fileName]);
        } catch (\Throwable $e) {
            echo json_encode(['error' => ['message' => LANG_ACTION_CATEGORIES_UPLOADIMAGE_SAVE_ERROR]]);
        }
    }
}