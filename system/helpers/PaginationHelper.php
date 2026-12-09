<?php

class PaginationHelper {

    public static function render($currentPage, $totalItems, $perPage, $baseUrl, $options = []) {
        $totalPages = ceil($totalItems / $perPage);
        $baseUrl = self::normalizeBaseUrl($baseUrl);

        $paginationData = [
            'current_page' => (int)$currentPage,
            'total_pages' => (int)$totalPages,
            'total_items' => (int)$totalItems,
            'per_page' => (int)$perPage
        ];

        return self::renderTemplate($paginationData, $baseUrl, $options);
    }

    public static function simple($currentPage, $totalPages, $baseUrl, $options = []) {
        $baseUrl = self::normalizeBaseUrl($baseUrl);

        $paginationData = [
            'current_page' => (int)$currentPage,
            'total_pages' => (int)$totalPages
        ];

        return self::renderTemplate($paginationData, $baseUrl, $options);
    }

    private static function renderTemplate($paginationData, $baseUrl, $options = []) {
        $templatePath = self::getTemplatePath();

        if (!file_exists($templatePath)) {
            return self::generateFallbackPagination($paginationData, $baseUrl);
        }

        ob_start();
        include $templatePath;
        return ob_get_clean();
    }

    private static function getTemplatePath() {
        $template = defined('DEFAULT_TEMPLATE') ? DEFAULT_TEMPLATE : 'default';

        $possiblePaths = [
            BASE_PATH . '/templates/' . $template . '/front/assets/ui/pagination.php',
        ];

        foreach ($possiblePaths as $path) {
            if (file_exists($path)) {
                return $path;
            }
        }

        return $possiblePaths[0];
    }

    private static function generateFallbackPagination($paginationData, $baseUrl) {
        $currentPage = $paginationData['current_page'] ?? 1;
        $totalPages = $paginationData['total_pages'] ?? 1;

        if ($totalPages <= 1) {
            return '';
        }

        ob_start();
        ?>
        <div class="col-12">
            <nav class="text-center mt-5">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $currentPage <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $currentPage > 1 ? $baseUrl . ($currentPage - 1) : '#' ?>">
                            Назад
                        </a>
                    </li>
                    
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <li class="page-item <?= $i == $currentPage ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $baseUrl . $i ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <li class="page-item <?= $currentPage >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $currentPage < $totalPages ? $baseUrl . ($currentPage + 1) : '#' ?>">
                            Вперед
                        </a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php
        return ob_get_clean();
    }

    private static function normalizeBaseUrl($baseUrl) {
        $baseUrl = rtrim($baseUrl, '/');

        if (strpos($baseUrl, '?') !== false) {
            return $baseUrl . '&page=';
        } else {
            return $baseUrl . '?page=';
        }
    }
}