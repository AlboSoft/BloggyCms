<?php

$formData = $formData ?? [];
$titleValue = $formData['title'] ?? '';
$messageValue = $formData['message'] ?? '';
$recipientsScope = $formData['recipients'] ?? 'all';
$selectedGroups = $formData['group_ids'] ?? [];
?>

<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">
            <?php echo bloggy_icon('bs', 'megaphone', '24', '#000', 'me-2'); ?>
            <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_TITLE; ?>
        </h4>
        <a href="<?php echo ADMIN_URL; ?>/notifications" class="btn btn-outline-secondary btn-sm">
            <?php echo bloggy_icon('bs', 'arrow-left', '16', '#000', 'me-1'); ?> <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_BACK_BTN; ?>
        </a>
    </div>

    <form method="post">
        <div class="row">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="card-title mb-0"><?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_CONTENT_TITLE; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label">
                                <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_TITLE_LABEL; ?>
                                <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" name="title" maxlength="255" required
                                   value="<?php echo html($titleValue); ?>"
                                   placeholder="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_TITLE_PLACEHOLDER); ?>">
                        </div>

                        <div class="mb-2 rich-text-wrapper" id="broadcast-editor">
                            <label class="form-label">
                                <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_MESSAGE_LABEL; ?>
                                <span class="text-danger">*</span>
                            </label>

                            <div class="rich-text-toolbar mb-2 border rounded-top p-2 bg-light">
                                <button type="button" class="btn btn-sm btn-outline-secondary me-1" data-command="bold"
                                        title="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_BOLD); ?>">
                                    <?php echo bloggy_icon('bs', 'type-bold', '14', 'currentColor'); ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary me-1" data-command="italic"
                                        title="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_ITALIC); ?>">
                                    <?php echo bloggy_icon('bs', 'type-italic', '14', 'currentColor'); ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary me-1" data-command="underline"
                                        title="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_UNDERLINE); ?>">
                                    <?php echo bloggy_icon('bs', 'type-underline', '14', 'currentColor'); ?>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-command="strikeThrough"
                                        title="<?php echo html(LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_STRIKE); ?>">
                                    <?php echo bloggy_icon('bs', 'type-strikethrough', '14', 'currentColor'); ?>
                                </button>
                            </div>

                            <div class="rich-text-editor form-control border-top-0 rounded-top-0"
                                 contenteditable="true"
                                 style="min-height: 150px; outline: none;"><?php echo $messageValue; ?></div>

                            <textarea name="message" class="rich-text-source" style="display: none;"><?php echo html($messageValue); ?></textarea>

                            <div class="form-text"><?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_MESSAGE_HINT; ?></div>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="card-title mb-0"><?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_RECIPIENTS_TITLE; ?></h5>
                    </div>
                    <div class="card-body">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="recipients" id="recipients-all"
                                   value="all" <?php echo $recipientsScope !== 'groups' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="recipients-all">
                                <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_RECIPIENTS_ALL; ?>
                            </label>
                            <div class="form-text"><?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_RECIPIENTS_ALL_HINT; ?></div>
                        </div>

                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="recipients" id="recipients-groups"
                                   value="groups" <?php echo $recipientsScope === 'groups' ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="recipients-groups">
                                <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_RECIPIENTS_GROUPS; ?>
                            </label>
                        </div>

                        <div id="broadcast-groups" class="ps-4 pt-2"
                             style="<?php echo $recipientsScope === 'groups' ? '' : 'display: none;'; ?>">
                            <?php if (empty($groups)) { ?>
                                <p class="text-muted mb-0"><?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_NO_GROUPS; ?></p>
                            <?php } else { ?>
                                <?php foreach ($groups as $group) { ?>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="group_ids[]"
                                               id="group-<?php echo (int)$group['id']; ?>"
                                               value="<?php echo (int)$group['id']; ?>"
                                               <?php echo in_array((int)$group['id'], array_map('intval', (array)$selectedGroups), true) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="group-<?php echo (int)$group['id']; ?>">
                                            <?php echo html($group['name']); ?>
                                        </label>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-body">
                        <button type="submit" class="btn btn-primary w-100">
                            <?php echo bloggy_icon('bs', 'send', '16', '#fff', 'me-1'); ?>
                            <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_SUBMIT; ?>
                        </button>
                        <p class="text-muted small mt-3 mb-0">
                            <?php echo LANG_TEMPLATE_NOTIFICATIONS_BROADCAST_NOTE; ?>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<style>
.rich-text-toolbar button.active {
    background-color: var(--bs-primary, #0d6efd) !important;
    color: #fff !important;
    border-color: var(--bs-primary, #0d6efd) !important;
}
</style>

<script src="<?php echo BASE_URL; ?>/templates/default/admin/assets/js/rich-text-editor.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var allRadio = document.getElementById('recipients-all');
    var groupsRadio = document.getElementById('recipients-groups');
    var groupsBox = document.getElementById('broadcast-groups');

    function syncGroups() {
        if (!groupsBox) return;
        groupsBox.style.display = groupsRadio && groupsRadio.checked ? '' : 'none';
    }

    if (allRadio) allRadio.addEventListener('change', syncGroups);
    if (groupsRadio) groupsRadio.addEventListener('change', syncGroups);
});
</script>
