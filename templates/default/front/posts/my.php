<?php

$statusFilter = $statusFilter ?? 'all';
$counts = $counts ?? ['all' => 0, 'draft' => 0, 'pending' => 0, 'published' => 0, 'rejected' => 0];
$canCreate = !empty($canCreate);
$canEditOwn = !empty($canEditOwn);
$canDeleteOwn = !empty($canDeleteOwn);
$csrfToken = $csrfToken ?? '';

$statusMeta = [
    'published' => ['class' => 'is-published', 'label' => LANG_TEMPLATE_POSTS_MY_STATUS_PUBLISHED],
    'draft' => ['class' => 'is-draft', 'label' => LANG_TEMPLATE_POSTS_MY_STATUS_DRAFT],
    'pending' => ['class' => 'is-pending', 'label' => LANG_TEMPLATE_POSTS_MY_STATUS_PENDING],
    'rejected' => ['class' => 'is-rejected', 'label' => LANG_TEMPLATE_POSTS_MY_STATUS_REJECTED],
];

$filters = [
    'all' => LANG_TEMPLATE_POSTS_MY_FILTER_ALL,
    'published' => LANG_TEMPLATE_POSTS_MY_FILTER_PUBLISHED,
    'pending' => LANG_TEMPLATE_POSTS_MY_FILTER_PENDING,
    'draft' => LANG_TEMPLATE_POSTS_MY_FILTER_DRAFT,
    'rejected' => LANG_TEMPLATE_POSTS_MY_FILTER_REJECTED,
];
?>

<div class="tg-page tg-my-posts">
    <div class="tg-container">

        <div class="tg-my-posts__head">
            <div>
                <h1 class="tg-page-title"><?php echo LANG_TEMPLATE_POSTS_MY_TITLE; ?></h1>
                <p class="tg-my-posts__subtitle"><?php echo LANG_TEMPLATE_POSTS_MY_SUBTITLE; ?></p>
            </div>

            <?php if ($canCreate) { ?>
                <a href="<?php echo BASE_URL; ?>/post/create" class="tg-btn tg-btn-primary">
                    <?php echo bloggy_icon('bs', 'plus-lg', '14', 'currentColor', 'tg-mr-1'); ?>
                    <?php echo LANG_TEMPLATE_POSTS_MY_CREATE_BTN; ?>
                </a>
            <?php } ?>
        </div>

        <nav class="tg-my-posts__filters" aria-label="<?php echo LANG_TEMPLATE_POSTS_MY_FILTER_ARIA; ?>">
            <?php foreach ($filters as $key => $label) { ?>
                <a href="<?php echo BASE_URL; ?>/post/my<?php echo $key === 'all' ? '' : '?status=' . $key; ?>"
                   class="tg-my-posts__filter<?php echo $statusFilter === $key ? ' is-active' : ''; ?>">
                    <?php echo $label; ?>
                    <span class="tg-my-posts__filter-count"><?php echo (int)($counts[$key] ?? 0); ?></span>
                </a>
            <?php } ?>
        </nav>

        <?php if (empty($posts)) { ?>
            <div class="tg-card tg-my-posts__empty">
                <div class="tg-card-body">
                    <div class="tg-my-posts__empty-icon"><?php echo bloggy_icon('bs', 'file-earmark-text', '28', 'currentColor'); ?></div>
                    <h2 class="tg-my-posts__empty-title"><?php echo LANG_TEMPLATE_POSTS_MY_EMPTY_TITLE; ?></h2>
                    <p class="tg-my-posts__empty-text"><?php echo LANG_TEMPLATE_POSTS_MY_EMPTY_TEXT; ?></p>
                    <?php if ($canCreate) { ?>
                        <a href="<?php echo BASE_URL; ?>/post/create" class="tg-btn tg-btn-primary">
                            <?php echo LANG_TEMPLATE_POSTS_MY_CREATE_BTN; ?>
                        </a>
                    <?php } ?>
                </div>
            </div>
        <?php } else { ?>
            <ul class="tg-my-posts__list" role="list">
                <?php foreach ($posts as $post) {
                    $status = $post['status'] ?? 'draft';
                    $meta = $statusMeta[$status] ?? $statusMeta['draft'];
                    $cover = !empty($post['featured_image']) ? BASE_URL . '/uploads/images/' . html($post['featured_image']) : '';
                    $isPublic = $status === 'published';
                ?>
                    <li class="tg-my-post-card">
                        <?php if ($cover !== '') { ?>
                            <div class="tg-my-post-card__cover">
                                <img src="<?php echo $cover; ?>" alt="" loading="lazy">
                            </div>
                        <?php } ?>

                        <div class="tg-my-post-card__body">
                            <div class="tg-my-post-card__top">
                                <span class="tg-my-post-card__status <?php echo $meta['class']; ?>"><?php echo $meta['label']; ?></span>
                                <?php if (!empty($post['category_name'])) { ?>
                                    <span class="tg-my-post-card__category"><?php echo html($post['category_name']); ?></span>
                                <?php } ?>
                            </div>

                            <h2 class="tg-my-post-card__title">
                                <?php if ($isPublic) { ?>
                                    <a href="<?php echo BASE_URL; ?>/post/<?php echo html($post['slug']); ?>"><?php echo html($post['title']); ?></a>
                                <?php } else { ?>
                                    <?php echo html($post['title']); ?>
                                <?php } ?>
                            </h2>

                            <?php if (!empty($post['short_description'])) { ?>
                                <p class="tg-my-post-card__desc"><?php echo html(truncate_text(strip_tags($post['short_description']), 160)); ?></p>
                            <?php } ?>

                            <?php if ($status === 'rejected' && !empty($post['moderation_reason'])) { ?>
                                <div class="tg-my-post-card__reason">
                                    <span class="tg-my-post-card__reason-label"><?php echo LANG_TEMPLATE_POSTS_MY_REJECT_REASON; ?></span>
                                    <?php echo nl2br(html($post['moderation_reason'])); ?>
                                </div>
                            <?php } ?>

                            <div class="tg-my-post-card__meta">
                                <span><?php echo date('d.m.Y H:i', strtotime($post['updated_at'] ?: $post['created_at'])); ?></span>
                                <?php if ($isPublic) { ?>
                                    <span><?php echo bloggy_icon('bs', 'eye', '12', 'currentColor', 'tg-mr-1'); ?><?php echo (int)($post['views'] ?? 0); ?></span>
                                    <span><?php echo bloggy_icon('bs', 'heart', '12', 'currentColor', 'tg-mr-1'); ?><?php echo (int)($post['likes_count'] ?? 0); ?></span>
                                <?php } ?>
                            </div>

                            <div class="tg-my-post-card__actions">
                                <?php if ($isPublic) { ?>
                                    <a href="<?php echo BASE_URL; ?>/post/<?php echo html($post['slug']); ?>"
                                       class="tg-my-post-card__action" target="_blank" rel="noopener">
                                        <?php echo bloggy_icon('bs', 'box-arrow-up-right', '13', 'currentColor', 'tg-mr-1'); ?>
                                        <?php echo LANG_TEMPLATE_POSTS_MY_ACTION_VIEW; ?>
                                    </a>
                                <?php } ?>

                                <?php if ($canEditOwn) { ?>
                                    <a href="<?php echo BASE_URL; ?>/post/edit/<?php echo (int)$post['id']; ?>" class="tg-my-post-card__action">
                                        <?php echo bloggy_icon('bs', 'pencil', '13', 'currentColor', 'tg-mr-1'); ?>
                                        <?php echo LANG_TEMPLATE_POSTS_MY_ACTION_EDIT; ?>
                                    </a>
                                <?php } ?>

                                <?php if ($canDeleteOwn) { ?>
                                    <form method="post" action="<?php echo BASE_URL; ?>/post/delete/<?php echo (int)$post['id']; ?>"
                                          class="d-inline"
                                          onsubmit="return confirm('<?php echo html(LANG_TEMPLATE_POSTS_MY_DELETE_CONFIRM); ?>');">
                                        <input type="hidden" name="csrf_token" value="<?php echo html($csrfToken); ?>">
                                        <button type="submit" class="tg-my-post-card__action tg-my-post-card__action--danger">
                                            <?php echo bloggy_icon('bs', 'trash', '13', 'currentColor', 'tg-mr-1'); ?>
                                            <?php echo LANG_TEMPLATE_POSTS_MY_ACTION_DELETE; ?>
                                        </button>
                                    </form>
                                <?php } ?>
                            </div>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        <?php } ?>

    </div>
</div>
