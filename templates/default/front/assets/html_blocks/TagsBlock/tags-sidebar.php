<?php
/**
* Компактное облако тегов для сайдбара
*/

if (function_exists('front_css')) {
    front_css('templates/default/front/assets/html_blocks/TagsBlock/css/compact.css');
}

$showPostCount = !empty($settings['show_post_count']);
$showIcon = !isset($settings['show_icon']) || !empty($settings['show_icon']);
$accentColor = $settings['accent_color'] ?? '#2563eb';
$tags = $this->tags ?? [];
$baseUrl = defined('BASE_URL') ? rtrim(BASE_URL, '/') : '';
?>

<div class="tg-sidebar-tags">
    <?php if (!empty($settings['title'])) { ?>
        <div class="tg-sidebar-tags-header">
            <h3 class="tg-sidebar-tags-title">
                <?php if ($showIcon) { ?>
                    <span class="tg-sidebar-tags-title-icon">
                        <?php echo function_exists('bloggy_icon') ? bloggy_icon('bs', 'tags', '18', $accentColor, '') : ''; ?>
                    </span>
                <?php } ?>
                <?php echo html(strip_tags($settings['title'])); ?>
            </h3>
            <?php if (!empty($settings['description'])) { ?>
                <p class="tg-sidebar-tags-description"><?php echo html($settings['description']); ?></p>
            <?php } ?>
        </div>
    <?php } ?>

    <?php if (!empty($tags)) { ?>
        <div class="tg-sidebar-tags-list">
            <?php foreach ($tags as $tag) { ?>
                <a href="<?php echo $baseUrl; ?>/tag/<?php echo html($tag['slug']); ?>" class="tg-sidebar-tag">
                    <span class="tg-sidebar-tag-hash">#</span>
                    <span class="tg-sidebar-tag-name"><?php echo html($tag['name']); ?></span>
                    <?php if ($showPostCount && ($tag['posts_count'] ?? 0) > 0) { ?>
                        <span class="tg-sidebar-tag-count"><?php echo (int)($tag['posts_count'] ?? 0); ?></span>
                    <?php } ?>
                </a>
            <?php } ?>
        </div>
    <?php } else { ?>
        <div class="tg-sidebar-tags-empty">
            <p class="mb-0">Теги не найдены</p>
        </div>
    <?php } ?>
</div>