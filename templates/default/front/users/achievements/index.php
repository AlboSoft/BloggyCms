<?php

$currentUserId = $_SESSION['user_id'] ?? null;
?>

<div class="tg-page tg-achv-page">
    <div class="tg-container">

        <div class="tg-card tg-achv-head">
            <div class="tg-card-body">
                <h1 class="tg-page-title tg-achv-head__title">
                    <?php echo bloggy_icon('bs', 'trophy-fill', '22', 'var(--tg-primary)', 'tg-mr-2'); ?>
                    <?php echo LANG_TEMPLATE_ACHIEVEMENTS_SYSTEM_TITLE; ?>
                </h1>

                <div class="tg-achv-stats">
                    <div class="tg-achv-stat">
                        <span class="tg-achv-stat__value"><?php echo $totalAchievements ?? 0; ?></span>
                        <span class="tg-achv-stat__label"><?php echo LANG_TEMPLATE_ACHIEVEMENTS_STATS_TOTAL; ?></span>
                    </div>

                    <div class="tg-achv-stat">
                        <span class="tg-achv-stat__value"><?php echo $total = (int)($totalUsers ?? 0); ?></span>
                        <span class="tg-achv-stat__label"><?php echo plural($total, [LANG_TEMPLATE_ACHIEVEMENTS_USER_1, LANG_TEMPLATE_ACHIEVEMENTS_USER_2, LANG_TEMPLATE_ACHIEVEMENTS_USER_3]); ?></span>
                    </div>

                    <div class="tg-achv-stat">
                        <span class="tg-achv-stat__value"><?php echo $totalUnlockedAchievements ?? 0; ?></span>
                        <span class="tg-achv-stat__label"><?php echo LANG_TEMPLATE_ACHIEVEMENTS_STATS_UNLOCKED; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="tg-achv-list">
            <?php if (!empty($achievements)) { ?>
                <?php foreach ($achievements as $achievement) {
                    $isUnlocked = isset($userAchievements[$achievement['id']]) && $userAchievements[$achievement['id']];
                ?>
                    <article class="tg-card tg-achv-item">
                        <div class="tg-card-body tg-achv-item__body">

                            <div class="tg-achv-item__badge-wrap">
                                <?php if (!empty($achievement['image'])) { ?>
                                    <img src="<?php echo BASE_URL; ?>/uploads/achievements/<?php echo html($achievement['image']); ?>"
                                         alt="<?php echo html($achievement['name']); ?>"
                                         class="tg-achv-item__image">
                                <?php } else { ?>
                                    <div class="tg-achv-item__badge" style="background: <?php echo $achievement['icon_color'] ?? 'var(--tg-primary)'; ?>;">
                                        <?php echo bloggy_icon('bs', $achievement['icon'] ?? 'trophy', '32', 'white'); ?>
                                    </div>
                                <?php } ?>

                                <?php if ($isUnlocked) { ?>
                                    <span class="tg-achv-item__unlocked">
                                        <?php echo bloggy_icon('bs', 'check-circle', '12', 'currentColor', 'tg-mr-1'); ?>
                                        <?php echo LANG_TEMPLATE_ACHIEVEMENTS_UNLOCKED_BADGE; ?>
                                    </span>
                                <?php } ?>
                            </div>

                            <div class="tg-achv-item__main">
                                <h2 class="tg-achv-item__title">
                                    <a href="<?php echo BASE_URL; ?>/achievement/<?php echo $achievement['id']; ?>">
                                        <?php echo html($achievement['name']); ?>
                                    </a>
                                </h2>

                                <p class="tg-achv-item__desc">
                                    <?php echo html($achievement['description']); ?>
                                </p>

                                <div class="tg-achv-item__meta">
                                    <?php if (!empty($achievement['formatted_conditions'])) { ?>
                                        <div class="tg-achv-item__block">
                                            <span class="tg-achv-item__block-title">
                                                <?php echo bloggy_icon('bs', 'gear', '12', 'currentColor', 'tg-mr-1'); ?>
                                                <?php echo LANG_TEMPLATE_ACHIEVEMENTS_CONDITIONS_TITLE; ?>
                                            </span>
                                            <ul class="tg-achv-item__conditions">
                                                <?php foreach ($achievement['formatted_conditions'] as $condition) { ?>
                                                    <li>
                                                        <?php echo bloggy_icon('bs', 'arrow-right', '10', 'currentColor', 'tg-mr-1'); ?>
                                                        <?php echo html($condition); ?>
                                                    </li>
                                                <?php } ?>
                                            </ul>
                                        </div>
                                    <?php } ?>

                                    <div class="tg-achv-item__block">
                                        <span class="tg-achv-item__block-title">
                                            <?php echo bloggy_icon('bs', 'people', '12', 'currentColor', 'tg-mr-1'); ?>
                                            <?php echo LANG_TEMPLATE_ACHIEVEMENTS_USERS_TITLE; ?>
                                        </span>

                                        <div class="tg-achv-item__users">
                                            <?php if (!empty($achievement['preview_users'])) { ?>
                                                <div class="tg-user-avatars">
                                                    <?php foreach ($achievement['preview_users'] as $user) { ?>
                                                        <a href="<?php echo BASE_URL; ?>/profile/<?php echo html($user['username']); ?>"
                                                           class="tg-user-avatar-link"
                                                           title="<?php echo html($user['display_name'] ?? $user['username']); ?>">
                                                            <?php if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') { ?>
                                                                <img src="<?php echo BASE_URL; ?>/uploads/avatars/<?php echo html($user['avatar']); ?>"
                                                                     alt="<?php echo html($user['display_name'] ?? $user['username']); ?>">
                                                            <?php } else { ?>
                                                                <span class="tg-avatar-placeholder">
                                                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                                </span>
                                                            <?php } ?>
                                                        </a>
                                                    <?php } ?>
                                                </div>

                                                <?php if ($achievement['unlocked_count'] > 5) { ?>
                                                    <span class="tg-achv-item__muted">
                                                        <?php echo sprintf(LANG_TEMPLATE_ACHIEVEMENTS_MORE_USERS, $achievement['unlocked_count'] - 5); ?>
                                                    </span>
                                                <?php } ?>
                                            <?php } else { ?>
                                                <span class="tg-achv-item__muted"><?php echo LANG_TEMPLATE_ACHIEVEMENTS_NO_USERS; ?></span>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="tg-achv-item__side">
                                <div class="tg-achv-item__stat">
                                    <span class="tg-achv-item__stat-value"><?php echo $achievement['unlocked_count']; ?></span>
                                    <span class="tg-achv-item__stat-label"><?php echo LANG_TEMPLATE_ACHIEVEMENTS_UNLOCKED_STATS; ?></span>
                                </div>

                                <div class="tg-achv-item__stat">
                                    <span class="tg-achv-item__stat-value"><?php echo $achievement['percent']; ?>%</span>
                                    <span class="tg-achv-item__stat-label"><?php echo LANG_TEMPLATE_ACHIEVEMENTS_PERCENT_STATS; ?></span>
                                </div>

                                <div class="tg-achv-item__progress">
                                    <span style="width: <?php echo $achievement['percent']; ?>%"></span>
                                </div>

                                <a href="<?php echo BASE_URL; ?>/achievement/<?php echo $achievement['id']; ?>" class="tg-btn tg-btn-outline tg-achv-item__btn">
                                    <?php echo bloggy_icon('bs', 'info-circle', '14', 'currentColor', 'tg-mr-1'); ?>
                                    <?php echo LANG_TEMPLATE_ACHIEVEMENTS_DETAILS_BTN; ?>
                                </a>
                            </div>
                        </div>
                    </article>
                <?php } ?>

                <?php if (isset($pagination) && $pagination['total_pages'] > 1) { ?>
                    <div class="tg-pagination tg-mt-5">
                        <?php if ($pagination['current_page'] > 1) { ?>
                            <a href="?page=<?php echo $pagination['current_page'] - 1; ?>" class="tg-page-link">
                                <?php echo bloggy_icon('bs', 'chevron-left', '16', 'currentColor'); ?>
                            </a>
                        <?php } ?>

                        <?php for ($i = 1; $i <= $pagination['total_pages']; $i++) { ?>
                            <a href="?page=<?php echo $i; ?>"
                               class="tg-page-link <?php echo $i == $pagination['current_page'] ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php } ?>

                        <?php if ($pagination['current_page'] < $pagination['total_pages']) { ?>
                            <a href="?page=<?php echo $pagination['current_page'] + 1; ?>" class="tg-page-link">
                                <?php echo bloggy_icon('bs', 'chevron-right', '16', 'currentColor'); ?>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>

            <?php } else { ?>
                <div class="tg-empty-state">
                    <div class="tg-empty-state-icon" style="margin-bottom: 24px;">
                        <?php echo bloggy_icon('bs', 'emoji-frown', '64', 'var(--tg-text-secondary)'); ?>
                    </div>
                    <h3 class="tg-empty-state-title"><?php echo LANG_TEMPLATE_ACHIEVEMENTS_EMPTY_TITLE; ?></h3>
                    <p class="tg-empty-state-text">
                        <?php echo LANG_TEMPLATE_ACHIEVEMENTS_EMPTY_TEXT; ?>
                    </p>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
