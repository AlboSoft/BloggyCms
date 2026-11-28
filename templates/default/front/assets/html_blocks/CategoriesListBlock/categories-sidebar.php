<?php
/**
* Компактный список категорий для сайдбара
*/

if (function_exists('front_css')) {
    front_css('templates/default/front/assets/html_blocks/CategoriesListBlock/css/sidebar.css');
}

$showPostCount = !isset($settings['show_post_count']) || !empty($settings['show_post_count']);
$showIcon = !isset($settings['show_icon']) || !empty($settings['show_icon']);
$accentColor = $settings['accent_color'] ?? '#2563eb';
$title = $settings['title'] ?? 'Категории';
$categories = $this->categories ?? [];
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="tg-sidebar-categories">
    <?php if (!empty($title)) { ?>
        <div class="tg-sidebar-categories-header">
            <h3 class="tg-sidebar-categories-title">
                <?php if ($showIcon) { ?>
                    <span class="tg-sidebar-categories-title-icon">
                        <?php echo function_exists('bloggy_icon') ? bloggy_icon('bs', 'folder2-open', '18', $accentColor, '') : ''; ?>
                    </span>
                <?php } ?>
                <?php echo html(strip_tags($title)); ?>
            </h3>
            <?php if (!empty($settings['description'])) { ?>
                <p class="tg-sidebar-categories-description"><?php echo html($settings['description']); ?></p>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (!empty($categories)) { ?>
        <div class="tg-sidebar-categories-list">
            <?php foreach ($categories as $category) { ?>
                <a href="<?php echo $baseUrl; ?>/category/<?php echo html($category['slug']); ?>" class="tg-sidebar-category-item">
                    <span class="tg-sidebar-category-left">
                        <span class="tg-sidebar-category-icon">
                            <?php echo function_exists('bloggy_icon') ? bloggy_icon('bs', 'folder', '16', 'currentColor', '') : ''; ?>
                        </span>
                        <span class="tg-sidebar-category-name"><?php echo html($category['name']); ?></span>
                    </span>
                    <?php if ($showPostCount) { ?>
                        <span class="tg-sidebar-category-count"><?php echo (int)($category['posts_count'] ?? 0); ?></span>
                    <?php } ?>
                </a>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="tg-sidebar-categories-empty">
            Категории пока не созданы
        </div>
    <?php } ?>
</div>
