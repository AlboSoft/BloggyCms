<?php

namespace posts\actions;

/**
* Действие загрузки главного изображения (обложки) для поста
* @package posts\actions
*/
class UploadFeaturedImage extends PostAction {
    
    /**
    * Метод выполнения загрузки главного изображения
    * @return void
    */
    public function execute() {

        header('Content-Type: application/json');
        
        try {

            if (!isset($_FILES['featured_image']) || $_FILES['featured_image']['error'] !== UPLOAD_ERR_OK) {
                throw new \Exception(LANG_ACTION_POSTS_UPLOADFEATUREDIMAGE_UPLOAD_ERROR);
            }

            $file = $_FILES['featured_image'];
            
            if ($file['size'] > 5 * 1024 * 1024) {
                throw new \Exception(LANG_ACTION_POSTS_UPLOADFEATUREDIMAGE_FILE_TOO_LARGE);
            }
            $safeExt = \FileUpload::verifyImageAndGetExtension($file['tmp_name']);
            if ($safeExt === null) {
                throw new \Exception(LANG_ACTION_POSTS_UPLOADFEATUREDIMAGE_INVALID_TYPE);
            }

            $uploadDir = UPLOADS_PATH . '/images/';
            $fileName = \FileUpload::uploadImage($file, $uploadDir, 5120);

            echo json_encode([
                'success' => true,
                'url' => BASE_URL . '/uploads/images/' . $fileName,
                'path' => $fileName,
                'message' => LANG_ACTION_POSTS_UPLOADFEATUREDIMAGE_SUCCESS
            ]);

        } catch (\Exception $e) {
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
        }
        exit;
    }
}