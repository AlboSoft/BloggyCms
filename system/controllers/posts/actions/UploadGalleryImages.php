<?php

namespace posts\actions;

/**
* Действие множественной загрузки изображений для галереи поста
* @package posts\actions
*/
class UploadGalleryImages extends PostAction {
    
    /**
    * Метод выполнения множественной загрузки изображений
    * @return void
    */
    public function execute() {
        
        header('Content-Type: application/json');
        
        try {
            if (!isset($_FILES['gallery_images']) || empty($_FILES['gallery_images']['name'][0])) {
                throw new \Exception(LANG_ACTION_POSTS_UPLOADGALLERYIMAGES_NO_FILES);
            }

            $uploadedFiles = [];
            
            $uploadDir = UPLOADS_PATH . '/images/gallery/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

            foreach ($_FILES['gallery_images']['name'] as $index => $name) {
                if ($_FILES['gallery_images']['error'][$index] === UPLOAD_ERR_OK) {
                    $tmpName = $_FILES['gallery_images']['tmp_name'][$index];
                    $safeExt = \FileUpload::verifyImageAndGetExtension($tmpName, $allowedTypes);
                    if ($safeExt === null || ($_FILES['gallery_images']['size'][$index] ?? 0) > 5 * 1024 * 1024) {
                        continue;
                    }

                    $stem = \FileUpload::sanitizeStem(pathinfo($name, PATHINFO_FILENAME));
                    $fileName = bin2hex(random_bytes(8)) . ($stem !== '' ? '_' . $stem : '') . '.' . $safeExt;
                    $targetPath = $uploadDir . $fileName;

                    if (move_uploaded_file($tmpName, $targetPath)) {
                        $uploadedFiles[] = [
                            'url' => BASE_URL . '/uploads/images/gallery/' . $fileName,
                            'path' => $fileName,
                            'name' => $name
                        ];
                    }
                }
            }

            if (empty($uploadedFiles)) {
                throw new \Exception(LANG_ACTION_POSTS_UPLOADGALLERYIMAGES_UPLOAD_FAILED);
            }

            echo json_encode([
                'success' => true,
                'files' => $uploadedFiles,
                'message' => LANG_ACTION_POSTS_UPLOADGALLERYIMAGES_SUCCESS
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