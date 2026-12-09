<?php

front_css('templates/default/admin/assets/css/controllers/post-blocks.css');
front_css('templates/default/admin/assets/css/controllers/post-builder.css');
front_js('templates/default/admin/assets/js/controllers/post-builder.js');
front_js('templates/default/admin/assets/js/controllers/tags-autocomplete.js');
front_js('templates/default/admin/assets/js/controllers/image-upload.js');

$isEdit = !empty($isEdit);
$post = $post ?? [];
$postId = (int)($post['id'] ?? 0);
$canPublishWithoutModeration = !empty($canPublishWithoutModeration);

$featuredImage = !empty($post['featured_image']) ? $post['featured_image'] : '';
$featuredImageUrl = $featuredImage !== '' ? BASE_URL . '/uploads/images/' . html($featuredImage) : '';

$formAction = $isEdit
    ? BASE_URL . '/post/edit/' . $postId
    : BASE_URL . '/post/create';

$currentStatus = $post['status'] ?? 'draft';
$isDraftLike = in_array($currentStatus, ['draft', 'rejected'], true);
$isPublished = $currentStatus === 'published';

$publishLabel = $canPublishWithoutModeration
    ? LANG_TEMPLATE_POSTS_FRONT_FORM_PUBLISH
    : LANG_TEMPLATE_POSTS_FRONT_FORM_SUBMIT_REVIEW;
?>

<div class="tg-page tg-editor-page">
    <div class="tg-container">

        <div class="tg-editor-head">
            <div>
                <h1 class="tg-editor-head__title"><?php echo $isEdit ? LANG_TEMPLATE_POSTS_FRONT_FORM_EDIT_TITLE : LANG_TEMPLATE_POSTS_FRONT_FORM_CREATE_TITLE; ?></h1>
                <p class="tg-editor-head__subtitle">
                    <?php echo $canPublishWithoutModeration ? LANG_TEMPLATE_POSTS_FRONT_FORM_MODERATION_NOT_REQUIRED : LANG_TEMPLATE_POSTS_FRONT_FORM_MODERATION_REQUIRED; ?>
                </p>
            </div>
            <a href="<?php echo BASE_URL; ?>/post/my" class="tg-btn tg-btn-outline">
                <?php echo bloggy_icon('bs', 'arrow-left', '14', 'currentColor', 'tg-mr-1'); ?>
                <?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_MY_POSTS; ?>
            </a>
        </div>

        <?php if ($isEdit && $currentStatus === 'rejected' && !empty($post['moderation_reason'])) { ?>
            <div class="tg-editor-alert tg-editor-alert--danger">
                <div class="tg-editor-alert__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_REJECTED_TITLE; ?></div>
                <div class="tg-editor-alert__text"><?php echo nl2br(html($post['moderation_reason'])); ?></div>
            </div>
        <?php } elseif ($isEdit && $currentStatus === 'pending') { ?>
            <div class="tg-editor-alert">
                <?php echo bloggy_icon('bs', 'hourglass-split', '16', 'currentColor', 'tg-mr-1'); ?>
                <?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_PENDING_NOTICE; ?>
            </div>
        <?php } ?>

        <form method="post" id="post-form" action="<?php echo $formAction; ?>" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?php echo html($csrfToken ?? ''); ?>">
            <input type="hidden" name="uploaded_image_path" id="uploaded-image-path" value="">
            <input type="hidden" name="uploaded_image_url" id="uploaded-image-url" value="">

            <div class="tg-editor-layout">
                <div class="tg-editor-main">

                    <section class="tg-card tg-editor-card">
                        <div class="tg-card-body">
                            <label class="form-label" for="post-title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_TITLE_LABEL; ?></label>
                            <input type="text" class="form-control form-control-lg" id="post-title" name="title"
                                   value="<?php echo html($post['title'] ?? ''); ?>" required maxlength="255">

                            <label class="form-label mt-4" for="post-short-description"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_SHORT_DESC_LABEL; ?></label>
                            <textarea class="form-control" id="post-short-description" name="short_description" rows="3"
                                      placeholder="<?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_SHORT_DESC_PLACEHOLDER; ?>"><?php echo html($post['short_description'] ?? ''); ?></textarea>
                            <div class="form-text"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_SHORT_DESC_HINT; ?></div>

                            <div class="tg-editor-block-head">
                                <span class="form-label mb-0"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_CONTENT_LABEL; ?></span>
                                <small class="text-muted"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_CONTENT_HINT; ?></small>
                            </div>

                            <div id="post-builder" class="post-builder" data-storage-key="<?php echo $isEdit ? 'post-front-edit-' . $postId : 'post-front-create'; ?>"></div>
                            <input type="hidden" name="post_blocks" id="post_blocks_data"
                                   value="<?php echo html(json_encode($preparedBlocks ?? [], ENT_QUOTES), ENT_QUOTES); ?>">
                        </div>
                    </section>

                    <section class="tg-card tg-editor-card">
                        <div class="tg-card-body">
                            <h2 class="tg-editor-card__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_COVER_TITLE; ?></h2>

                            <div class="image-upload-area tg-editor-upload" id="imageUploadArea">
                                <div class="upload-default<?php echo $featuredImageUrl ? ' d-none' : ''; ?>" id="uploadDefault">
                                    <?php echo bloggy_icon('bs', 'cloud-arrow-up', '36', 'currentColor'); ?>
                                    <p class="mb-2"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_COVER_DRAG; ?></p>
                                    <button type="button" class="tg-btn tg-btn-outline"
                                            onclick="document.getElementById('featured-image-input').click()">
                                        <?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_COVER_SELECT; ?>
                                    </button>
                                    <div class="form-text"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_COVER_HINT; ?></div>
                                </div>

                                <div class="upload-preview<?php echo $featuredImageUrl ? '' : ' d-none'; ?>" id="uploadPreview">
                                    <div class="position-relative d-inline-block">
                                        <img src="<?php echo $featuredImageUrl; ?>" alt="" id="imagePreview"
                                             style="max-height: 240px; max-width: 100%; border-radius: var(--tg-radius-lg);">
                                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 m-1"
                                                onclick="removeImage()" style="border-radius: 50%; width: 30px; height: 30px;">
                                            <?php echo bloggy_icon('bs', 'x', '14', '#fff'); ?>
                                        </button>
                                    </div>
                                    <div class="mt-2"><small class="text-muted" id="fileName"></small></div>
                                </div>

                                <div class="upload-progress mt-3 d-none" id="uploadProgress">
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar" role="progressbar" style="width: 0%" id="progressBar"></div>
                                    </div>
                                    <small class="text-muted mt-1" id="progressText"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_UPLOADING; ?></small>
                                </div>

                                <input type="file" class="d-none" id="featured-image-input" name="featured_image" accept="image/*">
                            </div>
                        </div>
                    </section>

                    <?php if (!empty($customFields)) { ?>
                        <section class="tg-card tg-editor-card">
                            <div class="tg-card-body">
                                <h2 class="tg-editor-card__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_FIELDS_TITLE; ?></h2>

                                <?php
                                $fieldModel = new FieldModel(Database::getInstance());
                                $fieldValues = !empty($isEdit) ? $fieldModel->getFieldValues($postId, 'post') : [];
                                ?>

                                <?php foreach ($customFields as $field) { ?>
                                    <div class="mb-3">
                                        <label class="form-label">
                                            <?php echo html($field['name']); ?>
                                            <?php if (!empty($field['is_required'])) { ?><span class="text-danger">*</span><?php } ?>
                                        </label>
                                        <?php
                                        $config = is_array($field['config']) ? $field['config'] : json_decode($field['config'] ?? '{}', true);
                                        $value = $fieldValues[$field['system_name']] ?? ($config['default_value'] ?? '');
                                        echo $fieldModel->renderFieldInput($field, $value, 'post', $postId);
                                        ?>
                                        <?php if (!empty($field['description'])) { ?>
                                            <div class="form-text"><?php echo html($field['description']); ?></div>
                                        <?php } ?>
                                    </div>
                                <?php } ?>
                            </div>
                        </section>
                    <?php } ?>

                </div>

                <aside class="tg-editor-side">

                    <section class="tg-card tg-editor-card">
                        <div class="tg-card-body">
                            <h2 class="tg-editor-card__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_PUBLISH_TITLE; ?></h2>

                            <button type="submit" class="tg-btn tg-btn-primary tg-btn-block" name="status_action" value="publish">
                                <?php echo bloggy_icon('bs', 'send', '14', 'currentColor', 'tg-mr-1'); ?>
                                <?php echo $publishLabel; ?>
                            </button>

                            <?php if (!$isPublished && $currentStatus !== 'pending') { ?>
                                <button type="submit" class="tg-btn tg-btn-outline tg-btn-block tg-mt-2" name="status_action" value="draft">
                                    <?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_SAVE_DRAFT; ?>
                                </button>
                            <?php } ?>

                            <?php if ($isEdit) { ?>
                                <a class="tg-editor-link" href="<?php echo BASE_URL; ?>/post/<?php echo html($post['slug'] ?? ''); ?>" target="_blank" rel="noopener">
                                    <?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_VIEW_POST; ?>
                                </a>
                            <?php } ?>
                        </div>
                    </section>

                    <section class="tg-card tg-editor-card">
                        <div class="tg-card-body">
                            <h2 class="tg-editor-card__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_CATEGORY_TITLE; ?></h2>

                            <?php if (!empty($categories)) { ?>
                                <select class="form-select" name="category_id" required>
                                    <option value=""><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_CATEGORY_SELECT; ?></option>
                                    <?php foreach ($categories as $category) { ?>
                                        <option value="<?php echo (int)$category['id']; ?>"
                                            <?php echo (int)($post['category_id'] ?? 0) === (int)$category['id'] ? 'selected' : ''; ?>>
                                            <?php echo html($category['name']); ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            <?php } else { ?>
                                <p class="form-text mb-0"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_CATEGORY_EMPTY; ?></p>
                                <input type="hidden" name="category_id" value="">
                            <?php } ?>
                        </div>
                    </section>

                    <section class="tg-card tg-editor-card">
                        <div class="tg-card-body" data-max-tags="<?php echo (int)($maxTags ?? 10); ?>">
                            <h2 class="tg-editor-card__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_TAGS_TITLE; ?></h2>

                            <div id="tags-container">
                                <?php foreach (($postTags ?? []) as $tag) { ?>
                                    <span class="badge bg-primary me-2 mb-2 tag-badge" data-tag-id="<?php echo (int)$tag['id']; ?>">
                                        <?php echo html($tag['name']); ?>
                                        <button type="button" class="btn-close btn-close-white ms-1" style="font-size: 0.7rem;" aria-label="<?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_TAG_REMOVE; ?>"></button>
                                    </span>
                                <?php } ?>
                            </div>

                            <input type="text" class="form-control" id="tag-search" autocomplete="off"
                                   placeholder="<?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_TAGS_PLACEHOLDER; ?>">

                            <div class="form-text d-flex justify-content-between align-items-center mt-2">
                                <span><?php echo sprintf(LANG_TEMPLATE_POSTS_FRONT_FORM_TAGS_HINT, (int)($maxTags ?? 10)); ?></span>
                                <span class="badge bg-light text-dark" id="tags-counter">
                                    <span id="current-tags-count"><?php echo count($postTags ?? []); ?></span> /
                                    <span id="max-tags-count"><?php echo (int)($maxTags ?? 10); ?></span>
                                </span>
                            </div>

                            <input type="hidden" name="tags_json" id="tags-json" value="<?php echo html(json_encode(array_column($postTags ?? [], 'id'))); ?>">

                            <div class="dropdown">
                                <div class="dropdown-menu w-100" id="tags-suggestions" style="display: none; max-height: 200px; overflow-y: auto;"></div>
                            </div>
                        </div>
                    </section>

                    <section class="tg-card tg-editor-card">
                        <div class="tg-card-body">
                            <h2 class="tg-editor-card__title"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_OPTIONS_TITLE; ?></h2>

                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="is_adult" name="is_adult" value="1"
                                    <?php echo !empty($post['is_adult']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="is_adult"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_ADULT; ?></label>
                                <div class="form-text"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_ADULT_HINT; ?></div>
                            </div>

                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" id="password_protected" name="password_protected" value="1"
                                    <?php echo !empty($post['password_protected']) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="password_protected"><?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_PASSWORD; ?></label>
                            </div>

                            <div class="mt-2<?php echo !empty($post['password_protected']) ? '' : ' d-none'; ?>" id="post-password-wrap">
                                <input type="text" class="form-control" name="password"
                                       value="<?php echo html($post['password'] ?? ''); ?>"
                                       placeholder="<?php echo LANG_TEMPLATE_POSTS_FRONT_FORM_PASSWORD_PLACEHOLDER; ?>">
                            </div>
                        </div>
                    </section>

                </aside>
            </div>
        </form>
    </div>
</div>

<script>
    window.lang = '<?php echo html(substr(defined('CURRENT_LOCALE') ? CURRENT_LOCALE : 'ru_RU', 0, 2)); ?>';
    window.ADMIN_URL = '<?php echo BASE_URL; ?>';
    window.POST_EDITOR_API_BASE = '<?php echo BASE_URL; ?>';
    window.POST_IMAGE_UPLOAD_URL = '<?php echo BASE_URL; ?>/post/upload-featured-image';
    window.TAGS_API_BASE = '<?php echo BASE_URL; ?>';
    window.TAGS_ALLOW_CREATE = false;
    window.availablePostBlocks = <?php echo json_encode($availableBlocks ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    window.initialPostBlocks = <?php echo json_encode($preparedBlocks ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    window.isEditMode = <?php echo $isEdit ? 'true' : 'false'; ?>;
    window.MAX_TAGS_PER_POST = <?php echo (int)($maxTags ?? 10); ?>;

    document.addEventListener('DOMContentLoaded', function () {
        var passwordSwitch = document.getElementById('password_protected');
        var passwordWrap = document.getElementById('post-password-wrap');

        if (passwordSwitch && passwordWrap) {
            passwordSwitch.addEventListener('change', function () {
                passwordWrap.classList.toggle('d-none', !passwordSwitch.checked);
            });
        }
    });
</script>
