<?php
/**
* Template Name: Список постов
*/

$templatePath = TEMPLATES_PATH . '/' . (function_exists('get_current_template') ? get_current_template() : DEFAULT_TEMPLATE);
$dbInstance = Database::getInstance();
$hasCatSidebarBlock = (bool)$dbInstance->fetch("SELECT id FROM html_blocks WHERE slug = ?", ['categories-sidebar']);
$hasTagSidebarBlock = (bool)$dbInstance->fetch("SELECT id FROM html_blocks WHERE slug = ?", ['tags-sidebar']);
?>
<div class="tg-posts-page">
    <div class="tg-container">
        <div class="tg-two-columns">
            <div class="tg-posts-main">
                <div class="tg-posts-card">
                    <div class="tg-page-header">
                        <h1 class="tg-page-title"><?php echo LANG_TEMPLATE_POSTS_LIST_TITLE; ?></h1>
                        <p class="tg-page-subtitle"><?php echo LANG_TEMPLATE_POSTS_LIST_SUBTITLE; ?></p>
                    </div>

                    <?php if (!empty($posts)) { ?>
                        <div class="tg-posts-list"
                             data-base-url="<?php echo BASE_URL; ?>"
                             data-logged-in="<?php echo isset($_SESSION['user_id']) ? '1' : '0'; ?>">
                            <?php foreach ($posts as $post) {
                                include $templatePath . '/front/posts/_card.php';
                            } ?>
                        </div>

                        <?php
                        $paginationBase = BASE_URL . '/posts';
                        include $templatePath . '/front/posts/_pagination.php';
                        ?>
                    <?php } else { ?>
                        <div class="tg-empty-state">
                            <?php echo bloggy_icon('bs', 'file-text', '48', '#cbd5e0'); ?>
                            <p><?php echo LANG_TEMPLATE_POSTS_LIST_EMPTY_TEXT; ?></p>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="tg-posts-sidebar">
                <div class="tg-sidebar-card tg-mb-4">
                    <div class="tg-sidebar-widget">
                        <?php
                        if ($hasCatSidebarBlock) {
                            render_html_block('categories-sidebar');
                        } else {
                            echo get_html_block_type_manager($dbInstance)->renderBlockFront('CategoriesListBlock', [
                                'title' => 'Рубрики блога',
                                'description' => 'Выберите интересующую тему',
                                'show_empty' => 1,
                                'show_post_count' => 1,
                                'show_icon' => 1,
                                'order_by' => 'id ASC',
                                'limit' => 20,
                            ], 'categories-sidebar');
                        }
                        ?>
                    </div>
                </div>

                <div class="tg-sidebar-card">
                    <div class="tg-sidebar-widget">
                        <?php
                        if ($hasTagSidebarBlock) {
                            render_html_block('tags-sidebar');
                        } else {
                            echo get_html_block_type_manager($dbInstance)->renderBlockFront('TagsBlock', [
                                'title' => 'Теги',
                                'description' => 'Быстрая навигация по темам',
                                'min_posts' => 0,
                                'show_post_count' => 1,
                                'show_icon' => 1,
                                'order_by' => 'name ASC',
                                'limit' => 20,
                            ], 'tags-sidebar');
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php echo add_frontend_js('/templates/default/front/assets/js/post-list.js'); ?>