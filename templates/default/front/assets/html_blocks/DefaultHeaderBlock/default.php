<?php
$theme = $settings['theme'] ?? 'dark';
$logoUrl = !empty($settings['logo_path']) ? BlockImageHelper::getImageUrl($settings['logo_path']) : '';
$logoAlt = html($settings['logo_alt'] ?? 'Логотип');
$siteName = html($settings['site_name'] ?? 'BloggyCMS');
$logoLink = html($settings['logo_link'] ?? '/');
$showSiteName = !empty($settings['show_site_name']);
$mainMenuId = $settings['main_menu_id'] ?? '';
$profileMenuId = $settings['profile_menu_id'] ?? '';
$showSearch = !empty($settings['show_search']);
$searchPlaceholder = html($settings['search_placeholder'] ?? 'Поиск...');
$searchPage = html($settings['search_page'] ?? '/search');
$stickyHeader = !empty($settings['sticky_header']);
$showShadow = !empty($settings['show_shadow']);
$containerClass = $settings['container_type'] ?? 'container';
$heightClass = 'header-height--' . ($settings['header_height'] ?? 'md');
$mobileBreakpoint = (int)($settings['mobile_breakpoint'] ?? 992);
$headerClasses = ['site-header', "site-header--{$theme}", $heightClass];
if ($stickyHeader) $headerClasses[] = 'is-sticky';
if ($showShadow) $headerClasses[] = 'has-shadow';

$isLoggedIn = isset($_SESSION['user_id']);
$currentUserId = $_SESSION['user_id'] ?? null;
$db = null;
$userDisplayName = '';
$userAvatarUrl = BASE_URL . '/uploads/avatars/default.jpg';
$userProfileUrl = '/profile';
if ($isLoggedIn && $currentUserId) {
    try {
        $db = (class_exists('DatabaseRegistry') && DatabaseRegistry::getDb()) ? DatabaseRegistry::getDb() : Database::getInstance();
        $user = (new UserModel($db))->getById($currentUserId);
        if ($user) {
            $userDisplayName = html($user['display_name'] ?: ($user['username'] ?? 'Пользователь'));
            $userProfileUrl = rtrim(BASE_URL, '/') . '/profile/' . rawurlencode($user['username']);
            if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') {
                $avatar = $user['avatar'];
                $userAvatarUrl = strpos($avatar, 'http') === 0 ? $avatar : BASE_URL . '/uploads/avatars/' . $avatar;
            }
        } else {
            $isLoggedIn = false;
            $currentUserId = null;
            unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['is_admin'], $_SESSION['user_avatar']);
        }
    } catch (Throwable $e) {
        $isLoggedIn = false;
    }
}

$showNotifications = !empty($settings['show_notifications'] ?? 1);
$notifUnread = 0;
$notifItems = [];
$notifUrl = rtrim(BASE_URL, '/') . '/notifications';
if ($showNotifications && $isLoggedIn && class_exists('NotificationModel')) {
    try {
        $notifModel = new NotificationModel($db);
        $notifUnread = (int)$notifModel->getUnreadCount($currentUserId);
        $notifItems = $notifModel->getLatest($currentUserId, 5);
    } catch (Throwable $e) {
        $notifUnread = 0;
        $notifItems = [];
    }
}

$mainMenuHtml = !empty($mainMenuId) ? MenuRenderer::renderById($mainMenuId) : '';
$profileMenuHtml = !empty($profileMenuId) ? MenuRenderer::renderById($profileMenuId) : '';
$mainMenuHtml = str_replace('<a href="#"', '<a href="#" onclick="return false;"', $mainMenuHtml);
$profileMenuHtml = str_replace('<a href="#"', '<a href="#" onclick="return false;"', $profileMenuHtml);
?>
<header class="<?= implode(' ', $headerClasses) ?>" data-header data-mobile-breakpoint="<?= $mobileBreakpoint ?>">
    <div class="<?= $containerClass ?>">
        <div class="header__inner">
            <div class="header__brand">
                <a href="<?= $logoLink ?>" class="header__logo-link" aria-label="<?= $siteName ?>">
                    <?php if ($logoUrl) { ?>
                    <img src="<?= $logoUrl ?>" alt="<?= $logoAlt ?>" class="header__logo-img" width="150" height="40" fetchpriority="high" decoding="async">
                    <?php } ?>
                    <?php if ($showSiteName) { ?><span class="header__site-title"><?= $siteName ?></span><?php } ?>
                </a>
            </div>
            <button class="header__burger" type="button" data-burger aria-label="Меню" aria-expanded="false">
                <span class="header__burger-line"></span><span class="header__burger-line"></span><span class="header__burger-line"></span>
            </button>
            <nav class="header__nav" data-nav>
                <div class="header__nav-inner">
                    <?= $mainMenuHtml ?>
                    <?php if (!$isLoggedIn) { ?>
                    <div class="header__mobile-auth">
                        <a href="/login" class="header__btn header__btn--primary">Войти</a>
                        <a href="/register" class="header__btn header__btn--outline">Регистрация</a>
                    </div>
                    <?php } ?>
                </div>
            </nav>
            <div class="header__actions">
                <?php if ($showSearch) { ?>
                <button class="header__icon-btn" type="button" data-search-toggle aria-label="Поиск" aria-expanded="false"><?= bloggy_icon('bs', 'search', '20 20') ?></button>
                <?php } ?>
                <?php if ($showNotifications && $isLoggedIn) { ?>
                <div class="header__notif" data-notif>
                    <button class="header__icon-btn header__notif-btn" type="button" data-notif-toggle
                            aria-label="<?= html(LANG_HTMLBLOCK_DEFAULTHEADER_NOTIFICATIONS_ARIA) ?>" aria-expanded="false">
                        <?= bloggy_icon('bs', 'bell', '20 20') ?>
                        <span class="header__notif-badge" data-notif-count <?= $notifUnread > 0 ? '' : 'hidden' ?>><?= $notifUnread > 99 ? '99+' : $notifUnread ?></span>
                    </button>
                    <div class="header__dropdown header__notif-dropdown" data-notif-menu>
                        <div class="header__dropdown-header">
                            <span class="header__dropdown-name"><?= html(LANG_HTMLBLOCK_DEFAULTHEADER_NOTIFICATIONS_TITLE) ?></span>
                            <a href="<?= $notifUrl ?>" class="header__dropdown-link"><?= html(LANG_HTMLBLOCK_DEFAULTHEADER_NOTIFICATIONS_ALL) ?></a>
                        </div>
                        <div class="header__dropdown-divider"></div>
                        <?php if (!empty($notifItems)) { ?>
                            <ul class="header__notif-list">
                                <?php foreach ($notifItems as $notifItem) {
                                    $notifIcon = 'bell';
                                    if (strpos($notifItem['type'], 'comment_') === 0 || $notifItem['type'] === 'new_comment') {
                                        $notifIcon = 'chat-dots';
                                    } elseif ($notifItem['type'] === 'achievement_unlocked') {
                                        $notifIcon = 'trophy';
                                    } elseif ($notifItem['type'] === 'user_ban') {
                                        $notifIcon = 'slash-circle';
                                    } elseif ($notifItem['type'] === 'admin_broadcast') {
                                        $notifIcon = 'megaphone';
                                    }
                                    $notifText = trim(strip_tags((string)$notifItem['message']));
                                    if (mb_strlen($notifText) > 90) {
                                        $notifText = mb_substr($notifText, 0, 90) . '…';
                                    }
                                ?>
                                    <li>
                                        <a href="<?= $notifUrl ?>" class="header__notif-item<?= empty($notifItem['is_read']) ? ' is-unread' : '' ?>">
                                            <span class="header__notif-item-icon"><?= bloggy_icon('bs', $notifIcon, '14 14') ?></span>
                                            <span class="header__notif-item-body">
                                                <span class="header__notif-item-title"><?= html($notifItem['title']) ?></span>
                                                <?php if ($notifText !== '') { ?>
                                                    <span class="header__notif-item-text"><?= html($notifText) ?></span>
                                                <?php } ?>
                                                <span class="header__notif-item-time"><?= date('d.m.Y H:i', strtotime($notifItem['created_at'])) ?></span>
                                            </span>
                                        </a>
                                    </li>
                                <?php } ?>
                            </ul>
                        <?php } else { ?>
                            <div class="header__notif-empty"><?= html(LANG_HTMLBLOCK_DEFAULTHEADER_NOTIFICATIONS_EMPTY) ?></div>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>
                <?php if ($isLoggedIn) { ?>
                <div class="header__profile" data-profile>
                    <button class="header__profile-btn" type="button" data-profile-toggle aria-label="Профиль" aria-expanded="false">
                        <span class="header__avatar-wrapper"><img src="<?= $userAvatarUrl ?>" alt="" class="header__avatar" loading="lazy"></span>
                        <span class="header__username"><?= $userDisplayName ?></span>
                        <?= bloggy_icon('bs', 'chevron-down', '14 14', 'currentColor', 'header__chevron') ?>
                    </button>
                    <?php if ($profileMenuHtml) { ?>
                    <div class="header__dropdown" data-profile-menu>
                        <div class="header__dropdown-header">
                            <span class="header__dropdown-name"><?= $userDisplayName ?></span>
                            <a href="<?= $userProfileUrl ?>" class="header__dropdown-link">Профиль</a>
                        </div>
                        <div class="header__dropdown-divider"></div>
                        <?= $profileMenuHtml ?>
                    </div>
                    <?php } ?>
                </div>
                <?php } else { ?>
                <div class="header__desktop-auth"><a href="/login" class="header__btn header__btn--primary">Войти</a></div>
                <?php } ?>
            </div>
        </div>
    </div>
    <?php if ($showSearch) { ?>
    <div class="header__search-panel" data-search-panel hidden>
        <div class="<?= $containerClass ?>">
            <form action="<?= $searchPage ?>" method="get" class="header__search-form">
                <div class="header__search-input-wrapper">
                    <?= bloggy_icon('bs', 'search', '18 18', 'currentColor', 'header__search-icon') ?>
                    <input type="text" name="q" class="header__search-input" placeholder="<?= $searchPlaceholder ?>" value="<?= html($_GET['q'] ?? '') ?>" autocomplete="off">
                </div>
                <button type="submit" class="header__search-submit">Найти</button>
            </form>
        </div>
    </div>
    <?php } ?>
</header>