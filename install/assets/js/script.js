document.addEventListener('DOMContentLoaded', function() {
    initFormValidation();
    initPasswordStrength();
    initPasswordToggle();
    initDatabaseTest();
    initProgressIndicator();
    initAutoDetectUrl();
    initToggleSwitches();
});

function getCurrentLang() {
    return document.documentElement.lang || 'ru';
}

function initToggleSwitches() {
    document.querySelectorAll('.toggle-switch').forEach(toggle => {
        let checkbox = null;

        const parent = toggle.closest('label');
        if (parent) {
            checkbox = parent.querySelector('input[type="checkbox"]');
        }

        if (!checkbox) {
            checkbox = toggle.previousElementSibling;
            if (checkbox && checkbox.type !== 'checkbox') {
                checkbox = null;
            }
        }

        if (!checkbox) {
            let parentElement = toggle.parentElement;
            while (parentElement && !checkbox) {
                checkbox = parentElement.querySelector('input[type="checkbox"]');
                parentElement = parentElement.parentElement;
            }
        }

        if (checkbox && checkbox.type === 'checkbox') {
            const slider = toggle.querySelector('.toggle-slider');
            if (checkbox.checked && slider) {
                slider.style.backgroundColor = '#3498db';
            } else if (slider) {
                slider.style.backgroundColor = '#ccc';
            }

            toggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();

                checkbox.checked = !checkbox.checked;

                const changeEvent = new Event('change', { bubbles: true });
                checkbox.dispatchEvent(changeEvent);

                const sliderEl = this.querySelector('.toggle-slider');
                if (sliderEl) {
                    if (checkbox.checked) {
                        sliderEl.style.backgroundColor = '#3498db';
                    } else {
                        sliderEl.style.backgroundColor = '#ccc';
                    }
                }
            });

            checkbox.addEventListener('change', function() {
                const sliderEl = toggle.querySelector('.toggle-slider');
                if (sliderEl) {
                    if (this.checked) {
                        sliderEl.style.backgroundColor = '#3498db';
                    } else {
                        sliderEl.style.backgroundColor = '#ccc';
                    }
                }
            });
        }
    });
}

function initFormValidation() {
    const forms = document.querySelectorAll('.needs-validation');
    const lang = getCurrentLang();
    const errorMessage = lang === 'ru' ? 'Заполните все обязательные поля' : 'Please fill all required fields';

    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();

                const firstInvalid = form.querySelector(':invalid');
                if (firstInvalid) {
                    firstInvalid.classList.add('error');
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    firstInvalid.focus();
                }
                return;
            }

            const requiredFields = form.querySelectorAll('[required]');
            let hasEmpty = false;
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    field.classList.add('error');
                    hasEmpty = true;
                } else {
                    field.classList.remove('error');
                }
            });

            if (hasEmpty) {
                event.preventDefault();
                event.stopPropagation();
                showNotification(errorMessage, 'error');
                return;
            }

            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner"></span>';
            }

            form.classList.add('was-validated');
        });

        form.querySelectorAll('[required]').forEach(field => {
            field.addEventListener('input', function() {
                this.classList.remove('error');
            });
        });
    });
}

function initPasswordStrength() {
    const passwordInput = document.getElementById('admin_password');
    if (!passwordInput) return;

    const lang = getCurrentLang();
    const formGroup = passwordInput.closest('.form-group');
    let strengthContainer = document.getElementById('password-strength')
        || (formGroup ? formGroup.querySelector('.password-strength') : null);

    if (!strengthContainer) {
        strengthContainer = document.createElement('div');
        strengthContainer.className = 'password-strength';
        strengthContainer.id = 'password-strength';
        strengthContainer.setAttribute('data-level', '0');
        strengthContainer.setAttribute('data-labels', JSON.stringify({
            1: lang === 'ru' ? 'Очень слабый' : 'Very weak',
            2: lang === 'ru' ? 'Слабый' : 'Weak',
            3: lang === 'ru' ? 'Хороший' : 'Good',
            4: lang === 'ru' ? 'Надёжный' : 'Strong'
        }));

        const passwordWrapper = passwordInput.closest('.password-wrapper');
        (passwordWrapper || passwordInput).insertAdjacentElement('afterend', strengthContainer);
    }

    let meter = strengthContainer.querySelector('.strength-meter');
    if (!meter) {
        meter = document.createElement('div');
        meter.className = 'strength-meter';
        meter.setAttribute('aria-hidden', 'true');
        strengthContainer.insertBefore(meter, strengthContainer.firstChild);
    }
    meter.innerHTML = '';
    for (let i = 0; i < 4; i++) {
        const segment = document.createElement('span');
        segment.className = 'strength-segment';
        meter.appendChild(segment);
    }

    let textEl = strengthContainer.querySelector('.strength-text');
    if (!textEl) {
        textEl = document.createElement('div');
        textEl.className = 'strength-text';
        textEl.setAttribute('role', 'status');
        textEl.setAttribute('aria-live', 'polite');
        strengthContainer.appendChild(textEl);
    }
    let labelEl = textEl.querySelector('.strength-text__label');
    if (!labelEl) {
        labelEl = document.createElement('span');
        labelEl.className = 'strength-text__label';
        textEl.insertBefore(labelEl, textEl.firstChild);
    }

    let labels = {};
    try {
        labels = JSON.parse(strengthContainer.getAttribute('data-labels') || '{}') || {};
    } catch (e) {
        labels = {};
    }
    const fallbackLabels = {
        1: lang === 'ru' ? 'Очень слабый' : 'Very weak',
        2: lang === 'ru' ? 'Слабый' : 'Weak',
        3: lang === 'ru' ? 'Хороший' : 'Good',
        4: lang === 'ru' ? 'Надёжный' : 'Strong'
    };

    const segments = Array.prototype.slice.call(meter.querySelectorAll('.strength-segment'));

    function getPasswordLevel(password) {
        if (!password) return 0;

        let score = 0;
        if (password.length >= 8) score++;
        if (password.length >= 12) score++;
        if (/[a-z]/.test(password) && /[A-Z]/.test(password)) score++;
        if (/[0-9]/.test(password)) score++;
        if (/[^A-Za-z0-9]/.test(password)) score++;

        if (password.length < 8) return 1;
        if (password.length < 10 && score < 3) return 1;

        if (score <= 2) return 1;
        if (score === 3) return 2;
        if (score === 4) return 3;
        return 4;
    }

    function updateStrength() {
        const password = passwordInput.value;
        const level = getPasswordLevel(password);

        strengthContainer.setAttribute('data-level', String(level));

        segments.forEach(function (segment, index) {
            segment.classList.toggle('is-filled', index < level);
        });

        if (!password) {
            labelEl.textContent = '';
            strengthContainer.setAttribute('data-level', '0');
            return;
        }

        labelEl.textContent = labels[level] || fallbackLabels[level];
    }

    passwordInput.addEventListener('input', updateStrength);
    updateStrength();
}

function initPasswordToggle() {
    const passwordFields = document.querySelectorAll('input[type="password"]');
    const lang = getCurrentLang();
    const toggleTitle = lang === 'ru' ? 'Показать/скрыть пароль' : 'Show/hide password';

    passwordFields.forEach(field => {
        if (field.closest('.password-wrapper')?.querySelector('.password-toggle')) {
            return;
        }

        const wrapper = field.parentElement;

        if (!wrapper.classList.contains('password-wrapper')) {
            const newWrapper = document.createElement('div');
            newWrapper.className = 'password-wrapper';
            wrapper.parentNode.insertBefore(newWrapper, wrapper);
            newWrapper.appendChild(field);
        }

        const toggleBtn = document.createElement('button');
        toggleBtn.type = 'button';
        toggleBtn.className = 'password-toggle';
        toggleBtn.title = toggleTitle;
        toggleBtn.innerHTML = '<svg class="icon icon-eye" width="16" height="16" fill="currentColor" style="display: inline-block; vertical-align: middle;"><use href="../templates/default/admin/icons/bs.svg#eye"/></svg>';
        const parent = field.closest('.password-wrapper') || field.parentElement;
        parent.style.position = 'relative';

        parent.appendChild(toggleBtn);

        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const type = field.getAttribute('type') === 'password' ? 'text' : 'password';
            field.setAttribute('type', type);

            const icon = this.querySelector('use');
            if (icon) {
                const href = type === 'password' ? '../templates/default/admin/icons/bs.svg#eye' : '../templates/default/admin/icons/bs.svg#eye-slash';
                icon.setAttribute('href', href);
            }
        });
    });
}

function initDatabaseTest() {
    const testBtn = document.getElementById('test-connection');
    if (!testBtn) return;

    const originalText = testBtn.innerHTML;

    testBtn.addEventListener('click', async function() {
        const form = document.getElementById('db-form');
        const formData = new FormData(form);
        const lang = getCurrentLang();
        const checkingText = lang === 'ru' ? 'Проверка...' : 'Checking...';
        const successText = lang === 'ru' ? 'Подключение успешно!' : 'Connection successful!';
        const errorText = lang === 'ru' ? 'Ошибка' : 'Error';
        const networkErrorText = lang === 'ru' ? 'Ошибка сети' : 'Network error';

        this.disabled = true;
        this.innerHTML = '<span class="spinner"></span> ' + checkingText;

        try {
            const response = await fetch('ajax/test-connection.php', {
                method: 'POST',
                body: formData
            });
            const result = await response.json();

            if (result.success) {
                showNotification(successText, 'success');
            } else {
                showNotification(errorText + ': ' + result.message, 'error');
            }
        } catch (error) {
            showNotification(networkErrorText, 'error');
        } finally {
            this.disabled = false;
            this.innerHTML = originalText;
        }
    });
}

function initProgressIndicator() {
    const progressBar = document.querySelector('.progress-bar');
    if (!progressBar) return;

    const step = parseInt(document.body.dataset.step || 1);
    const progress = (step / 4) * 100;

    setTimeout(() => {
        progressBar.style.width = progress + '%';
    }, 100);
}

function initAutoDetectUrl() {
    const urlField = document.getElementById('site_url');
    if (!urlField || urlField.value) return;

    const protocol = window.location.protocol + '//';
    const host = window.location.host;
    let path = window.location.pathname.split('/install')[0].replace(/\\/g, '/');
    const fullUrl = (protocol + host + path).replace(/\/+$/, '');

    urlField.value = fullUrl;
}

function getNotificationContainer() {
    let container = document.getElementById('install-notifications');
    if (!container) {
        container = document.createElement('div');
        container.id = 'install-notifications';
        container.className = 'install-notifications';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'true');
        document.body.appendChild(container);
    }
    return container;
}

function showNotification(message, type = 'info') {
    const lang = getCurrentLang();
    const titles = {
        success: lang === 'ru' ? 'Готово' : 'Success',
        error: lang === 'ru' ? 'Ошибка' : 'Error',
        warning: lang === 'ru' ? 'Внимание' : 'Warning',
        info: lang === 'ru' ? 'Уведомление' : 'Notice'
    };
    const icons = {
        success: 'M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zm-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 1 0-1.06 1.06l2.613 2.614a.75.75 0 0 0 1.089-.026l4.5-5.25a.75.75 0 0 0-.026-1.06z',
        error: 'M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zM5.354 4.646a.5.5 0 1 0-.708.708L7.293 8l-2.647 2.646a.5.5 0 0 0 .708.708L8 8.707l2.646 2.647a.5.5 0 0 0 .708-.708L8.707 8l2.647-2.646a.5.5 0 0 0-.708-.708L8 7.293 5.354 4.646z',
        warning: 'M8.982 1.566a1.13 1.13 0 0 0-1.96 0L.165 13.233c-.457.778.091 1.767.98 1.767h13.713c.889 0 1.438-.99.98-1.767L8.982 1.566zM8 5c.535 0 .954.462.9.995l-.35 3.507a.552.552 0 0 1-1.1 0L7.1 5.995A.905.905 0 0 1 8 5zm.002 6a1 1 0 1 1 0 2 1 1 0 0 1 0-2z',
        info: 'M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16zm.93-9.412-1 4.705c-.07.34.029.533.304.533.194 0 .487-.07.686-.246l-.088.416c-.287.346-.92.598-1.465.598-.703 0-1.002-.422-.808-1.319l.738-3.468c.064-.293.006-.399-.287-.47l-.451-.081.082-.381 2.29-.287zM8 5.5a1 1 0 1 1 0-2 1 1 0 0 1 0 2z'
    };
    const safeType = Object.prototype.hasOwnProperty.call(titles, type) ? type : 'info';

    const container = getNotificationContainer();

    const notification = document.createElement('div');
    notification.className = `install-toast install-toast--${safeType}`;
    notification.setAttribute('role', 'status');

    const iconWrap = document.createElement('span');
    iconWrap.className = 'install-toast__icon';
    iconWrap.innerHTML = '<svg width="18" height="18" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="' + icons[safeType] + '"/></svg>';

    const body = document.createElement('div');
    body.className = 'install-toast__body';

    const title = document.createElement('div');
    title.className = 'install-toast__title';
    title.textContent = titles[safeType];

    const text = document.createElement('div');
    text.className = 'install-toast__text';
    text.textContent = String(message);

    body.appendChild(title);
    body.appendChild(text);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'install-toast__close';
    close.setAttribute('aria-label', lang === 'ru' ? 'Закрыть' : 'Close');
    close.innerHTML = '<svg width="14" height="14" viewBox="0 0 16 16" fill="currentColor" aria-hidden="true"><path d="M.293.293a1 1 0 0 1 1.414 0L8 6.586 14.293.293a1 1 0 1 1 1.414 1.414L9.414 8l6.293 6.293a1 1 0 0 1-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 0 1-1.414-1.414L6.586 8 .293 1.707a1 1 0 0 1 0-1.414z"/></svg>';

    notification.appendChild(iconWrap);
    notification.appendChild(body);
    notification.appendChild(close);
    container.appendChild(notification);

    requestAnimationFrame(function () {
        notification.classList.add('is-visible');
    });

    let hideTimer = null;
    const remove = function () {
        if (hideTimer) {
            clearTimeout(hideTimer);
        }
        notification.classList.remove('is-visible');
        notification.classList.add('is-hiding');
        setTimeout(function () { notification.remove(); }, 260);
    };

    close.addEventListener('click', remove);
    hideTimer = setTimeout(remove, 5000);
}

window.generatePassword = function() {
    const characterGroups = [
        'abcdefghijkmnopqrstuvwxyz',
        'ABCDEFGHJKLMNPQRSTUVWXYZ',
        '23456789',
        '!@#$%^&*'
    ];
    const allCharacters = characterGroups.join('');
    const randomIndex = function(max) {
        if (window.crypto && window.crypto.getRandomValues) {
            const values = new Uint32Array(1);
            const limit = Math.floor(0x100000000 / max) * max;

            do {
                window.crypto.getRandomValues(values);
            } while (values[0] >= limit);

            return values[0] % max;
        }

        return Math.floor(Math.random() * max);
    };
    const characters = characterGroups.map(group => group.charAt(randomIndex(group.length)));

    while (characters.length < 16) {
        characters.push(allCharacters.charAt(randomIndex(allCharacters.length)));
    }

    for (let index = characters.length - 1; index > 0; index--) {
        const swapIndex = randomIndex(index + 1);
        [characters[index], characters[swapIndex]] = [characters[swapIndex], characters[index]];
    }

    const password = characters.join('');
    const lang = getCurrentLang();
    const generatedText = lang === 'ru' ? 'Пароль сгенерирован' : 'Password generated';
    const passwordField = document.getElementById('admin_password');
    const confirmField = document.getElementById('admin_password_confirm');

    if (passwordField && confirmField) {
        [passwordField, confirmField].forEach(field => {
            field.value = password;
            field.type = 'text';

            const eyeIcon = field.closest('.password-wrapper')?.querySelector('.password-toggle use');
            if (eyeIcon) {
                const href = eyeIcon.getAttribute('href') || '../templates/default/admin/icons/bs.svg#eye';
                eyeIcon.setAttribute('href', href.split('#')[0] + '#eye-slash');
            }

            field.dispatchEvent(new Event('input', { bubbles: true }));
        });

        showNotification(generatedText, 'success');
    }
};