<?php

front_inline_css('
.notif-fail { max-width: 640px; margin: 0 auto; padding: 40px 24px; text-align: center; background: var(--tg-surface); border: 1px solid var(--tg-border); border-radius: var(--tg-radius-lg); }
.notif-fail__icon { display: flex; align-items: center; justify-content: center; width: 60px; height: 60px; margin: 0 auto 16px; color: var(--tg-text-secondary); background: var(--tg-bg); border-radius: 50%; }
.notif-fail__title { margin: 0 0 8px; font-size: 20px; font-weight: 600; color: var(--tg-text); }
.notif-fail__text { margin: 0 0 20px; font-size: 14px; color: var(--tg-text-secondary); }
.notif-fail__btn { display: inline-flex; align-items: center; gap: 6px; height: 38px; padding: 0 16px; font-size: 14px; font-weight: 500; color: #fff; text-decoration: none; background: var(--tg-primary); border-radius: var(--tg-radius-sm); transition: var(--tg-transition); }
.notif-fail__btn:hover { opacity: .92; color: #fff; }
.notif-fail__details { margin-top: 20px; padding: 14px 16px; text-align: left; background: var(--tg-bg); border: 1px solid var(--tg-border); border-radius: var(--tg-radius-sm); }
.notif-fail__details-label { font-size: 12px; color: var(--tg-text-secondary); margin-bottom: 6px; }
.notif-fail__details pre { margin: 0; font-size: 12px; line-height: 1.5; white-space: pre-wrap; word-break: break-word; color: var(--tg-text-secondary); }
');
?>

<div class="tg-page">
    <div class="tg-container">
        <div class="notif-fail">
            <div class="notif-fail__icon" aria-hidden="true">
                <?php echo bloggy_icon('bs', 'exclamation-triangle', '28', 'currentColor'); ?>
            </div>
            <h1 class="notif-fail__title"><?php echo LANG_ACTION_NOTIFICATIONS_FRONTINDEX_FAILURE_TITLE; ?></h1>
            <p class="notif-fail__text"><?php echo LANG_ACTION_NOTIFICATIONS_FRONTINDEX_FAILURE_TEXT; ?></p>
            <a href="<?php echo BASE_URL; ?>" class="notif-fail__btn">
                <?php echo bloggy_icon('bs', 'arrow-left', '16', 'currentColor'); ?>
                <?php echo LANG_ACTION_NOTIFICATIONS_FRONTINDEX_FAILURE_BACK; ?>
            </a>

            <?php if (!empty($errorMessage)) { ?>
                <div class="notif-fail__details">
                    <div class="notif-fail__details-label"><?php echo LANG_ACTION_NOTIFICATIONS_FRONTINDEX_FAILURE_DETAILS; ?></div>
                    <pre><?php echo html($errorMessage); ?></pre>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
