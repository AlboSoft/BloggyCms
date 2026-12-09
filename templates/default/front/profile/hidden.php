<?php

$hiddenMode = $hiddenMode ?? 'profile';
?>
<div class="tg-page tg-hidden-page">
    <div class="tg-container">
        <div class="tg-card tg-hidden-card">
            <div class="tg-card-body">
                <div class="tg-hidden-card__icon">
                    <?php echo bloggy_icon('bs', 'eye-slash', '28', 'currentColor'); ?>
                </div>

                <h1 class="tg-hidden-card__title">
                    <?php echo $hiddenMode === 'list'
                        ? LANG_TEMPLATE_PROFILE_HIDDEN_LIST_TITLE
                        : LANG_TEMPLATE_PROFILE_HIDDEN_TITLE; ?>
                </h1>

                <p class="tg-hidden-card__text">
                    <?php echo $hiddenMode === 'list'
                        ? LANG_TEMPLATE_PROFILE_HIDDEN_LIST_TEXT
                        : LANG_TEMPLATE_PROFILE_HIDDEN_TEXT; ?>
                </p>

                <div class="tg-hidden-card__actions">
                    <a href="<?php echo BASE_URL; ?>/posts" class="tg-btn tg-btn-primary">
                        <?php echo bloggy_icon('bs', 'newspaper', '14', 'currentColor', 'tg-mr-1'); ?>
                        <?php echo LANG_TEMPLATE_PROFILE_HIDDEN_TO_POSTS; ?>
                    </a>
                    <?php if (empty($_SESSION['user_id'])) { ?>
                        <a href="<?php echo BASE_URL; ?>/login" class="tg-btn tg-btn-outline">
                            <?php echo bloggy_icon('bs', 'box-arrow-in-right', '14', 'currentColor', 'tg-mr-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_HIDDEN_LOGIN; ?>
                        </a>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>
