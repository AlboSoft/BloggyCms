<?php

$formData = $formData ?? [];
$selectedDuration = $formData['duration'] ?? ($activeBan ? 'forever' : '7d');
$reasonValue = $formData['reason'] ?? '';
$expiresValue = $formData['expires_at'] ?? '';
$allowLoginValue = !empty($formData['allow_login']) || (!empty($activeBan['allow_login']) && empty($formData));
$isAdminTarget = $isAdminTarget ?? !empty($user['is_admin']);
$canManage = empty($isMainAdmin) && empty($isSelf) && empty($isAdminTarget);
?>

<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4 class="mb-0">
            <?php echo bloggy_icon('bs', 'slash-circle', '24', '#000', 'me-2'); ?>
            <?php echo LANG_TEMPLATE_USERS_BAN_TITLE; ?>
        </h4>
        <a href="<?php echo ADMIN_URL; ?>/users" class="btn btn-outline-secondary btn-sm">
            <?php echo bloggy_icon('bs', 'arrow-left', '16', '#000', 'me-1'); ?> <?php echo LANG_TEMPLATE_USERS_BAN_BACK_BTN; ?>
        </a>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white border-0">
                    <h5 class="card-title mb-0"><?php echo LANG_TEMPLATE_USERS_BAN_USER_TITLE; ?></h5>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <?php if (!empty($user['avatar']) && $user['avatar'] !== 'default.jpg') { ?>
                            <img src="<?php echo BASE_URL; ?>/uploads/avatars/<?php echo html($user['avatar']); ?>"
                                 alt="" width="56" height="56" style="border-radius: 50%; object-fit: cover;">
                        <?php } else { ?>
                            <div class="d-flex align-items-center justify-content-center"
                                 style="width: 56px; height: 56px; border-radius: 50%; background: #e9ecef; font-weight: 600;">
                                <?php echo html(mb_strtoupper(mb_substr($user['username'], 0, 1))); ?>
                            </div>
                        <?php } ?>
                        <div>
                            <div class="fw-semibold">
                                <?php echo html($user['display_name'] ?: $user['username']); ?>
                                <?php if (!empty($user['is_admin'])) { ?>
                                    <span class="badge bg-primary ms-1"><?php echo LANG_TEMPLATE_USERS_BAN_ADMIN_BADGE; ?></span>
                                <?php } ?>
                            </div>
                            <div class="text-muted small">
                                @<?php echo html($user['username']); ?> · <?php echo html($user['email']); ?>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-center gap-2 mb-1">
                        <span class="text-muted small"><?php echo LANG_TEMPLATE_USERS_BAN_STATUS_LABEL; ?></span>
                        <?php $statusIsBanned = $activeBan || ($user['status'] ?? '') === 'banned'; ?>
                        <span class="badge bg-<?php echo $statusIsBanned ? 'danger' : 'success'; ?>">
                            <?php echo $statusIsBanned ? LANG_TEMPLATE_USERS_BAN_STATUS_BANNED : LANG_TEMPLATE_USERS_BAN_STATUS_ACTIVE; ?>
                        </span>
                    </div>

                    <?php if ($activeBan) { ?>
                        <div class="mt-3 p-3 rounded" style="background: #fff5f5; border: 1px solid #f5c2c7;">
                            <div class="small text-muted mb-1"><?php echo LANG_TEMPLATE_USERS_BAN_CURRENT_REASON; ?></div>
                            <div class="mb-2"><?php echo nl2br(html($activeBan['reason'])); ?></div>
                            <div class="small text-muted">
                                <?php echo LANG_TEMPLATE_USERS_BAN_CURRENT_PERIOD; ?>
                                <strong><?php echo html(UserBanHelper::formatPeriod($activeBan['expires_at'])); ?></strong>
                            </div>
                            <div class="small text-muted">
                                <?php echo LANG_TEMPLATE_USERS_BAN_CURRENT_LOGIN; ?>
                                <strong><?php echo !empty($activeBan['allow_login']) ? LANG_TEMPLATE_USERS_BAN_LOGIN_ALLOWED : LANG_TEMPLATE_USERS_BAN_LOGIN_DENIED; ?></strong>
                            </div>
                        </div>
                    <?php } ?>

                    <?php if (empty($canManage)) { ?>
                        <div class="alert alert-warning mt-3 mb-0">
                            <?php
                            if (!empty($isMainAdmin)) {
                                echo LANG_TEMPLATE_USERS_BAN_MAIN_ADMIN_HINT;
                            } elseif (!empty($isSelf)) {
                                echo LANG_TEMPLATE_USERS_BAN_SELF_HINT;
                            } else {
                                echo LANG_TEMPLATE_USERS_BAN_ADMIN_HINT;
                            }
                            ?>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <?php if (!empty($canManage)) { ?>
                <div class="card border-0 shadow-sm mb-4">
                    <div class="card-header bg-white border-0">
                        <h5 class="card-title mb-0"><?php echo LANG_TEMPLATE_USERS_BAN_FORM_TITLE; ?></h5>
                    </div>
                    <div class="card-body">
                        <form method="post">
                            <input type="hidden" name="ban_action" value="ban">

                            <div class="mb-3">
                                <label class="form-label">
                                    <?php echo LANG_TEMPLATE_USERS_BAN_REASON_LABEL; ?>
                                    <span class="text-danger">*</span>
                                </label>
                                <textarea class="form-control" name="reason" rows="4" required
                                          placeholder="<?php echo html(LANG_TEMPLATE_USERS_BAN_REASON_PLACEHOLDER); ?>"><?php echo html($reasonValue); ?></textarea>
                                <div class="form-text"><?php echo LANG_TEMPLATE_USERS_BAN_REASON_HINT; ?></div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label"><?php echo LANG_TEMPLATE_USERS_BAN_DURATION_LABEL; ?></label>
                                <select class="form-select" name="duration" id="ban-duration">
                                    <option value="1d" <?php echo $selectedDuration === '1d' ? 'selected' : ''; ?>><?php echo LANG_TEMPLATE_USERS_BAN_DURATION_1D; ?></option>
                                    <option value="7d" <?php echo $selectedDuration === '7d' ? 'selected' : ''; ?>><?php echo LANG_TEMPLATE_USERS_BAN_DURATION_7D; ?></option>
                                    <option value="30d" <?php echo $selectedDuration === '30d' ? 'selected' : ''; ?>><?php echo LANG_TEMPLATE_USERS_BAN_DURATION_30D; ?></option>
                                    <option value="forever" <?php echo $selectedDuration === 'forever' ? 'selected' : ''; ?>><?php echo LANG_TEMPLATE_USERS_BAN_DURATION_FOREVER; ?></option>
                                    <option value="custom" <?php echo $selectedDuration === 'custom' ? 'selected' : ''; ?>><?php echo LANG_TEMPLATE_USERS_BAN_DURATION_CUSTOM; ?></option>
                                </select>
                            </div>

                            <div class="mb-3" id="ban-custom-wrap" style="<?php echo $selectedDuration === 'custom' ? '' : 'display: none;'; ?>">
                                <label class="form-label"><?php echo LANG_TEMPLATE_USERS_BAN_DATE_LABEL; ?></label>
                                <input type="datetime-local" class="form-control" name="expires_at"
                                       value="<?php echo html($expiresValue); ?>">
                            </div>

                            <div class="mb-3 form-check form-switch ps-0">
                                <input class="form-check-input ms-0 me-2" type="checkbox" role="switch"
                                       id="ban-allow-login" name="allow_login" value="1"
                                       <?php echo $allowLoginValue ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="ban-allow-login">
                                    <?php echo LANG_TEMPLATE_USERS_BAN_ALLOW_LOGIN; ?>
                                </label>
                                <div class="form-text"><?php echo LANG_TEMPLATE_USERS_BAN_ALLOW_LOGIN_HINT; ?></div>
                            </div>

                            <div class="d-flex gap-2">
                                <button type="submit" class="btn btn-danger">
                                    <?php echo bloggy_icon('bs', 'slash-circle', '16', '#fff', 'me-1'); ?>
                                    <?php echo $activeBan ? LANG_TEMPLATE_USERS_BAN_SUBMIT_UPDATE : LANG_TEMPLATE_USERS_BAN_SUBMIT; ?>
                                </button>
                            </div>
                        </form>

                        <?php if ($activeBan || ($user['status'] ?? '') === 'banned') { ?>
                            <hr>
                            <form method="post" class="mb-0">
                                <input type="hidden" name="ban_action" value="lift">
                                <button type="submit" class="btn btn-outline-success">
                                    <?php echo bloggy_icon('bs', 'unlock', '16', 'currentColor', 'me-1'); ?>
                                    <?php echo LANG_TEMPLATE_USERS_BAN_LIFT_BTN; ?>
                                </button>
                            </form>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0">
                    <h5 class="card-title mb-0"><?php echo LANG_TEMPLATE_USERS_BAN_HISTORY_TITLE; ?></h5>
                </div>
                <div class="card-body">
                    <?php if (empty($banHistory)) { ?>
                        <p class="text-muted mb-0"><?php echo LANG_TEMPLATE_USERS_BAN_HISTORY_EMPTY; ?></p>
                    <?php } else { ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($banHistory as $ban) {
                                $isActive = empty($ban['lifted_at']) && (empty($ban['expires_at']) || strtotime($ban['expires_at']) > time());
                                $isExpired = !empty($ban['expires_at']) && strtotime($ban['expires_at']) <= time() && empty($ban['lifted_at']);
                            ?>
                                <div class="pb-3 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <span class="badge bg-<?php echo $isActive ? 'danger' : ($isExpired ? 'secondary' : 'success'); ?>">
                                            <?php
                                            if ($isActive) {
                                                echo LANG_TEMPLATE_USERS_BAN_HISTORY_ACTIVE;
                                            } elseif ($isExpired) {
                                                echo LANG_TEMPLATE_USERS_BAN_HISTORY_EXPIRED;
                                            } else {
                                                echo LANG_TEMPLATE_USERS_BAN_HISTORY_LIFTED;
                                            }
                                            ?>
                                        </span>
                                        <small class="text-muted"><?php echo date('d.m.Y H:i', strtotime($ban['created_at'])); ?></small>
                                    </div>
                                    <div class="small mb-1"><?php echo nl2br(html($ban['reason'])); ?></div>
                                    <div class="small text-muted">
                                        <?php echo LANG_TEMPLATE_USERS_BAN_HISTORY_PERIOD; ?>
                                        <?php echo html(UserBanHelper::formatPeriod($ban['expires_at'])); ?>
                                        <?php if (!empty($ban['banned_by'])) { ?>
                                            · <?php echo LANG_TEMPLATE_USERS_BAN_HISTORY_BY; ?>
                                            <?php echo html($ban['banned_by_name'] ?: $ban['banned_by_username']); ?>
                                        <?php } ?>
                                    </div>
                                    <?php if (!empty($ban['lifted_at'])) { ?>
                                        <div class="small text-muted">
                                            <?php echo LANG_TEMPLATE_USERS_BAN_HISTORY_LIFTED_AT; ?>
                                            <?php echo date('d.m.Y H:i', strtotime($ban['lifted_at'])); ?>
                                        </div>
                                    <?php } ?>
                                </div>
                            <?php } ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var duration = document.getElementById('ban-duration');
    var wrap = document.getElementById('ban-custom-wrap');
    if (duration && wrap) {
        duration.addEventListener('change', function () {
            wrap.style.display = this.value === 'custom' ? '' : 'none';
        });
    }
});
</script>
