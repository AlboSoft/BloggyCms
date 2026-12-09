<?php

$typeIcons = [
    'comment_pending'      => 'chat-dots',
    'comment_approved'     => 'chat-dots-fill',
    'comment_rejected'     => 'chat-square-x',
    'achievement_unlocked' => 'trophy-fill',
    'user_ban'             => 'slash-circle',
    'admin_broadcast'      => 'megaphone-fill',
    'new_comment'          => 'chat-dots',
    'new_user'             => 'person-plus',
];

$typeLabels = [
    'comment_pending'      => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_COMMENT_PENDING,
    'comment_approved'     => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_COMMENT_APPROVED,
    'comment_rejected'     => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_COMMENT_REJECTED,
    'achievement_unlocked' => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_ACHIEVEMENT,
    'user_ban'             => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_BAN,
    'admin_broadcast'      => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_BROADCAST,
    'new_comment'          => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_MODERATION,
    'new_user'             => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_NEW_USER,
];

$notifications = isset($notifications) && is_array($notifications) ? $notifications : [];
$unreadCount = (int)($unreadCount ?? 0);
$totalPages = (int)($totalPages ?? 0);
$currentPage = max(1, (int)($currentPage ?? 1));
$currentType = (string)($currentType ?? 'all');

$basePageUrl = BASE_URL . '/notifications';
$tabs = [
    'all'    => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TAB_ALL,
    'unread' => LANG_TEMPLATE_NOTIFICATIONS_FRONT_TAB_UNREAD,
];
?>
<div class="tg-page tg-notif-page">
    <div class="tg-container">

        <div class="tg-card tg-notif-head">
            <div class="tg-card-body">
                <div class="tg-notif-head__row">
                    <h1 class="tg-page-title tg-notif-head__title">
                        <?php echo bloggy_icon('bs', 'bell', '20', 'var(--tg-primary)', 'tg-mr-2'); ?>
                        <?php echo LANG_TEMPLATE_NOTIFICATIONS_FRONT_TITLE; ?>
                        <?php if (!empty($unreadCount)) { ?>
                            <span class="tg-notif-head__count"><?php echo (int)$unreadCount; ?></span>
                        <?php } ?>
                    </h1>

                    <?php if (!empty($unreadCount)) { ?>
                        <button type="button" class="tg-btn tg-btn-outline" id="notif-read-all">
                            <?php echo bloggy_icon('bs', 'check2-all', '14', 'currentColor', 'tg-mr-1'); ?>
                            <?php echo LANG_TEMPLATE_NOTIFICATIONS_FRONT_READ_ALL; ?>
                        </button>
                    <?php } ?>
                </div>

                <div class="tg-notif-tabs">
                    <?php foreach ($tabs as $tabKey => $tabLabel) { ?>
                        <a href="<?php echo $basePageUrl; ?><?php echo $tabKey === 'all' ? '' : '?type=' . $tabKey; ?>"
                           class="tg-notif-tab<?php echo $currentType === $tabKey ? ' is-active' : ''; ?>">
                            <?php echo $tabLabel; ?>
                        </a>
                    <?php } ?>
                </div>
            </div>
        </div>

        <?php if (empty($notifications)) { ?>
            <div class="tg-card tg-notif-empty">
                <div class="tg-card-body">
                    <?php echo bloggy_icon('bs', 'bell-slash', '36', 'var(--tg-text-muted)'); ?>
                    <div class="tg-notif-empty__title"><?php echo LANG_TEMPLATE_NOTIFICATIONS_FRONT_EMPTY_TITLE; ?></div>
                    <div class="tg-notif-empty__text"><?php echo LANG_TEMPLATE_NOTIFICATIONS_FRONT_EMPTY_TEXT; ?></div>
                </div>
            </div>
        <?php } else { ?>
            <div class="tg-notif-list">
                <?php foreach ($notifications as $notification) {
                    $notification = is_array($notification) ? $notification : [];
                    $rawData = $notification['data'] ?? null;
                    $data = is_string($rawData) && $rawData !== '' ? (json_decode($rawData, true) ?: []) : [];
                    if (!is_array($data)) {
                        $data = [];
                    }
                    $type = (string)($notification['type'] ?? '');
                    $createdAt = $notification['created_at'] ?? null;
                    $createdTimestamp = $createdAt ? strtotime((string)$createdAt) : false;
                    $icon = $typeIcons[$type] ?? 'bell';
                    $label = $typeLabels[$type] ?? LANG_TEMPLATE_NOTIFICATIONS_FRONT_TYPE_DEFAULT;
                    $isUnread = empty($notification['is_read']);
                    $isHtml = !empty($data['is_html']);
                    $link = '';

                    if (in_array($type, ['comment_pending', 'comment_approved', 'comment_rejected', 'new_comment'], true) && !empty($data['post_slug'])) {
                        $link = BASE_URL . '/post/' . $data['post_slug'];
                    } elseif ($type === 'achievement_unlocked' && !empty($data['achievement_id'])) {
                        $link = BASE_URL . '/achievement/' . (int)$data['achievement_id'];
                    }
                ?>
                    <article class="tg-notif-item<?php echo $isUnread ? ' is-unread' : ''; ?>"
                             data-notification-id="<?php echo (int)($notification['id'] ?? 0); ?>">
                        <div class="tg-notif-item__icon">
                            <?php echo bloggy_icon('bs', $icon, '16', 'currentColor'); ?>
                        </div>

                        <div class="tg-notif-item__body">
                            <div class="tg-notif-item__top">
                                <span class="tg-notif-item__type"><?php echo html($label); ?></span>
                                <time class="tg-notif-item__time" datetime="<?php echo html($createdAt); ?>">
                                    <?php echo $createdTimestamp ? date('d.m.Y H:i', $createdTimestamp) : ''; ?>
                                </time>
                            </div>

                            <h2 class="tg-notif-item__title">
                                <?php if ($link !== '') { ?>
                                    <a href="<?php echo html($link); ?>"><?php echo html($notification['title'] ?? ''); ?></a>
                                <?php } else { ?>
                                    <?php echo html($notification['title'] ?? ''); ?>
                                <?php } ?>
                            </h2>

                            <?php if (!empty($notification['message'])) { ?>
                                <div class="tg-notif-item__text">
                                    <?php echo $isHtml ? (string)$notification['message'] : nl2br(html($notification['message'])); ?>
                                </div>
                            <?php } ?>
                        </div>

                        <?php if ($isUnread) { ?>
                            <button type="button" class="tg-notif-item__read" data-notif-read="<?php echo (int)($notification['id'] ?? 0); ?>"
                                    title="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_FRONT_MARK_READ); ?>"
                                    aria-label="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_FRONT_MARK_READ); ?>">
                                <?php echo bloggy_icon('bs', 'check2', '14', 'currentColor'); ?>
                            </button>
                        <?php } ?>
                    </article>
                <?php } ?>
            </div>

            <?php if (!empty($totalPages) && $totalPages > 1) { ?>
                <div class="tg-pagination tg-mt-4">
                    <?php
                    $queryBase = $currentType === 'all' ? '' : 'type=' . urlencode($currentType) . '&';
                    if ($currentPage > 1) { ?>
                        <a class="tg-page-link" href="<?php echo $basePageUrl; ?>?<?php echo $queryBase; ?>page=<?php echo $currentPage - 1; ?>">
                            <?php echo bloggy_icon('bs', 'chevron-left', '16', 'currentColor'); ?>
                        </a>
                    <?php }
                    for ($i = 1; $i <= $totalPages; $i++) { ?>
                        <a class="tg-page-link<?php echo $i === $currentPage ? ' active' : ''; ?>"
                           href="<?php echo $basePageUrl; ?>?<?php echo $queryBase; ?>page=<?php echo $i; ?>"><?php echo $i; ?></a>
                    <?php }
                    if ($currentPage < $totalPages) { ?>
                        <a class="tg-page-link" href="<?php echo $basePageUrl; ?>?<?php echo $queryBase; ?>page=<?php echo $currentPage + 1; ?>">
                            <?php echo bloggy_icon('bs', 'chevron-right', '16', 'currentColor'); ?>
                        </a>
                    <?php } ?>
                </div>
            <?php } ?>
        <?php } ?>
    </div>
</div>

<script>
(function () {
    'use strict';

    var baseUrl = <?php echo json_encode(BASE_URL, JSON_UNESCAPED_SLASHES); ?>;

    function updateHeaderCounter(count) {
        var badge = document.querySelector('[data-notif-count]');
        if (!badge) {
            return;
        }
        if (count > 0) {
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = false;
        } else {
            badge.hidden = true;
        }

        var profileBadge = document.querySelector('.tg-notif-btn__count');
        if (profileBadge) {
            if (count > 0) {
                profileBadge.textContent = count > 99 ? '99+' : String(count);
                profileBadge.hidden = false;
            } else {
                profileBadge.hidden = true;
            }
        }
    }

    function markRead(id) {
        return fetch(baseUrl + '/notifications/read/' + encodeURIComponent(id), {
            method: 'POST',
            headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json();
        });
    }

    document.addEventListener('click', function (event) {
        var readBtn = event.target.closest('[data-notif-read]');
        if (readBtn) {
            event.preventDefault();
            var id = readBtn.getAttribute('data-notif-read');
            var item = readBtn.closest('.tg-notif-item');

            markRead(id).then(function (data) {
                if (data && data.success) {
                    item.classList.remove('is-unread');
                    readBtn.remove();
                    updateHeaderCounter(data.unread_count || 0);
                }
            }).catch(function () {});
            return;
        }

        var readAll = event.target.closest('#notif-read-all');
        if (readAll) {
            event.preventDefault();
            fetch(baseUrl + '/notifications/read-all', {
                method: 'POST',
                headers: {'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json'},
                credentials: 'same-origin'
            }).then(function (response) {
                return response.json();
            }).then(function (data) {
                if (data && data.success) {
                    document.querySelectorAll('.tg-notif-item.is-unread').forEach(function (item) {
                        item.classList.remove('is-unread');
                        var btn = item.querySelector('[data-notif-read]');
                        if (btn) {
                            btn.remove();
                        }
                    });
                    updateHeaderCounter(0);
                    readAll.remove();
                }
            }).catch(function () {});
        }
    });
})();
</script>
