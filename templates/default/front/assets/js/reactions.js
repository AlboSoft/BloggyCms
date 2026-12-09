
(function () {
    if (window.__bloggyReactionsInit) {
        return;
    }
    window.__bloggyReactionsInit = true;

    var DEFAULT_MESSAGES = {
        login: 'Войдите, чтобы поставить реакцию',
        noAccess: 'У вас нет права ставить реакции к постам',
        error: 'Не удалось сохранить реакцию',
        added: 'Реакция добавлена',
        removed: 'Реакция удалена'
    };

    function notify(message, type) {
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, type || 'info');
            return;
        }
        if (window.frontNotifications && typeof window.frontNotifications.show === 'function') {
            window.frontNotifications.show(message, type || 'info');
        }
    }

    function readMessages(panel) {
        return {
            login: panel.dataset.msgLogin || DEFAULT_MESSAGES.login,
            noAccess: panel.dataset.msgNoAccess || DEFAULT_MESSAGES.noAccess,
            error: panel.dataset.msgError || DEFAULT_MESSAGES.error
        };
    }

    function setActive(panel, reactionKey) {
        panel.querySelectorAll('.tg-reaction').forEach(function (button) {
            var isActive = reactionKey !== null && button.dataset.reaction === reactionKey;
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    }

    function applyCounts(panel, counts) {
        if (!counts || typeof counts !== 'object') {
            return;
        }
        panel.querySelectorAll('.tg-reaction').forEach(function (button) {
            var countEl = button.querySelector('.tg-reaction__count');
            if (!countEl) {
                return;
            }
            var value = parseInt(counts[button.dataset.reaction] || 0, 10);
            countEl.textContent = String(isNaN(value) ? 0 : value);
            button.classList.toggle('is-empty', !value);
        });
    }

    function getLocalCount(button) {
        var countEl = button.querySelector('.tg-reaction__count');
        return countEl ? (parseInt(countEl.textContent, 10) || 0) : 0;
    }

    function initPanel(panel) {
        if (!panel || panel.dataset.reactionsReady === '1') {
            return;
        }
        panel.dataset.reactionsReady = '1';

        panel.querySelectorAll('.tg-reaction').forEach(function (button) {
            button.classList.toggle('is-empty', getLocalCount(button) === 0);
        });

        panel.addEventListener('click', function (event) {
            var button = event.target.closest('.tg-reaction');
            if (!button || button.dataset.busy === '1') {
                return;
            }
            event.preventDefault();

            var messages = readMessages(panel);
            var baseUrl = panel.dataset.baseUrl || '';
            var isLoggedIn = panel.dataset.loggedIn === '1';
            var canReact = panel.dataset.canReact === '1';

            if (!canReact) {
                if (!isLoggedIn) {
                    notify(messages.login, 'warning');
                    setTimeout(function () {
                        window.location.href = baseUrl + '/login';
                    }, 700);
                } else {
                    notify(messages.noAccess, 'warning');
                }
                return;
            }

            var postId = panel.dataset.postId;
            var reactionKey = button.dataset.reaction;
            var wasActive = button.classList.contains('is-active');
            var previousCount = getLocalCount(button);

            setActive(panel, wasActive ? null : reactionKey);
            var targetCount = wasActive ? Math.max(previousCount - 1, 0) : previousCount + 1;
            var countEl = button.querySelector('.tg-reaction__count');
            if (countEl) {
                countEl.textContent = String(targetCount);
                button.classList.toggle('is-empty', targetCount === 0);
            }

            panel.querySelectorAll('.tg-reaction').forEach(function (item) {
                item.dataset.busy = '1';
            });

            var body = new FormData();
            body.append('reaction', reactionKey);

            fetch(baseUrl + '/post/react/' + encodeURIComponent(postId), {
                method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                },
                credentials: 'same-origin',
                body: body
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (data) {
                    if (!data || data.success !== true) {
                        setActive(panel, wasActive ? reactionKey : null);
                        if (countEl) {
                            countEl.textContent = String(previousCount);
                        }
                        notify((data && data.message) ? data.message : messages.error, 'danger');
                        return;
                    }

                    setActive(panel, data.active || null);
                    applyCounts(panel, data.reactions);
                })
                .catch(function () {
                    setActive(panel, wasActive ? reactionKey : null);
                    if (countEl) {
                        countEl.textContent = String(previousCount);
                    }
                    notify(messages.error, 'danger');
                })
                .finally(function () {
                    panel.querySelectorAll('.tg-reaction').forEach(function (item) {
                        delete item.dataset.busy;
                    });
                });
        });
    }

    function initAll() {
        document.querySelectorAll('.tg-reactions').forEach(initPanel);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAll);
    } else {
        initAll();
    }
})();
