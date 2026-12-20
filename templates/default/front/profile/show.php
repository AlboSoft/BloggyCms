<?php

$isAdmin = $isAdmin ?? (!empty($_SESSION['is_admin']));
$profileUserIsAdmin = $profileUserIsAdmin ?? (!empty($user['is_admin']));
$fieldModel = $fieldModel ?? new FieldModel(Database::getInstance());

$hasCover = !empty($user['cover_image']);
$coverX = (int)($user['cover_x'] ?? 0);
$coverY = (int)($user['cover_y'] ?? 0);
$coverZoom = max(100, (int)($user['cover_zoom'] ?? 100));

$posts = $posts ?? [];
$bookmarks = $bookmarks ?? [];
$canCreatePost = !empty($canCreatePost);
$canEditOwnPost = !empty($canEditOwnPost);
$achievements = $achievements ?? [];
$unlockedCount = (int)($unlockedCount ?? 0);
$totalAchievementsInSystem = (int)($totalAchievementsInSystem ?? 0);
$postsCount = (int)($postsCount ?? 0);
$commentsCount = (int)($commentsCount ?? 0);
$displayName = $user['display_name'] ?? $user['username'];
?>

<div class="tg-profile">
    <div class="tg-container">

        <?php if (!empty($isProfileBanned) && !empty($is_own_profile)) { ?>
            <div class="tg-ban-alert">
                <div class="tg-ban-alert__icon">
                    <?php echo bloggy_icon('bs', 'slash-circle', '20', 'currentColor'); ?>
                </div>
                <div class="tg-ban-alert__body">
                    <div class="tg-ban-alert__title"><?php echo LANG_TEMPLATE_PROFILE_BAN_TITLE; ?></div>
                    <div class="tg-ban-alert__text">
                        <?php if (!empty($userBan['expires_at'])) { ?>
                            <?php echo sprintf(LANG_TEMPLATE_PROFILE_BAN_UNTIL, html(UserBanHelper::formatPeriod($userBan['expires_at']))); ?>
                        <?php } else { ?>
                            <?php echo LANG_TEMPLATE_PROFILE_BAN_FOREVER; ?>
                        <?php } ?>
                    </div>
                    <?php if (!empty($userBan['reason'])) { ?>
                        <div class="tg-ban-alert__reason">
                            <span class="tg-ban-alert__reason-label"><?php echo LANG_TEMPLATE_PROFILE_BAN_REASON; ?></span>
                            <?php echo nl2br(html($userBan['reason'])); ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <?php if ($hasCover) { ?>
            <div class="tg-profile-cover">
                <img src="<?php echo BASE_URL; ?>/uploads/covers/<?php echo html($user['cover_image']); ?>"
                     alt=""
                     style="--cover-x: <?php echo $coverX; ?>%; --cover-y: <?php echo $coverY; ?>%; --cover-zoom: <?php echo $coverZoom / 100; ?>;">
            </div>
        <?php } ?>

        <div class="tg-profile-header<?php echo $hasCover ? ' tg-profile-header--with-cover' : ''; ?>">
            <div class="tg-profile-avatar">
                <?php if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') { ?>
                    <img src="<?php echo BASE_URL; ?>/uploads/avatars/<?php echo html($user['avatar']); ?>"
                         alt="<?php echo html($displayName); ?>">
                <?php } else { ?>
                    <div class="tg-avatar-placeholder">
                        <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                    </div>
                <?php } ?>
                <?php if ($is_online) { ?>
                    <span class="tg-online" title="<?php echo LANG_TEMPLATE_PROFILE_ONLINE_TITLE; ?>"></span>
                <?php } ?>
            </div>

            <div class="tg-profile-info">
                <h1 class="tg-profile-name">
                    <?php echo html($displayName); ?>
                    <?php if ($showLastAchievement && !empty($last_achievement)) { ?>
                        <span class="tg-latest-achievement-badge"
                            title="<?php echo html($last_achievement['name']); ?><?php echo !empty($last_achievement['description']) ? ' - ' . html($last_achievement['description']) : ''; ?> (<?php echo $last_achievement['unlocked_formatted']; ?>)"
                            data-bs-toggle="tooltip">
                            <?php if (!empty($last_achievement['image'])) { ?>
                                <img src="<?php echo BASE_URL; ?>/uploads/achievements/<?php echo $last_achievement['image']; ?>"
                                    alt="<?php echo html($last_achievement['name']); ?>"
                                    class="tg-achievement-badge-icon">
                            <?php } else { ?>
                                <?php
                                $iconName = str_replace('bi-', '', $last_achievement['icon'] ?? 'trophy');
                                echo bloggy_icon('bs', $iconName, '14', '#ffc107', 'me-1');
                                ?>
                            <?php } ?>
                            <?php echo html($last_achievement['name']); ?>
                        </span>
                    <?php } ?>
                    <?php if (!empty($isProfileBanned)) { ?>
                        <span class="tg-ban-badge" title="<?php echo html(LANG_TEMPLATE_PROFILE_BAN_TITLE); ?>">
                            <?php echo bloggy_icon('bs', 'slash-circle', '12', 'currentColor', 'tg-mr-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_BAN_BADGE; ?>
                            <?php if (!empty($userBan['expires_at'])) { ?>
                                <span class="tg-ban-badge__period"><?php echo sprintf(LANG_TEMPLATE_PROFILE_BAN_BADGE_UNTIL, date('d.m.Y', strtotime($userBan['expires_at']))); ?></span>
                            <?php } ?>
                        </span>
                    <?php } ?>
                </h1>

                <?php
                $lastActivityFormatted = $last_activity_formatted ?? '';
                $lastActivityHuman = $last_activity_human ?? '';
                $lastActivityIso = $last_activity_iso ?? '';
                ?>
                <div class="tg-profile-meta">
                    <span class="tg-username">@<?php echo html($user['username']); ?></span>
                    <?php if ($is_online) { ?>
                        <span class="tg-last-seen tg-last-seen--online">• <?php echo LANG_TEMPLATE_PROFILE_ONLINE_TITLE; ?></span>
                    <?php } ?>
                    <?php if (!empty($lastActivityFormatted)) { ?>
                        <span class="tg-last-seen tg-last-seen--visit"<?php echo $lastActivityIso ? ' title="' . html($lastActivityIso) . '"' : ''; ?>>
                            <?php echo bloggy_icon('bs', 'clock-history', '14', 'currentColor', 'tg-mr-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_LAST_VISIT; ?>
                            <strong><?php echo html($lastActivityFormatted); ?></strong>
                            <?php if (!$is_online && !empty($lastActivityHuman) && $lastActivityHuman !== LANG_CORE_USERACTIVITY_NEVER) { ?>
                                <span class="tg-last-seen__relative">(<?php echo html($lastActivityHuman); ?>)</span>
                            <?php } ?>
                        </span>
                    <?php } elseif (!$is_online) { ?>
                        <span class="tg-last-seen">• <?php echo LANG_TEMPLATE_PROFILE_NO_ACTIVITY; ?></span>
                    <?php } ?>
                </div>

                <?php if (!empty($groups)) { ?>
                    <div class="tg-profile-groups">
                        <?php foreach ($groups as $group) { ?>
                            <span class="tg-group-badge"><?php echo html($group['name']); ?></span>
                        <?php } ?>
                    </div>
                <?php } ?>
            </div>

            <?php if ($is_own_profile) { ?>
                <div class="tg-profile-actions">
                    <?php if ($canCreatePost) { ?>
                        <a href="<?php echo BASE_URL; ?>/post/create" class="tg-profile-cta">
                            <?php echo bloggy_icon('bs', 'plus-lg', '14', 'currentColor', 'tg-mr-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_CREATE_POST_BTN; ?>
                        </a>
                    <?php } ?>
                    <a href="<?php echo BASE_URL; ?>/post/my" class="tg-edit-btn"
                       title="<?php echo html(LANG_TEMPLATE_PROFILE_MY_POSTS_BTN); ?>"
                       aria-label="<?php echo html(LANG_TEMPLATE_PROFILE_MY_POSTS_BTN); ?>">
                        <?php echo bloggy_icon('bs', 'journal-text', '16', 'currentColor'); ?>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/notifications" class="tg-edit-btn tg-notif-btn"
                       title="<?php echo html(LANG_TEMPLATE_PROFILE_NOTIFICATIONS_BTN); ?>"
                       aria-label="<?php echo html(LANG_TEMPLATE_PROFILE_NOTIFICATIONS_BTN); ?>">
                        <?php echo bloggy_icon('bs', 'bell', '16', 'currentColor'); ?>
                        <?php if (!empty($unreadNotifications)) { ?>
                            <span class="tg-notif-btn__count"><?php echo (int)$unreadNotifications > 99 ? '99+' : (int)$unreadNotifications; ?></span>
                        <?php } ?>
                    </a>
                    <a href="<?php echo BASE_URL; ?>/profile/edit" class="tg-edit-btn"
                       title="<?php echo html(LANG_TEMPLATE_PROFILE_EDIT_BTN_TITLE); ?>"
                       aria-label="<?php echo html(LANG_TEMPLATE_PROFILE_EDIT_BTN_TITLE); ?>">
                        <?php echo bloggy_icon('bs', 'gear', '16', 'currentColor'); ?>
                    </a>
                </div>
            <?php } ?>
        </div>

        <div class="tg-profile-tabs">
            <ul class="nav nav-tabs tg-profile-tabs__nav" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="profile-posts-tab" data-bs-toggle="tab"
                            data-bs-target="#profile-posts" type="button" role="tab">
                        <?php echo bloggy_icon('bs', 'file-text', '15', 'currentColor', 'tg-mr-1'); ?>
                        <?php echo LANG_TEMPLATE_PROFILE_TAB_POSTS; ?>
                        <span class="tg-profile-tabs__count"><?php echo $postsCount; ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="profile-about-tab" data-bs-toggle="tab"
                            data-bs-target="#profile-about" type="button" role="tab">
                        <?php echo bloggy_icon('bs', 'person', '15', 'currentColor', 'tg-mr-1'); ?>
                        <?php echo LANG_TEMPLATE_PROFILE_TAB_ABOUT; ?>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="profile-achievements-tab" data-bs-toggle="tab"
                            data-bs-target="#profile-achievements" type="button" role="tab">
                        <?php echo bloggy_icon('bs', 'trophy', '15', 'currentColor', 'tg-mr-1'); ?>
                        <?php echo LANG_TEMPLATE_PROFILE_TAB_ACHIEVEMENTS; ?>
                        <span class="tg-profile-tabs__count"><?php echo $unlockedCount; ?></span>
                    </button>
                </li>
                <?php if ($is_own_profile) { ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-bookmarks-tab" data-bs-toggle="tab"
                                data-bs-target="#profile-bookmarks" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'bookmark', '15', 'currentColor', 'tg-mr-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_TAB_BOOKMARKS; ?>
                        </button>
                    </li>
                <?php } ?>
            </ul>

            <div class="tab-content tg-profile-tabs__content">

                <div class="tab-pane fade show active" id="profile-posts" role="tabpanel">
                    <?php if (!empty($posts)) { ?>
                        <div class="tg-posts-list">
                            <?php foreach ($posts as $post) {
                                $showCoverInList = !isset($post['show_cover_in_list']) || (int)$post['show_cover_in_list'] === 1;
                                $featuredImage = ($post['featured_image'] && $showCoverInList)
                                    ? BASE_URL . '/uploads/images/' . html($post['featured_image'])
                                    : null;
                            ?>
                                <article class="tg-post-item">
                                    <?php if ($featuredImage) { ?>
                                        <a href="<?php echo BASE_URL; ?>/post/<?php echo html($post['slug']); ?>" class="tg-post-item-image">
                                            <img src="<?php echo $featuredImage; ?>" alt="<?php echo html($post['title']); ?>" loading="lazy">
                                        </a>
                                    <?php } ?>
                                    <div class="tg-post-item-content">
                                        <h2 class="tg-post-item-title">
                                            <a href="<?php echo BASE_URL; ?>/post/<?php echo html($post['slug']); ?>">
                                                <?php echo html($post['title']); ?>
                                            </a>
                                        </h2>

                                        <?php if (!empty($post['short_description'])) { ?>
                                            <p class="tg-post-item-desc"><?php echo html(truncate_text(strip_tags($post['short_description']), 160)); ?></p>
                                        <?php } ?>

                                        <div class="tg-post-meta-info">
                                            <span class="tg-post-meta-date">
                                                <?php echo bloggy_icon('bs', 'calendar', '12', 'currentColor', 'tg-mr-1'); ?>
                                                <?php echo date('d.m.Y', strtotime($post['created_at'])); ?>
                                            </span>
                                            <span class="tg-post-meta-views">
                                                <?php echo bloggy_icon('bs', 'eye', '12', 'currentColor', 'tg-mr-1'); ?>
                                                <?php echo (int)($post['views'] ?? 0); ?>
                                            </span>
                                            <?php if (($post['likes_count'] ?? 0) > 0) { ?>
                                                <span class="tg-post-meta-likes">
                                                    <?php echo bloggy_icon('bs', 'heart', '12', 'currentColor', 'tg-mr-1'); ?>
                                                    <?php echo (int)$post['likes_count']; ?>
                                                </span>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </article>
                            <?php } ?>
                        </div>

                        <div class="tg-profile-tabs__footer">
                            <a href="<?php echo BASE_URL; ?>/posts" class="tg-btn tg-btn-outline">
                                <?php echo LANG_TEMPLATE_PROFILE_ALL_POSTS_BTN; ?>
                            </a>
                        </div>
                    <?php } else { ?>
                        <div class="tg-profile-empty">
                            <div class="tg-profile-empty__icon"><?php echo bloggy_icon('bs', 'file-text', '26', 'currentColor'); ?></div>
                            <h3 class="tg-profile-empty__title"><?php echo LANG_TEMPLATE_PROFILE_NO_POSTS_TITLE; ?></h3>
                            <p class="tg-profile-empty__text">
                                <?php echo $is_own_profile ? LANG_TEMPLATE_PROFILE_NO_POSTS_OWN_TEXT : LANG_TEMPLATE_PROFILE_NO_POSTS_TEXT; ?>
                            </p>
                            <?php if ($is_own_profile && $canCreatePost) { ?>
                                <a href="<?php echo BASE_URL; ?>/post/create" class="tg-btn tg-btn-primary">
                                    <?php echo LANG_TEMPLATE_PROFILE_CREATE_POST_BTN; ?>
                                </a>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>

                <div class="tab-pane fade" id="profile-about" role="tabpanel">
                    <div class="tg-profile-about">
                        <section class="tg-card">
                            <div class="tg-card-body">
                                <h3 class="tg-card-title">
                                    <?php echo bloggy_icon('bs', 'person', '18', 'currentColor', 'tg-mr-1'); ?>
                                    <?php echo LANG_TEMPLATE_PROFILE_ABOUT_TITLE; ?>
                                </h3>
                                <?php if (!empty($user['bio'])) { ?>
                                    <div class="tg-bio"><?php echo nl2br(html($user['bio'])); ?></div>
                                <?php } else { ?>
                                    <div class="tg-bio tg-bio-empty">
                                        <?php echo sprintf(LANG_TEMPLATE_PROFILE_ABOUT_EMPTY, html($displayName)); ?>
                                    </div>
                                <?php } ?>

                                <?php if (!empty($user['website'])) { ?>
                                    <div class="tg-profile-website">
                                        <?php echo bloggy_icon('bs', 'link-45deg', '14', 'currentColor', 'tg-mr-1'); ?>
                                        <a href="<?php echo html($user['website']); ?>" target="_blank" rel="noopener nofollow">
                                            <?php echo html($user['website']); ?>
                                        </a>
                                    </div>
                                <?php } ?>
                            </div>
                        </section>

                        <?php if (!empty($customFields)) {
                            $fieldValues = $fieldModel->getFieldValues($user['id'], 'user');
                            $fieldManager = new \FieldManager(Database::getInstance());
                            $visibleFields = 0;
                            foreach ($customFields as $field) {
                                $fieldValue = $fieldValues[$field['system_name']] ?? null;
                                if (!empty($fieldValue) || $fieldValue === '0') {
                                    $visibleFields++;
                                }
                            }
                        ?>
                            <?php if ($visibleFields > 0) { ?>
                                <section class="tg-card">
                                    <div class="tg-card-body">
                                        <h3 class="tg-card-title">
                                            <?php echo bloggy_icon('bs', 'info-circle', '18', 'currentColor', 'tg-mr-1'); ?>
                                            <?php echo LANG_TEMPLATE_PROFILE_ADDITIONAL_TITLE; ?>
                                        </h3>
                                        <div class="tg-custom-fields-list">
                                            <?php foreach ($customFields as $field) {
                                                $fieldValue = $fieldValues[$field['system_name']] ?? null;
                                                if (empty($fieldValue) && $fieldValue !== '0') {
                                                    continue;
                                                }
                                                $displayValue = $fieldManager->renderFieldDisplay(
                                                    $field['type'],
                                                    $fieldValue,
                                                    json_decode($field['config'] ?? '{}', true),
                                                    'user',
                                                    $user['id']
                                                );
                                            ?>
                                                <div class="tg-custom-field-item">
                                                    <div class="tg-custom-field-label"><?php echo html($field['name']); ?>:</div>
                                                    <div class="tg-custom-field-value"><?php echo $displayValue; ?></div>
                                                </div>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </section>
                            <?php } ?>
                        <?php } ?>
                    </div>
                </div>

                <div class="tab-pane fade" id="profile-achievements" role="tabpanel">
                    <section class="tg-card">
                        <div class="tg-card-body">
                            <h3 class="tg-card-title">
                                <?php echo bloggy_icon('bs', 'trophy', '18', 'currentColor', 'tg-mr-1'); ?>
                                <?php echo LANG_TEMPLATE_PROFILE_ACHIEVEMENTS_TITLE; ?>
                            </h3>

                            <div class="tg-achievements-summary">
                                <div class="tg-stat">
                                    <span class="tg-stat-value"><?php echo $unlockedCount; ?></span>
                                    <span class="tg-stat-label"><?php echo LANG_TEMPLATE_PROFILE_ACHIEVEMENTS_EARNED; ?></span>
                                </div>
                                <div class="tg-stat">
                                    <span class="tg-stat-value"><?php echo max(0, $totalAchievementsInSystem - $unlockedCount); ?></span>
                                    <span class="tg-stat-label"><?php echo LANG_TEMPLATE_PROFILE_ACHIEVEMENTS_LEFT; ?></span>
                                </div>
                            </div>

                            <?php if (!empty($achievements)) { ?>
                                <div class="tg-achievements-preview tg-mt-3">
                                    <?php foreach (array_slice($achievements, 0, 12) as $achievement) { ?>
                                        <div class="tg-achievement-mini" title="<?php echo html($achievement['name']); ?>">
                                            <?php if (!empty($achievement['image'])) { ?>
                                                <img src="<?php echo BASE_URL; ?>/uploads/achievements/<?php echo html($achievement['image']); ?>"
                                                     alt="<?php echo html($achievement['name']); ?>">
                                            <?php } else { ?>
                                                <div class="tg-achievement-icon-compact">
                                                    <?php
                                                    $iconName = str_replace('bi-', '', $achievement['icon'] ?? 'trophy');
                                                    echo bloggy_icon('bs', $iconName, '14', '#fff');
                                                    ?>
                                                </div>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php } ?>

                            <div class="tg-profile-tabs__footer">
                                <a href="<?php echo BASE_URL; ?>/users/achievements" class="tg-btn tg-btn-outline">
                                    <?php echo LANG_TEMPLATE_PROFILE_ALL_ACHIEVEMENTS_BTN; ?>
                                </a>
                            </div>
                        </div>
                    </section>
                </div>

                <?php if ($is_own_profile) { ?>
                    <div class="tab-pane fade tg-profile-bookmarks" id="profile-bookmarks" role="tabpanel">
                        <?php if (!empty($bookmarks)) { ?>
                            <div class="tg-bookmarks-list">
                                <?php foreach ($bookmarks as $post) {
                                    $showCoverInList = !isset($post['show_cover_in_list']) || (int)$post['show_cover_in_list'] === 1;
                                    $featuredImage = ($post['featured_image'] && $showCoverInList)
                                        ? BASE_URL . '/uploads/images/' . html($post['featured_image'])
                                        : null;
                                ?>
                                    <div class="bookmark-item" data-post-id="<?php echo (int)$post['id']; ?>">
                                        <?php if ($featuredImage) { ?>
                                            <a href="<?php echo BASE_URL . '/post/' . html($post['slug']); ?>" class="bookmark-image-link">
                                                <img src="<?php echo $featuredImage; ?>" alt="<?php echo html($post['title']); ?>" loading="lazy">
                                            </a>
                                        <?php } ?>

                                        <div class="bookmark-content">
                                            <?php if (!empty($post['category_name'])) { ?>
                                                <a href="<?php echo BASE_URL; ?>/category/<?php echo html($post['category_slug']); ?>" class="bookmark-category">
                                                    <?php echo html($post['category_name']); ?>
                                                </a>
                                            <?php } ?>

                                            <h3 class="bookmark-title">
                                                <a href="<?php echo BASE_URL . '/post/' . html($post['slug']); ?>">
                                                    <?php echo html($post['title']); ?>
                                                </a>
                                            </h3>

                                            <?php if (!empty($post['short_description'])) { ?>
                                                <p class="bookmark-excerpt">
                                                    <?php echo html(mb_strimwidth($post['short_description'], 0, 120, '...')); ?>
                                                </p>
                                            <?php } ?>

                                            <div class="bookmark-meta">
                                                <span class="bookmark-date">
                                                    <?php echo bloggy_icon('bs', 'bookmark', '12', 'currentColor', 'tg-mr-1'); ?>
                                                    <?php echo sprintf(LANG_TEMPLATE_PROFILE_BOOKMARKS_SAVED, time_ago($post['bookmarked_at'])); ?>
                                                </span>

                                                <?php if (($post['views'] ?? 0) > 0) { ?>
                                                    <span class="bookmark-views">
                                                        <?php echo bloggy_icon('bs', 'eye', '12', 'currentColor', 'tg-mr-1'); ?>
                                                        <?php echo (int)$post['views']; ?>
                                                    </span>
                                                <?php } ?>

                                                <?php if (($post['likes_count'] ?? 0) > 0) { ?>
                                                    <span class="bookmark-likes">
                                                        <?php echo bloggy_icon('bs', 'heart', '12', 'currentColor', 'tg-mr-1'); ?>
                                                        <?php echo (int)$post['likes_count']; ?>
                                                    </span>
                                                <?php } ?>
                                            </div>
                                        </div>

                                        <button type="button" class="remove-bookmark"
                                                aria-label="<?php echo html(LANG_TEMPLATE_PROFILE_BOOKMARKS_REMOVE_TITLE); ?>"
                                                data-post-id="<?php echo (int)$post['id']; ?>"
                                                title="<?php echo LANG_TEMPLATE_PROFILE_BOOKMARKS_REMOVE_TITLE; ?>">
                                            ✕
                                        </button>
                                    </div>
                                <?php } ?>
                            </div>

                            <div class="tg-profile-tabs__footer">
                                <a href="<?php echo BASE_URL; ?>/user/bookmarks" class="tg-btn tg-btn-outline">
                                    <?php echo LANG_TEMPLATE_PROFILE_ALL_BOOKMARKS_BTN; ?>
                                </a>
                            </div>
                        <?php } else { ?>
                            <div class="tg-profile-empty">
                                <div class="tg-profile-empty__icon"><?php echo bloggy_icon('bs', 'bookmark', '26', 'currentColor'); ?></div>
                                <h3 class="tg-profile-empty__title"><?php echo LANG_TEMPLATE_PROFILE_NO_BOOKMARKS_TITLE; ?></h3>
                                <p class="tg-profile-empty__text"><?php echo LANG_TEMPLATE_PROFILE_NO_BOOKMARKS_TEXT; ?></p>
                                <a href="<?php echo BASE_URL; ?>/posts" class="tg-btn tg-btn-outline">
                                    <?php echo LANG_TEMPLATE_PROFILE_GO_TO_POSTS_BTN; ?>
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                <?php } ?>

            </div>
        </div>

        <div class="tg-profile-summary">
            <div class="tg-profile-summary__item">
                <span class="tg-profile-summary__value"><?php echo $postsCount; ?></span>
                <span class="tg-profile-summary__label"><?php echo plural($postsCount, [LANG_TEMPLATE_PROFILE_STATS_POSTS_1, LANG_TEMPLATE_PROFILE_STATS_POSTS_2, LANG_TEMPLATE_PROFILE_STATS_POSTS_3]); ?></span>
            </div>
            <div class="tg-profile-summary__item">
                <span class="tg-profile-summary__value"><?php echo $commentsCount; ?></span>
                <span class="tg-profile-summary__label"><?php echo LANG_TEMPLATE_PROFILE_STATS_COMMENTS; ?></span>
            </div>
            <div class="tg-profile-summary__item">
                <span class="tg-profile-summary__value"><?php echo $unlockedCount; ?></span>
                <span class="tg-profile-summary__label"><?php echo plural($unlockedCount, [LANG_TEMPLATE_PROFILE_STATS_ACHIEVEMENTS_1, LANG_TEMPLATE_PROFILE_STATS_ACHIEVEMENTS_2, LANG_TEMPLATE_PROFILE_STATS_ACHIEVEMENTS_3]); ?></span>
            </div>
        </div>

    </div>
</div>

<?php
ob_start();
?>
<script>
    window.baseUrl = '<?php echo BASE_URL; ?>';
    window.userLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
</script>
<?php front_bottom_js(ob_get_clean()); ?>
<?php front_js('/templates/default/front/assets/js/user-action.js'); ?>
