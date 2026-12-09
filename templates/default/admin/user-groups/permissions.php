<?php

$allPermissions = $allPermissions ?? [];
$groupPermissions = is_array($groupPermissions ?? null) ? $groupPermissions : [];

$totalPermissions = 0;
foreach ($allPermissions as $sectionData) {
    $totalPermissions += count($sectionData['permissions'] ?? []);
}
$grantedCount = count($groupPermissions);
?>

<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <h4 class="mb-0">
            <?php echo bloggy_icon('bs', 'shield-lock', '24', '#000', 'me-2'); ?>
            <?php echo sprintf(LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_TITLE, html($group['name'])); ?>
        </h4>
        <div class="d-flex align-items-center gap-3">
            <span class="text-muted small">
                <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_GRANTED_LABEL; ?>
                <strong id="permissions-granted-count"><?php echo $grantedCount; ?></strong>
                <?php echo sprintf(LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_STATS, $totalPermissions); ?>
            </span>
            <a href="<?php echo ADMIN_URL; ?>/user-groups" class="btn btn-outline-secondary">
                <?php echo bloggy_icon('bs', 'arrow-left', '16', '#000', 'me-2'); ?>
                <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_BACK_BTN; ?>
            </a>
        </div>
    </div>

    <p class="text-muted small mb-4"><?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_SUBTITLE; ?></p>

    <?php if (empty($allPermissions)) { ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-5">
                <?php echo bloggy_icon('bs', 'shield-slash', '48', '#6C6C6C', 'mb-2'); ?>
                <h5 class="text-muted mt-3"><?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_NO_PERMISSIONS_TITLE; ?></h5>
                <p class="text-muted mb-0"><?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_NO_PERMISSIONS_HINT; ?></p>
            </div>
        </div>
    <?php } else { ?>
        <form method="post" id="permissions-form" class="permissions-form">

            <?php foreach ($allPermissions as $controllerKey => $section) {
                $sectionPermissions = $section['permissions'] ?? [];
                $sectionTotal = count($sectionPermissions);
                $sectionGranted = 0;
                foreach ($sectionPermissions as $permissionKey => $permissionData) {
                    if (in_array($permissionKey, $groupPermissions, true)) {
                        $sectionGranted++;
                    }
                }
                $sectionId = 'perm_section_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$controllerKey);
                ?>
                <div class="card border-0 shadow-sm mb-3" data-permissions-section>
                    <div class="card-header bg-white d-flex justify-content-between align-items-center flex-wrap gap-2 py-3">
                        <h5 class="card-title mb-0 d-flex align-items-center">
                            <?php echo bloggy_icon('bs', $section['icon'] ?? 'shield-check', '18', '#000', 'me-2'); ?>
                            <?php echo html($section['name']); ?>
                            <span class="badge bg-light text-secondary fw-normal ms-2" data-section-counter>
                                <?php echo $sectionGranted; ?> / <?php echo $sectionTotal; ?>
                            </span>
                        </h5>

                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" role="switch"
                                   id="<?php echo $sectionId; ?>"
                                   data-section-toggle
                                   <?php echo ($sectionTotal > 0 && $sectionGranted === $sectionTotal) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="<?php echo $sectionId; ?>">
                                <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_SELECT_SECTION; ?>
                            </label>
                        </div>
                    </div>

                    <div class="card-body p-0">
                        <?php foreach ($sectionPermissions as $permissionKey => $permission) {
                            $isGranted = in_array($permissionKey, $groupPermissions, true);
                            $inputId = 'perm_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$permissionKey);
                            ?>
                            <label class="permissions-row d-flex justify-content-between align-items-center gap-3 px-4 py-3 mb-0" for="<?php echo $inputId; ?>">
                                <span class="permissions-row__text">
                                    <span class="d-block fw-semibold"><?php echo html($permission['title'] ?? $permissionKey); ?></span>
                                    <?php if (!empty($permission['description'])) { ?>
                                        <span class="d-block text-muted small"><?php echo html($permission['description']); ?></span>
                                    <?php } ?>
                                </span>

                                <span class="form-check form-switch mb-0 flex-shrink-0">
                                    <input class="form-check-input permissions-input" type="checkbox" role="switch"
                                           name="permissions[]"
                                           value="<?php echo html($permissionKey); ?>"
                                           id="<?php echo $inputId; ?>"
                                           data-permission-input
                                           <?php echo $isGranted ? 'checked' : ''; ?>>
                                </span>
                            </label>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>

            <div class="permissions-savebar d-flex justify-content-between align-items-center flex-wrap gap-2 p-3">
                <span class="text-muted small d-inline-flex align-items-center">
                    <?php echo bloggy_icon('bs', 'info-circle', '16', 'currentColor', 'me-2'); ?>
                    <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_SAVE_HINT; ?>
                </span>

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-select-all>
                        <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_SELECT_ALL; ?>
                    </button>
                    <button type="button" class="btn btn-outline-secondary" data-clear-all>
                        <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_CLEAR_ALL; ?>
                    </button>
                    <a href="<?php echo ADMIN_URL; ?>/user-groups" class="btn btn-light">
                        <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_CANCEL_BTN; ?>
                    </a>
                    <button type="submit" class="btn btn-primary" data-save-btn>
                        <?php echo bloggy_icon('bs', 'check-lg', '18', '#fff', 'me-2'); ?>
                        <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_SAVE_BTN; ?>
                    </button>
                </div>
            </div>
        </form>
    <?php } ?>
</div>

<style>
.permissions-form .card {
    overflow: hidden;
}

.permissions-form .permissions-row {
    cursor: pointer;
    transition: background-color 0.15s ease;
}

.permissions-form .permissions-row:hover {
    background-color: var(--tg-hover, #f8f9fa);
}

.permissions-form .permissions-row + .permissions-row {
    border-top: 1px solid var(--tg-border-light, #f0f0f0);
}

.permissions-form .permissions-row__text {
    min-width: 0;
    font-size: 14px;
}

.permissions-form .permissions-row__text .text-muted {
    margin-top: 2px;
    line-height: 1.5;
}

.permissions-form .permissions-savebar {
    position: sticky;
    bottom: 12px;
    z-index: 5;
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: var(--tg-radius, 8px);
}

.permissions-form .permissions-row .form-check.form-switch {
    padding-left: 0;
}

.permissions-form .permissions-row .form-check.form-switch .form-check-input {
    margin-left: 0;
}

@media (max-width: 767.98px) {
    .permissions-form .permissions-row {
        align-items: flex-start !important;
    }
}
</style>

<?php ob_start(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('permissions-form');
    if (!form) {
        return;
    }

    const inputs = Array.from(form.querySelectorAll('[data-permission-input]'));
    const sections = Array.from(form.querySelectorAll('[data-permissions-section]'));
    const grantedCounter = document.getElementById('permissions-granted-count');

    function updateSection(section) {
        const sectionInputs = Array.from(section.querySelectorAll('[data-permission-input]'));
        const toggle = section.querySelector('[data-section-toggle]');
        const counter = section.querySelector('[data-section-counter]');
        const granted = sectionInputs.filter(function (input) { return input.checked; }).length;

        if (counter) {
            counter.textContent = granted + ' / ' + sectionInputs.length;
        }

        if (toggle) {
            toggle.checked = sectionInputs.length > 0 && granted === sectionInputs.length;
            toggle.indeterminate = granted > 0 && granted < sectionInputs.length;
        }
    }

    function updateTotal() {
        const granted = inputs.filter(function (input) { return input.checked; }).length;
        if (grantedCounter) {
            grantedCounter.textContent = String(granted);
        }
    }

    function refresh() {
        sections.forEach(updateSection);
        updateTotal();
    }

    inputs.forEach(function (input) {
        input.addEventListener('change', function () {
            updateSection(input.closest('[data-permissions-section]'));
            updateTotal();
        });
    });

    form.querySelectorAll('[data-section-toggle]').forEach(function (toggle) {
        toggle.addEventListener('change', function () {
            const section = toggle.closest('[data-permissions-section]');
            if (!section) {
                return;
            }
            const checked = toggle.checked;
            section.querySelectorAll('[data-permission-input]').forEach(function (input) {
                input.checked = checked;
            });
            toggle.indeterminate = false;
            updateSection(section);
            updateTotal();
        });
    });

    const selectAll = form.querySelector('[data-select-all]');
    if (selectAll) {
        selectAll.addEventListener('click', function () {
            inputs.forEach(function (input) { input.checked = true; });
            refresh();
        });
    }

    const clearAll = form.querySelector('[data-clear-all]');
    if (clearAll) {
        clearAll.addEventListener('click', function () {
            inputs.forEach(function (input) { input.checked = false; });
            refresh();
        });
    }

    form.addEventListener('submit', function () {
        const submitBtn = form.querySelector('[data-save-btn]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> <?php echo LANG_TEMPLATE_USERS_GROUPS_PERMISSIONS_SAVING_TEXT; ?>';
        }
    });

    refresh();
});
</script>
<?php admin_bottom_js(ob_get_clean()); ?>
