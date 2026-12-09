<?php

front_css('templates/default/front/assets/css/users.css');

$canViewAdminStats = isset($_SESSION['is_admin']) && $_SESSION['is_admin'];
$onlineCount = (int)($online_count ?? 0);
$totalUsers = (int)($total_users ?? 0);

$totalPosts = 0;
if (!empty($users)) {
    foreach ($users as $listUser) {
        $totalPosts += (int)($listUser['posts_count'] ?? 0);
    }
}
?>

<div class="tg-page members-page">
    <div class="tg-container">

        <header class="members-head">
            <div>
                <h1 class="members-head__title"><?php echo LANG_TEMPLATE_USERS_TITLE; ?></h1>
                <p class="members-head__subtitle">
                    <strong><?php echo $totalUsers; ?></strong>
                    <?php echo plural($totalUsers, [LANG_TEMPLATE_USERS_MEMBER_1, LANG_TEMPLATE_USERS_MEMBER_2, LANG_TEMPLATE_USERS_MEMBER_3]); ?>
                    <span class="members-head__dot">·</span>
                    <span class="members-head__online">
                        <strong><?php echo $onlineCount; ?></strong>
                        <?php echo LANG_TEMPLATE_USERS_ONLINE_SHORT; ?>
                    </span>
                </p>
            </div>

            <?php if ($canViewAdminStats) { ?>
                <div class="members-head__stat">
                    <?php echo bloggy_icon('bs', 'file-earmark-text', '14', 'currentColor'); ?>
                    <strong><?php echo $totalPosts; ?></strong>
                    <?php echo plural($totalPosts, [LANG_TEMPLATE_USERS_POST_1, LANG_TEMPLATE_USERS_POST_2, LANG_TEMPLATE_USERS_POST_3]); ?>
                </div>
            <?php } ?>
        </header>

        <?php if (!empty($users)) { ?>
            <ul class="members-list" role="list">
                <?php foreach ($users as $user) {
                    $username = (string)($user['username'] ?? '');
                    $displayName = !empty($user['display_name']) ? $user['display_name'] : $username;
                    $profileUrl = BASE_URL . '/profile/' . rawurlencode($username);
                    $isOnline = !empty($user['is_online']);
                    $isUserAdmin = !empty($user['is_admin']) || (($user['role'] ?? null) === 'admin');
                    $isBanned = !empty($showBanned) && ($user['status'] ?? 'active') === 'banned';
                    $commentsCount = (int)($user['comments_count'] ?? 0);
                    $achievementsCount = (int)($user['unlocked_achievements_count'] ?? 0);
                    $postsCount = (int)($user['posts_count'] ?? 0);
                    $avatarInitial = $username !== '' ? mb_strtoupper(mb_substr($username, 0, 1)) : '?';
                    $lastVisitDate = !empty($user['last_activity_formatted']) ? $user['last_activity_formatted'] : '';

                    $presenceTitle = $isOnline
                        ? LANG_TEMPLATE_USERS_ONLINE_TITLE
                        : (!empty($user['last_activity_human'])
                            ? sprintf(LANG_TEMPLATE_USERS_WAS_ONLINE, $user['last_activity_human'])
                            : LANG_TEMPLATE_USERS_NO_ACTIVITY);

                    if (!$isOnline && $lastVisitDate !== '') {
                        $presenceTitle .= ' · ' . $lastVisitDate;
                    }
                ?>
                    <li>
                        <div class="member">
                            <a href="<?php echo html($profileUrl); ?>" class="member__avatar-link"
                               aria-label="<?php echo html($displayName); ?>">
                                <?php if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') { ?>
                                    <img src="<?php echo BASE_URL; ?>/uploads/avatars/<?php echo html($user['avatar']); ?>"
                                         alt="<?php echo html($displayName); ?>" loading="lazy">
                                <?php } else { ?>
                                    <span class="member__avatar-placeholder" aria-hidden="true"><?php echo html($avatarInitial); ?></span>
                                <?php } ?>
                                <span class="member__presence<?php echo $isOnline ? ' is-online' : ''; ?>"
                                      title="<?php echo html($presenceTitle); ?>" aria-hidden="true"></span>
                            </a>

                            <div class="member__main">
                                <div class="member__name-row">
                                    <h2 class="member__name">
                                        <a href="<?php echo html($profileUrl); ?>"><?php echo html($displayName); ?></a>
                                    </h2>

                                    <?php if ($isUserAdmin) { ?>
                                        <span class="member__badge member__badge--admin"><?php echo LANG_TEMPLATE_USERS_ADMIN_BADGE; ?></span>
                                    <?php } ?>
                                    <?php if ($isOnline) { ?>
                                        <span class="member__badge member__badge--online"><?php echo LANG_TEMPLATE_USERS_ONLINE_BADGE; ?></span>
                                    <?php } ?>
                                    <?php if ($isBanned) { ?>
                                        <span class="member__badge member__badge--banned">
                                            <?php echo bloggy_icon('bs', 'slash-circle', '10', 'currentColor'); ?>
                                            <?php echo LANG_TEMPLATE_USERS_BANNED_BADGE; ?>
                                        </span>
                                    <?php } ?>
                                </div>

                                <div class="member__meta">
                                    <a class="member__handle" href="<?php echo html($profileUrl); ?>">@<?php echo html($username); ?></a>
                                    <span class="member__meta-sep">·</span>
                                    <span class="member__activity<?php echo $isOnline ? ' is-online' : ''; ?>"
                                          <?php echo $lastVisitDate !== '' ? 'title="' . html($lastVisitDate) . '"' : ''; ?>>
                                        <?php echo bloggy_icon('bs', 'clock-history', '13', 'currentColor'); ?>
                                        <?php if ($isOnline) { ?>
                                            <?php echo LANG_TEMPLATE_USERS_ONLINE_TITLE; ?>
                                        <?php } elseif (!empty($user['last_activity_human'])) { ?>
                                            <?php echo sprintf(LANG_TEMPLATE_USERS_WAS_ONLINE, $user['last_activity_human']); ?>
                                        <?php } else { ?>
                                            <?php echo LANG_TEMPLATE_USERS_NO_ACTIVITY; ?>
                                        <?php } ?>
                                    </span>
                                </div>

                                <?php if (!empty($user['bio'])) { ?>
                                    <p class="member__bio"><?php echo html(truncate_text(strip_tags($user['bio']), 160)); ?></p>
                                <?php } ?>

                                <?php if (!empty($user['groups']) || ($showLastAchievement && !empty($user['last_achievement']))) { ?>
                                    <div class="member__groups">
                                        <?php if (!empty($user['groups'])) { ?>
                                            <?php foreach (array_slice($user['groups'], 0, 2) as $group) { ?>
                                                <span class="member__badge">
                                                    <?php echo bloggy_icon('bs', 'people-fill', '10', 'currentColor'); ?>
                                                    <?php echo html($group['name']); ?>
                                                </span>
                                            <?php } ?>
                                            <?php if (count($user['groups']) > 2) { ?>
                                                <span class="member__badge"
                                                      title="<?php echo html(implode(', ', array_column(array_slice($user['groups'], 2), 'name'))); ?>">
                                                    +<?php echo count($user['groups']) - 2; ?>
                                                </span>
                                            <?php } ?>
                                        <?php } ?>

                                        <?php if ($showLastAchievement && !empty($user['last_achievement'])) { ?>
                                            <span class="member__badge"
                                                  title="<?php echo html($user['last_achievement']['tooltip_text'] ?? $user['last_achievement']['name']); ?>">
                                                <?php
                                                $achIcon = str_replace('bi-', '', $user['last_achievement']['icon'] ?? 'trophy');
                                                echo bloggy_icon('bs', $achIcon, '11', 'currentColor');
                                                ?>
                                                <?php echo html($user['last_achievement']['name']); ?>
                                            </span>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </div>

                            <div class="member__stats">
                                <div class="member__stat" title="<?php echo LANG_TEMPLATE_USERS_POST_LABEL; ?>">
                                    <span class="member__stat-value"><?php echo $postsCount; ?></span>
                                    <span class="member__stat-label"><?php echo plural($postsCount, [LANG_TEMPLATE_USERS_POST_1, LANG_TEMPLATE_USERS_POST_2, LANG_TEMPLATE_USERS_POST_3]); ?></span>
                                </div>
                                <div class="member__stat" title="<?php echo LANG_TEMPLATE_USERS_COMMENT_LABEL; ?>">
                                    <span class="member__stat-value"><?php echo $commentsCount; ?></span>
                                    <span class="member__stat-label"><?php echo LANG_TEMPLATE_USERS_COMMENTS_SHORT; ?></span>
                                </div>
                                <div class="member__stat member__stat--achievement" title="<?php echo LANG_TEMPLATE_USERS_ACHIEVEMENT_LABEL; ?>">
                                    <span class="member__stat-value"><?php echo $achievementsCount; ?></span>
                                    <span class="member__stat-label"><?php echo plural($achievementsCount, [LANG_TEMPLATE_USERS_ACHIEVEMENT_1, LANG_TEMPLATE_USERS_ACHIEVEMENT_2, LANG_TEMPLATE_USERS_ACHIEVEMENT_3]); ?></span>
                                </div>
                            </div>

                            <a href="<?php echo html($profileUrl); ?>" class="member__go"
                               title="<?php echo LANG_TEMPLATE_USERS_PROFILE_BTN; ?>"
                               aria-label="<?php echo LANG_TEMPLATE_USERS_PROFILE_BTN; ?>">
                                <?php echo bloggy_icon('bs', 'chevron-right', '18', 'currentColor'); ?>
                            </a>
                        </div>
                    </li>
                <?php } ?>
            </ul>
        <?php } else { ?>
            <div class="members-empty">
                <div class="members-empty__icon" aria-hidden="true">
                    <?php echo bloggy_icon('bs', 'people', '30', 'currentColor'); ?>
                </div>
                <h2 class="members-empty__title"><?php echo LANG_TEMPLATE_USERS_EMPTY_TITLE; ?></h2>
                <p class="members-empty__text"><?php echo LANG_TEMPLATE_USERS_EMPTY_TEXT; ?></p>
                <?php if (!isset($_SESSION['user_id'])) { ?>
                    <a href="<?php echo BASE_URL; ?>/register" class="members-empty__button">
                        <?php echo bloggy_icon('bs', 'person-plus', '16', 'currentColor'); ?>
                        <?php echo LANG_TEMPLATE_USERS_REGISTER_BTN; ?>
                    </a>
                <?php } ?>
            </div>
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
    </div>
</div>
