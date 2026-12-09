<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">
                <?php echo bloggy_icon('bs', 'code-slash', '22', '#000', 'me-2'); ?>
                <?php echo LANG_TPL_EDITOR_TITLE; ?>
            </h4>
            <p class="text-muted small mb-0"><?php echo LANG_TPL_EDITOR_SUBTITLE; ?></p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <label class="small text-muted mb-0"><?php echo LANG_TPL_EDITOR_ACTIVE_THEME; ?>:</label>
            <select class="form-select form-select-sm" style="width:auto;" onchange="location.href='<?php echo ADMIN_URL; ?>/templates?theme='+encodeURIComponent(this.value)">
                <?php foreach ($themes as $th) { ?>
                    <option value="<?php echo html($th); ?>" <?php echo $th === $activeTheme ? 'selected' : ''; ?>>
                        <?php echo html($th); ?>
                    </option>
                <?php } ?>
            </select>
        </div>
    </div>

    <div class="alert alert-info py-2 px-3 small d-flex align-items-center mb-3">
        <?php echo bloggy_icon('bs', 'shield-check', null, 'currentColor', 'me-2'); ?>
        <span><?php echo LANG_TPL_EDITOR_AUTO_BACKUP_NOTE; ?></span>
    </div>

    <div class="row g-3">
        <div class="col-lg-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white border-bottom py-2">
                    <input type="text" id="tpl-file-filter" class="form-control form-control-sm" placeholder="<?php echo html(LANG_TPL_EDITOR_SEARCH_FILES); ?>">
                </div>
                <div class="card-body p-0" style="max-height: 68vh; overflow-y: auto;" id="tpl-file-list">
                    <?php
                    $grouped = [];
                    foreach ($files as $f) {
                        $dirKey = $f['dir'] !== '' ? $f['dir'] : '/';
                        $grouped[$dirKey][] = $f;
                    }
                    foreach ($grouped as $dir => $items) { ?>
                        <div class="tpl-dir-group">
                            <div class="px-3 py-1 bg-light text-muted small fw-semibold border-bottom">
                                <?php echo bloggy_icon('bs', 'folder2-open', null, 'currentColor', 'me-1'); ?><?php echo html($dir); ?>
                            </div>
                            <div class="list-group list-group-flush">
                                <?php foreach ($items as $item) { ?>
                                    <button type="button"
                                            class="list-group-item list-group-item-action py-2 px-3 small d-flex justify-content-between align-items-center tpl-file-btn"
                                            data-path="<?php echo html($item['path']); ?>">
                                        <span class="text-truncate"><?php echo bloggy_icon('bs', 'file-earmark-code', null, 'currentColor', 'me-1 text-secondary'); ?><?php echo html($item['name']); ?></span>
                                        <span class="badge bg-light text-muted border"><?php echo html($item['ext']); ?></span>
                                    </button>
                                <?php } ?>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="col-lg-9">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                    <div class="d-flex align-items-center gap-2">
                        <code id="tpl-current-path" class="text-dark fw-semibold">—</code>
                        <span id="tpl-dirty-badge" class="badge bg-warning text-dark d-none">●</span>
                        <small id="tpl-modified-at" class="text-muted"></small>
                    </div>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="tpl-backups-btn" disabled data-bs-toggle="collapse" data-bs-target="#tpl-backups-panel">
                            <?php echo bloggy_icon('bs', 'clock-history', null, 'currentColor', 'me-1'); ?><?php echo LANG_TPL_EDITOR_BACKUPS_BTN; ?>
                            <span class="badge bg-secondary ms-1" id="tpl-backups-count">0</span>
                        </button>
                        <button type="button" class="btn btn-primary btn-sm" id="tpl-save-btn" disabled>
                            <?php echo bloggy_icon('bs', 'check-lg', null, 'currentColor', 'me-1'); ?><?php echo LANG_TPL_EDITOR_SAVE_BTN; ?>
                        </button>
                    </div>
                </div>

                <div class="collapse border-bottom bg-light" id="tpl-backups-panel">
                    <div class="p-3">
                        <h6 class="mb-2 small fw-bold"><?php echo bloggy_icon('bs', 'clock-history', null, 'currentColor', 'me-1'); ?><?php echo LANG_TPL_EDITOR_BACKUPS_TITLE; ?></h6>
                        <div id="tpl-backups-list" class="small text-muted"><?php echo LANG_TPL_EDITOR_NO_BACKUPS; ?></div>
                    </div>
                </div>

                <div class="card-body p-0">
                    <div id="tpl-status-alert" class="m-3 mb-0 d-none"></div>
                    <div id="tpl-empty-state" class="text-center text-muted py-5">
                        <?php echo bloggy_icon('bs', 'file-earmark-code', null, 'currentColor', 'fs-1 d-block mb-2'); ?>
                        <?php echo LANG_TPL_EDITOR_SELECT_PROMPT; ?>
                    </div>
                    <textarea id="tpl-code-editor"
                              class="form-control border-0 rounded-0 font-monospace d-none"
                              spellcheck="false"
                              style="min-height: 62vh; font-size: 13px; line-height: 1.5; background: #1e1e2e; color: #cdd6f4; padding: 16px; resize: vertical;"></textarea>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    var activeTheme = <?php echo json_encode($activeTheme); ?>;
    var adminUrl = window.ADMIN_URL || <?php echo json_encode(ADMIN_URL); ?>;
    var csrfToken = window.CSRF_TOKEN || <?php echo json_encode(\CsrfToken::getPersistentToken()); ?>;
    var currentFile = null;
    var originalContent = '';
    var isDirty = false;

    var editor = document.getElementById('tpl-code-editor');
    var emptyState = document.getElementById('tpl-empty-state');
    var pathEl = document.getElementById('tpl-current-path');
    var modEl = document.getElementById('tpl-modified-at');
    var dirtyBadge = document.getElementById('tpl-dirty-badge');
    var saveBtn = document.getElementById('tpl-save-btn');
    var backupsBtn = document.getElementById('tpl-backups-btn');
    var backupsCount = document.getElementById('tpl-backups-count');
    var backupsList = document.getElementById('tpl-backups-list');
    var alertBox = document.getElementById('tpl-status-alert');

    var i18n = {
        noBackups: <?php echo json_encode(LANG_TPL_EDITOR_NO_BACKUPS); ?>,
        restoreBtn: <?php echo json_encode(LANG_TPL_EDITOR_RESTORE_BTN); ?>,
        restoreConfirm: <?php echo json_encode(LANG_TPL_EDITOR_RESTORE_CONFIRM); ?>,
        unsavedConfirm: <?php echo json_encode(LANG_TPL_EDITOR_UNSAVED_CONFIRM); ?>
    };

    function showStatus(msg, ok) {
        alertBox.className = 'alert py-2 px-3 m-3 mb-2 small ' + (ok ? 'alert-success' : 'alert-danger');
        alertBox.textContent = msg;
    }

    function setDirty(flag) {
        isDirty = flag;
        dirtyBadge.classList.toggle('d-none', !flag);
    }

    function renderBackups(backups) {
        backupsCount.textContent = (backups || []).length;
        if (!backups || !backups.length) {
            backupsList.innerHTML = '<div class="text-muted">' + i18n.noBackups + '</div>';
            return;
        }
        backupsList.innerHTML = '';
        backups.forEach(function(b) {
            var row = document.createElement('div');
            row.className = 'd-flex justify-content-between align-items-center bg-white border rounded px-2 py-1 mb-1';
            var info = document.createElement('span');
            info.textContent = b.created_at + ' · ' + b.size + ' B · #' + (b.sha256 || '') + ' (' + (b.reason || 'save') + ')';
            var actions = document.createElement('div');
            actions.className = 'd-flex gap-1';

            var rBtn = document.createElement('button');
            rBtn.type = 'button';
            rBtn.className = 'btn btn-outline-primary btn-sm py-0 px-2';
            rBtn.textContent = i18n.restoreBtn;
            rBtn.onclick = function() { restoreBackup(b.id); };

            var dBtn = document.createElement('button');
            dBtn.type = 'button';
            dBtn.className = 'btn btn-outline-danger btn-sm py-0 px-2';
            dBtn.innerHTML = '&times;';
            dBtn.onclick = function() { deleteBackup(b.id); };

            actions.appendChild(rBtn);
            actions.appendChild(dBtn);
            row.appendChild(info);
            row.appendChild(actions);
            backupsList.appendChild(row);
        });
    }

    function loadFile(relPath, btnEl) {
        if (isDirty && !confirm(i18n.unsavedConfirm)) return;
        alertBox.className = 'd-none';
        fetch(adminUrl + '/templates/read?theme=' + encodeURIComponent(activeTheme) + '&file=' + encodeURIComponent(relPath), {
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) { showStatus(d.message || 'Error', false); return; }
            currentFile = d.path;
            originalContent = d.content;
            editor.value = d.content;
            emptyState.classList.add('d-none');
            editor.classList.remove('d-none');
            pathEl.textContent = 'templates/' + activeTheme + '/front/' + d.path;
            modEl.textContent = d.modified || '';
            saveBtn.disabled = false;
            backupsBtn.disabled = false;
            setDirty(false);
            renderBackups(d.backups || []);
            document.querySelectorAll('.tpl-file-btn').forEach(function(b) { b.classList.remove('active'); });
            if (btnEl) btnEl.classList.add('active');
        });
    }

    function saveCurrentFile() {
        if (!currentFile) return;
        saveBtn.disabled = true;
        var fd = new FormData();
        fd.append('theme', activeTheme);
        fd.append('file', currentFile);
        fd.append('content', editor.value);
        fd.append('csrf_token', csrfToken);
        fetch(adminUrl + '/templates/save', {
            method: 'POST',
            body: fd,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            saveBtn.disabled = false;
            if (!d.success) { showStatus(d.message || 'Save failed', false); return; }
            originalContent = editor.value;
            modEl.textContent = d.modified || '';
            setDirty(false);
            renderBackups(d.backups || []);
            showStatus(d.message, true);
        })
        .catch(function() { saveBtn.disabled = false; });
    }

    function restoreBackup(backupId) {
        if (!currentFile || !confirm(i18n.restoreConfirm)) return;
        var fd = new FormData();
        fd.append('theme', activeTheme);
        fd.append('file', currentFile);
        fd.append('backup_id', backupId);
        fd.append('csrf_token', csrfToken);
        fetch(adminUrl + '/templates/restore', {
            method: 'POST',
            body: fd,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (!d.success) { showStatus(d.message || 'Restore failed', false); return; }
            originalContent = d.content;
            editor.value = d.content;
            modEl.textContent = d.modified || '';
            setDirty(false);
            renderBackups(d.backups || []);
            showStatus(d.message, true);
        });
    }

    function deleteBackup(backupId) {
        if (!currentFile) return;
        var fd = new FormData();
        fd.append('theme', activeTheme);
        fd.append('file', currentFile);
        fd.append('backup_id', backupId);
        fd.append('csrf_token', csrfToken);
        fetch(adminUrl + '/templates/delete-backup', {
            method: 'POST',
            body: fd,
            headers: {'X-Requested-With': 'XMLHttpRequest'}
        })
        .then(function(r) { return r.json(); })
        .then(function(d) {
            if (d.success) renderBackups(d.backups || []);
        });
    }

    document.querySelectorAll('.tpl-file-btn').forEach(function(btn) {
        btn.addEventListener('click', function() { loadFile(btn.getAttribute('data-path'), btn); });
    });

    editor.addEventListener('input', function() {
        setDirty(editor.value !== originalContent);
    });

    editor.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') {
            e.preventDefault();
            saveCurrentFile();
        }
        if (e.key === 'Tab') {
            e.preventDefault();
            var s = editor.selectionStart, end = editor.selectionEnd;
            editor.value = editor.value.substring(0, s) + '    ' + editor.value.substring(end);
            editor.selectionStart = editor.selectionEnd = s + 4;
            setDirty(editor.value !== originalContent);
        }
    });

    saveBtn.addEventListener('click', saveCurrentFile);

    document.getElementById('tpl-file-filter').addEventListener('input', function(e) {
        var q = e.target.value.toLowerCase().trim();
        document.querySelectorAll('.tpl-file-btn').forEach(function(btn) {
            var match = !q || btn.getAttribute('data-path').toLowerCase().indexOf(q) !== -1;
            btn.classList.toggle('d-none', !match);
        });
    });
})();
</script>