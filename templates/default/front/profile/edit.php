<?php

$bioMaxLength = 500;
?>

<div class="tg-profile-edit">
    <div class="tg-container">

        <div class="tg-card">
            <div class="tg-card-header">
                <h1 class="tg-card-title">
                    <?php echo bloggy_icon('bs', 'pencil-square', '24', 'currentColor', 'tg-mr-2'); ?>
                    <?php echo LANG_TEMPLATE_PROFILE_EDIT_TITLE; ?>
                </h1>
                <a href="<?php echo BASE_URL; ?>/profile/<?php echo html($user['username']); ?>" class="btn btn-outline-secondary btn-sm">
                    <?php echo bloggy_icon('bs', 'arrow-left', '14', 'currentColor', 'me-1'); ?>
                    <?php echo LANG_TEMPLATE_PROFILE_EDIT_BACK_BTN; ?>
                </a>
            </div>

            <div class="tg-card-body">
                <?php if (isset($_SESSION['error_message'])) { ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo html($_SESSION['error_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php } ?>

                <?php if (isset($_SESSION['success_message'])) { ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo html($_SESSION['success_message']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php } ?>

                <ul class="nav nav-tabs mb-4" id="profileTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="profile-info-tab" data-bs-toggle="tab" data-bs-target="#profile-info" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'person', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_INFO_TAB; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-cover-tab" data-bs-toggle="tab" data-bs-target="#profile-cover" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'image', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_TAB; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-privacy-tab" data-bs-toggle="tab" data-bs-target="#profile-privacy" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'shield-lock', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_PRIVACY_TAB; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-password-tab" data-bs-toggle="tab" data-bs-target="#profile-password" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'key', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_PASSWORD_TAB; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-sessions-tab" data-bs-toggle="tab" data-bs-target="#profile-sessions" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'laptop', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_SESSIONS_TAB; ?>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="profile-additional-tab" data-bs-toggle="tab" data-bs-target="#profile-additional" type="button" role="tab">
                            <?php echo bloggy_icon('bs', 'gear', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_ADDITIONAL_TAB; ?>
                        </button>
                    </li>
                </ul>

                <?php if (($user['status'] ?? 'active') === 'banned') { ?>
                    <div class="alert alert-warning d-flex align-items-start">
                        <?php echo bloggy_icon('bs', 'slash-circle', '16', 'currentColor', 'me-2'); ?>
                        <div><?php echo LANG_TEMPLATE_PROFILE_EDIT_BANNED_NOTICE; ?></div>
                    </div>
                <?php } ?>

                <form method="POST" action="<?php echo BASE_URL; ?>/profile/update" enctype="multipart/form-data" id="profile-form">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <input type="hidden" name="action_type" id="action_type" value="update_profile">

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="profile-info" role="tabpanel">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="tg-profile-avatar-section text-center">
                                        <div class="tg-profile-avatar-preview">
                                            <?php if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') { ?>
                                                <img src="<?php echo BASE_URL; ?>/uploads/avatars/<?php echo html($user['avatar']); ?>"
                                                     alt="<?php echo LANG_TEMPLATE_PROFILE_EDIT_AVATAR_ALT; ?>"
                                                     id="avatar-preview"
                                                     class="avatar-preview-img">
                                            <?php } else { ?>
                                                <div class="avatar-placeholder avatar-preview-placeholder" id="avatar-preview">
                                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                </div>
                                            <?php } ?>
                                        </div>

                                        <div class="mt-3">
                                            <label class="btn btn-outline-primary btn-sm">
                                                <?php echo bloggy_icon('bs', 'cloud-upload', '14', 'currentColor', 'me-1'); ?>
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_UPLOAD_AVATAR_BTN; ?>
                                                <input type="file"
                                                       name="avatar"
                                                       accept="image/jpeg,image/png,image/gif,image/webp"
                                                       class="d-none"
                                                       onchange="previewAvatar(this)">
                                            </label>
                                            <p class="text-muted small mt-2">
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_AVATAR_HINT; ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-8">
                                    <div class="mb-3">
                                        <label class="form-label" for="profile-username"><?php echo LANG_TEMPLATE_PROFILE_EDIT_USERNAME_LABEL; ?></label>
                                        <div class="input-group tg-input-group-icon">
                                            <span class="input-group-text"><?php echo bloggy_icon('bs', 'person', '16', 'currentColor'); ?></span>
                                            <input type="text"
                                                   class="form-control"
                                                   id="profile-username"
                                                   value="<?php echo html($user['username']); ?>"
                                                   disabled>
                                        </div>
                                        <div class="form-text text-muted">
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_USERNAME_HINT; ?>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="profile-display-name"><?php echo LANG_TEMPLATE_PROFILE_EDIT_DISPLAY_NAME_LABEL; ?></label>
                                        <div class="input-group tg-input-group-icon">
                                            <span class="input-group-text"><?php echo bloggy_icon('bs', 'person-badge', '16', 'currentColor'); ?></span>
                                            <input type="text"
                                                   class="form-control"
                                                   id="profile-display-name"
                                                   name="display_name"
                                                   value="<?php echo html($user['display_name'] ?? ''); ?>"
                                                   placeholder="<?php echo LANG_TEMPLATE_PROFILE_EDIT_DISPLAY_NAME_PLACEHOLDER; ?>">
                                        </div>
                                        <div class="form-text text-muted">
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_DISPLAY_NAME_HINT; ?>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="profile-email"><?php echo LANG_TEMPLATE_PROFILE_EDIT_EMAIL_LABEL; ?> <span class="text-danger">*</span></label>
                                        <div class="input-group tg-input-group-icon">
                                            <span class="input-group-text"><?php echo bloggy_icon('bs', 'envelope', '16', 'currentColor'); ?></span>
                                            <input type="email"
                                                   class="form-control"
                                                   id="profile-email"
                                                   name="email"
                                                   value="<?php echo html($user['email']); ?>"
                                                   required>
                                        </div>
                                        <div class="form-text text-muted">
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_EMAIL_HINT; ?>
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="profile-website"><?php echo LANG_TEMPLATE_PROFILE_EDIT_WEBSITE_LABEL; ?></label>
                                        <div class="input-group tg-input-group-icon">
                                            <span class="input-group-text"><?php echo bloggy_icon('bs', 'globe2', '16', 'currentColor'); ?></span>
                                            <input type="url"
                                                   class="form-control"
                                                   id="profile-website"
                                                   name="website"
                                                   value="<?php echo html($user['website'] ?? ''); ?>"
                                                   placeholder="https://example.com">
                                        </div>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label" for="profile-bio">
                                            <?php echo bloggy_icon('bs', 'card-text', '16', 'currentColor', 'tg-mr-1'); ?>
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_BIO_LABEL; ?>
                                        </label>
                                        <div class="tg-bio-wrapper">
                                            <span class="tg-bio-counter" id="bio-counter" aria-live="polite"><?php echo $bioMaxLength; ?></span>
                                            <textarea class="form-control tg-bio-textarea"
                                                      id="profile-bio"
                                                      name="bio"
                                                      rows="5"
                                                      maxlength="<?php echo $bioMaxLength; ?>"
                                                      placeholder="<?php echo LANG_TEMPLATE_PROFILE_EDIT_BIO_PLACEHOLDER; ?>"><?php echo html($user['bio'] ?? ''); ?></textarea>
                                        </div>
                                        <div class="form-text text-muted">
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_BIO_HINT; ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($customFields)) { ?>
                                        <hr class="my-4">
                                        <h4 class="mb-3"><?php echo LANG_TEMPLATE_PROFILE_EDIT_ADDITIONAL_INFO_TITLE; ?></h4>

                                        <?php foreach ($customFields as $field) {
                                            $config = json_decode($field['config'] ?? '{}', true);
                                            $isRequired = (bool)$field['is_required'];
                                            $requiredMark = $isRequired ? ' <span class="text-danger">*</span>' : '';
                                        ?>
                                            <div class="mb-3">
                                                <label class="form-label"><?php echo html($field['name']); ?><?php echo $requiredMark; ?></label>
                                                <?php 
                                                echo $fieldManager->renderFieldInput(
                                                    $field['type'],
                                                    $field['system_name'],
                                                    $field['value'],
                                                    $config,
                                                    'user',
                                                    $user['id']
                                                );
                                                ?>
                                                <?php if (!empty($field['description'])) { ?>
                                                    <div class="form-text text-muted"><?php echo html($field['description']); ?></div>
                                                <?php } ?>
                                            </div>
                                        <?php } ?>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="profile-cover" role="tabpanel">
                            <div class="row">
                                <div class="col-12">
                                    <h4 class="mb-1"><?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_TITLE; ?></h4>
                                    <p class="text-muted small mb-3"><?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_HINT; ?></p>

                                    <?php
                                    $coverImage = !empty($user['cover_image']) ? $user['cover_image'] : '';
                                    $coverX = (int)($user['cover_x'] ?? 0);
                                    $coverY = (int)($user['cover_y'] ?? 0);
                                    $coverZoom = (int)($user['cover_zoom'] ?? 100);
                                    if ($coverZoom < 100) { $coverZoom = 100; }
                                    ?>

                                    <div class="tg-cover-editor">
                                        <div class="tg-cover-frame<?php echo $coverImage ? '' : ' is-empty'; ?>" id="cover-frame">
                                            <img id="cover-image"
                                                 src="<?php echo $coverImage ? BASE_URL . '/uploads/covers/' . html($coverImage) : ''; ?>"
                                                 alt=""
                                                 style="--cover-x: <?php echo $coverX; ?>%; --cover-y: <?php echo $coverY; ?>%; --cover-zoom: <?php echo $coverZoom / 100; ?>;">
                                            <div class="tg-cover-frame__empty" id="cover-empty">
                                                <?php echo bloggy_icon('bs', 'image', '22', 'currentColor'); ?>
                                                <span><?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_EMPTY; ?></span>
                                            </div>
                                        </div>

                                        <div class="tg-cover-controls">
                                            <label class="btn btn-outline-primary btn-sm mb-0">
                                                <?php echo bloggy_icon('bs', 'cloud-upload', '14', 'currentColor', 'me-1'); ?>
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_UPLOAD; ?>
                                                <input type="file" name="cover" id="cover-input" class="d-none"
                                                       accept="image/jpeg,image/png,image/webp">
                                            </label>

                                            <div class="tg-cover-zoom">
                                                <label class="form-label small mb-1" for="cover-zoom">
                                                    <?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_ZOOM; ?>
                                                </label>
                                                <input type="range" class="form-range" id="cover-zoom"
                                                       min="100" max="250" step="1" value="<?php echo $coverZoom; ?>">
                                            </div>

                                            <button type="button" class="btn btn-outline-secondary btn-sm" id="cover-reset">
                                                <?php echo bloggy_icon('bs', 'arrow-counterclockwise', '14', 'currentColor', 'me-1'); ?>
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_RESET; ?>
                                            </button>

                                            <?php if ($coverImage) { ?>
                                                <div class="form-check ms-2">
                                                    <input class="form-check-input" type="checkbox" name="remove_cover" value="1" id="cover-remove">
                                                    <label class="form-check-label small" for="cover-remove">
                                                        <?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_REMOVE; ?>
                                                    </label>
                                                </div>
                                            <?php } ?>
                                        </div>

                                        <p class="form-text mb-0"><?php echo LANG_TEMPLATE_PROFILE_EDIT_COVER_DRAG_HINT; ?></p>
                                    </div>

                                    <input type="hidden" name="cover_x" id="cover-x" value="<?php echo $coverX; ?>">
                                    <input type="hidden" name="cover_y" id="cover-y" value="<?php echo $coverY; ?>">
                                    <input type="hidden" name="cover_zoom" id="cover-zoom-value" value="<?php echo $coverZoom; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="profile-privacy" role="tabpanel">
                            <div class="row">
                                <div class="col-12">
                                    <h4 class="mb-1"><?php echo LANG_TEMPLATE_PROFILE_EDIT_PRIVACY_TITLE; ?></h4>
                                    <p class="text-muted small mb-4"><?php echo LANG_TEMPLATE_PROFILE_EDIT_PRIVACY_HINT; ?></p>

                                    <div class="tg-privacy-option">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                   id="profile-hide-members" name="profile_hide_members" value="1"
                                                   <?php echo !empty($user['profile_hide_members']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="profile-hide-members">
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_HIDE_MEMBERS; ?>
                                            </label>
                                        </div>
                                        <div class="form-text mt-1"><?php echo LANG_TEMPLATE_PROFILE_EDIT_HIDE_MEMBERS_HINT; ?></div>
                                    </div>

                                    <div class="tg-privacy-option">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch"
                                                   id="profile-hide-guests" name="profile_hide_guests" value="1"
                                                   <?php echo !empty($user['profile_hide_guests']) ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="profile-hide-guests">
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_HIDE_GUESTS; ?>
                                            </label>
                                        </div>
                                        <div class="form-text mt-1"><?php echo LANG_TEMPLATE_PROFILE_EDIT_HIDE_GUESTS_HINT; ?></div>
                                    </div>

                                    <?php if (!empty($user['profile_hide_members']) || !empty($user['profile_hide_guests'])) { ?>
                                        <div class="alert alert-info mt-4 mb-0">
                                            <?php echo bloggy_icon('bs', 'info-circle', '16', 'currentColor', 'me-2'); ?>
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_PRIVACY_ACTIVE_NOTE; ?>
                                        </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="profile-password" role="tabpanel">
                            <div class="row">
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        <?php echo bloggy_icon('bs', 'info-circle', '16', 'currentColor', 'me-1'); ?>
                                        <?php echo LANG_TEMPLATE_PROFILE_EDIT_PASSWORD_INFO; ?>
                                    </div>

                                    <div class="mb-3">
                                        <label class="form-label"><?php echo LANG_TEMPLATE_PROFILE_EDIT_CURRENT_PASSWORD_LABEL; ?></label>
                                        <input type="password"
                                               class="form-control"
                                               name="current_password"
                                               autocomplete="current-password">
                                        <div class="form-text text-muted">
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_CURRENT_PASSWORD_HINT; ?>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label"><?php echo LANG_TEMPLATE_PROFILE_EDIT_NEW_PASSWORD_LABEL; ?></label>
                                                <input type="password"
                                                       class="form-control"
                                                       name="new_password"
                                                       id="new_password"
                                                       autocomplete="new-password">
                                                <div class="form-text text-muted">
                                                    <?php echo LANG_TEMPLATE_PROFILE_EDIT_NEW_PASSWORD_HINT; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="mb-3">
                                                <label class="form-label"><?php echo LANG_TEMPLATE_PROFILE_EDIT_CONFIRM_PASSWORD_LABEL; ?></label>
                                                <input type="password"
                                                       class="form-control"
                                                       id="confirm_password"
                                                       autocomplete="new-password">
                                                <div class="invalid-feedback">
                                                    <?php echo LANG_TEMPLATE_PROFILE_EDIT_PASSWORD_MISMATCH_ERROR; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="profile-sessions" role="tabpanel">
                            <div class="row">
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        <?php echo bloggy_icon('bs', 'info-circle', '16', 'currentColor', 'me-1'); ?>
                                        <?php echo LANG_TEMPLATE_PROFILE_EDIT_SESSIONS_INFO; ?>
                                    </div>

                                    <div class="sessions-list" id="sessions-list">
                                        <div class="text-center py-4">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden"><?php echo LANG_TEMPLATE_PROFILE_EDIT_LOADING_TEXT; ?></span>
                                            </div>
                                            <p class="mt-2"><?php echo LANG_TEMPLATE_PROFILE_EDIT_LOADING_SESSIONS; ?></p>
                                        </div>
                                    </div>

                                    <div class="mt-3">
                                        <button type="button" class="btn btn-outline-danger btn-sm" id="terminate-all-sessions">
                                            <?php echo bloggy_icon('bs', 'x-circle', '14', 'currentColor', 'me-1'); ?>
                                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_ALL_BTN; ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="profile-additional" role="tabpanel">
                            <div class="row">
                                <div class="col-12">
                                    <div class="alert alert-danger">
                                        <?php echo bloggy_icon('bs', 'exclamation-triangle', '16', 'currentColor', 'me-1'); ?>
                                        <strong><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_WARNING_TITLE; ?></strong>
                                        <?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_WARNING_TEXT; ?>
                                    </div>

                                    <div class="card border-danger">
                                        <div class="card-header bg-danger text-white">
                                            <strong><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ACCOUNT_TITLE; ?></strong>
                                        </div>
                                        <div class="card-body">
                                            <p><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_DESCRIPTION; ?></p>
                                            <ul>
                                                <li><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ITEM_1; ?></li>
                                                <li><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ITEM_2; ?></li>
                                                <li><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ITEM_3; ?></li>
                                                <li><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ITEM_4; ?></li>
                                            </ul>
                                            <p class="text-muted small">
                                                <strong><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_NOTE_TITLE; ?></strong>
                                                <?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_NOTE_TEXT; ?>
                                            </p>

                                            <div class="mt-4">
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input" type="checkbox" id="confirm-delete">
                                                    <label class="form-check-label" for="confirm-delete">
                                                        <?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_CONFIRM_LABEL; ?>
                                                    </label>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label" for="delete-password"><?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_PASSWORD_LABEL; ?></label>
                                                    <input type="password"
                                                           class="form-control"
                                                           id="delete-password"
                                                           autocomplete="current-password"
                                                           disabled
                                                           placeholder="<?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_PASSWORD_PLACEHOLDER; ?>">
                                                </div>

                                                <button type="button" class="btn btn-danger" id="delete-account-btn" disabled>
                                                    <?php echo bloggy_icon('bs', 'trash', '16', 'currentColor', 'me-1'); ?>
                                                    <?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ACCOUNT_BTN; ?>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tg-form-actions mt-4">
                        <button type="submit" class="btn btn-primary" id="submit-btn">
                            <?php echo bloggy_icon('bs', 'check-lg', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_SAVE_BTN; ?>
                        </button>
                        <a href="<?php echo BASE_URL; ?>/profile/<?php echo html($user['username']); ?>" class="btn btn-outline-secondary" id="back-to-profile-btn">
                            <?php echo bloggy_icon('bs', 'arrow-left', '16', 'currentColor', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_BACK_BTN; ?>
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function previewAvatar(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById('avatar-preview');
            if (preview.tagName === 'IMG') {
                preview.src = e.target.result;
            } else {
                const img = document.createElement('img');
                img.src = e.target.result;
                img.id = 'avatar-preview';
                img.className = 'avatar-preview-img';
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = 'cover';
                preview.parentNode.replaceChild(img, preview);
            }
        };
        reader.readAsDataURL(input.files[0]);
    }
}

document.addEventListener('DOMContentLoaded', function() {
    const bioField = document.getElementById('profile-bio');
    const bioCounter = document.getElementById('bio-counter');

    if (bioField && bioCounter) {
        const bioMax = parseInt(bioField.getAttribute('maxlength'), 10) || 500;
        const updateBioCounter = function() {
            const left = bioMax - bioField.value.length;
            bioCounter.textContent = left;
            bioCounter.classList.toggle('is-low', left <= 50);
        };
        bioField.addEventListener('input', updateBioCounter);
        updateBioCounter();
    }

    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const submitBtn = document.getElementById('submit-btn');
    const actionType = document.getElementById('action_type');

    function validatePassword() {
        if (newPassword && confirmPassword) {
            if (newPassword.value !== confirmPassword.value) {
                confirmPassword.classList.add('is-invalid');
                return false;
            } else {
                confirmPassword.classList.remove('is-invalid');
                return true;
            }
        }
        return true;
    }

    if (newPassword && confirmPassword) {
        newPassword.addEventListener('input', validatePassword);
        confirmPassword.addEventListener('input', validatePassword);

        submitBtn.addEventListener('click', function(e) {
            if (newPassword.value && newPassword.value !== confirmPassword.value) {
                e.preventDefault();
                confirmPassword.classList.add('is-invalid');
                alert('<?php echo LANG_TEMPLATE_PROFILE_EDIT_PASSWORD_MISMATCH_ALERT; ?>');
            }
        });
    }

    function loadSessions() {
        fetch('<?php echo BASE_URL; ?>/profile/sessions')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    renderSessions(data.sessions);
                }
            })
            .catch(error => {
                document.getElementById('sessions-list').innerHTML = `
                    <div class="alert alert-warning">
                        <?php echo LANG_TEMPLATE_PROFILE_EDIT_SESSIONS_LOAD_ERROR; ?>
                    </div>
                `;
            });
    }

    function renderSessions(sessions) {
        const container = document.getElementById('sessions-list');
        if (!sessions || sessions.length === 0) {
            container.innerHTML = '<div class="text-center py-4 text-muted"><?php echo LANG_TEMPLATE_PROFILE_EDIT_NO_SESSIONS; ?></div>';
            return;
        }

        let html = '';
        sessions.forEach(session => {
            const isCurrent = session.is_current;
            html += `
                <div class="session-item ${isCurrent ? 'session-current' : ''}">
                    <div class="session-info">
                        <div class="session-icon">
                            <?php echo bloggy_icon('bs', 'laptop', '20', 'var(--tg-text-secondary)'); ?>
                        </div>
                        <div class="session-details">
                            <div class="session-device">
                                ${session.device || '<?php echo LANG_TEMPLATE_PROFILE_EDIT_UNKNOWN_DEVICE; ?>'}
                                ${isCurrent ? '<span class="current-badge ms-2"><?php echo LANG_TEMPLATE_PROFILE_EDIT_CURRENT_BADGE; ?></span>' : ''}
                            </div>
                            <div class="session-meta">
                                ${session.ip ? `IP: ${session.ip} • ` : ''}<?php echo LANG_TEMPLATE_PROFILE_EDIT_LAST_ACTIVITY_LABEL; ?> ${session.last_activity}
                            </div>
                        </div>
                    </div>
                    ${!isCurrent ? `
                        <button type="button" class="btn btn-sm btn-outline-danger terminate-session" data-session-id="${session.id}">
                            <?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_BTN; ?>
                        </button>
                    ` : ''}
                </div>
            `;
        });

        container.innerHTML = html;

        document.querySelectorAll('.terminate-session').forEach(btn => {
            btn.addEventListener('click', function() {
                const sessionId = this.dataset.sessionId;
                if (confirm('<?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_CONFIRM; ?>')) {
                    terminateSession(sessionId);
                }
            });
        });
    }

    function terminateSession(sessionId) {
        fetch('<?php echo BASE_URL; ?>/profile/terminate-session', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ session_id: sessionId, csrf_token: '<?php echo $csrf_token; ?>' })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadSessions();
            } else {
                alert(data.message || '<?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_ERROR; ?>');
            }
        })
        .catch(error => {
            alert('<?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_ERROR; ?>');
        });
    }

    document.getElementById('terminate-all-sessions')?.addEventListener('click', function() {
        if (confirm('<?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_ALL_CONFIRM; ?>')) {
            fetch('<?php echo BASE_URL; ?>/profile/terminate-all-sessions', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ csrf_token: '<?php echo $csrf_token; ?>' })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadSessions();
                } else {
                    alert(data.message || '<?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_ALL_ERROR; ?>');
                }
            })
            .catch(error => {
                alert('<?php echo LANG_TEMPLATE_PROFILE_EDIT_TERMINATE_ALL_ERROR; ?>');
            });
        }
    });

    const deleteCheckbox = document.getElementById('confirm-delete');
    const deletePassword = document.getElementById('delete-password');
    const deleteBtn = document.getElementById('delete-account-btn');

    if (deleteCheckbox && deletePassword && deleteBtn) {
        function checkDeleteForm() {
            deleteBtn.disabled = !(deleteCheckbox.checked && deletePassword.value.length > 0);
        }

        function toggleDeleteConfirm() {
            const enabled = deleteCheckbox.checked;
            deletePassword.disabled = !enabled;

            if (!enabled) {
                deletePassword.value = '';
            } else {
                deletePassword.focus();
            }

            checkDeleteForm();
        }

        toggleDeleteConfirm();

        deleteCheckbox.addEventListener('change', toggleDeleteConfirm);
        deletePassword.addEventListener('input', checkDeleteForm);

        deleteBtn.addEventListener('click', function() {
            if (confirm('<?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_FINAL_CONFIRM; ?>')) {
                fetch('<?php echo BASE_URL; ?>/profile/delete', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        password: deletePassword.value,
                        csrf_token: '<?php echo $csrf_token; ?>'
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('<?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_SUCCESS; ?>');
                        window.location.href = '<?php echo BASE_URL; ?>';
                    } else {
                        alert(data.message || '<?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ERROR; ?>');
                    }
                })
                .catch(error => {
                    alert('<?php echo LANG_TEMPLATE_PROFILE_EDIT_DELETE_ERROR; ?>');
                });
            }
        });
    }

    const sessionsTab = document.getElementById('profile-sessions-tab');
    if (sessionsTab) {
        sessionsTab.addEventListener('shown.bs.tab', function() {
            loadSessions();
        });
    }

    loadSessions();
});

(function() {
    const frame = document.getElementById('cover-frame');
    const image = document.getElementById('cover-image');
    const input = document.getElementById('cover-input');
    const zoomInput = document.getElementById('cover-zoom');
    const xInput = document.getElementById('cover-x');
    const yInput = document.getElementById('cover-y');
    const zoomValue = document.getElementById('cover-zoom-value');
    const resetBtn = document.getElementById('cover-reset');
    const removeCheckbox = document.getElementById('cover-remove');

    if (!frame || !image || !input) {
        return;
    }

    let posX = parseInt(xInput.value, 10) || 0;
    let posY = parseInt(yInput.value, 10) || 0;
    let zoom = parseInt(zoomValue.value, 10) || 100;
    let dragging = false;
    let startX = 0;
    let startY = 0;
    let originX = 0;
    let originY = 0;

    function shiftLimit() {
        return Math.max(0, Math.floor((zoom - 100) / 2));
    }

    function clamp(value) {
        const limit = shiftLimit();
        return Math.max(-limit, Math.min(limit, value));
    }

    function apply() {
        posX = clamp(posX);
        posY = clamp(posY);
        image.style.setProperty('--cover-x', posX + '%');
        image.style.setProperty('--cover-y', posY + '%');
        image.style.setProperty('--cover-zoom', (zoom / 100).toString());
        xInput.value = posX;
        yInput.value = posY;
        zoomValue.value = zoom;
        if (zoomInput) {
            zoomInput.value = zoom;
        }
    }

    function hasImage() {
        return image.getAttribute('src') !== '' && !frame.classList.contains('is-empty');
    }

    input.addEventListener('change', function() {
        const file = input.files && input.files[0];
        if (!file) {
            return;
        }

        if (file.type.indexOf('image/') !== 0) {
            return;
        }

        const reader = new FileReader();
        reader.onload = function(event) {
            image.src = event.target.result;
            frame.classList.remove('is-empty');
            posX = 0;
            posY = 0;
            zoom = 100;
            apply();
        };
        reader.readAsDataURL(file);
    });

    if (zoomInput) {
        zoomInput.addEventListener('input', function() {
            zoom = parseInt(zoomInput.value, 10) || 100;
            apply();
        });

        zoomInput.addEventListener('change', function() {
            zoom = parseInt(zoomInput.value, 10) || 100;
            apply();
        });
    }

    resetBtn.addEventListener('click', function() {
        posX = 0;
        posY = 0;
        zoom = 100;
        apply();
    });

    frame.addEventListener('pointerdown', function(event) {
        if (!hasImage()) {
            return;
        }

        dragging = true;
        startX = event.clientX;
        startY = event.clientY;
        originX = posX;
        originY = posY;
        frame.setPointerCapture(event.pointerId);
    });

    frame.addEventListener('pointermove', function(event) {
        if (!dragging) {
            return;
        }

        const rect = frame.getBoundingClientRect();
        const dx = ((event.clientX - startX) / rect.width) * 100;
        const dy = ((event.clientY - startY) / rect.height) * 100;

        posX = clamp(Math.round(originX + dx));
        posY = clamp(Math.round(originY + dy));
        apply();
    });

    function stopDrag() {
        dragging = false;
    }

    frame.addEventListener('pointerup', stopDrag);
    frame.addEventListener('pointercancel', stopDrag);

    if (removeCheckbox) {
        removeCheckbox.addEventListener('change', function() {
            if (removeCheckbox.checked) {
                frame.classList.add('is-empty');
            } else if (image.getAttribute('src')) {
                frame.classList.remove('is-empty');
            }
        });
    }

    apply();
})();
</script>