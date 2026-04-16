document.addEventListener('DOMContentLoaded', function () {
    // Password toggle
    document.querySelectorAll('.toggle-password').forEach(function (toggleButton) {
        toggleButton.addEventListener('click', function (event) {
            event.preventDefault();
            var inputId = this.dataset.target;
            var input = document.getElementById(inputId);
            if (!input) {
                return;
            }

            var icon = this.querySelector('img');
            var showIcon = this.dataset.showIcon;
            var hideIcon = this.dataset.hideIcon;

            if (input.type === 'password') {
                input.type = 'text';
                if (icon && showIcon) {
                    icon.src = showIcon;
                    icon.alt = 'Hide password';
                    this.setAttribute('aria-label', 'Hide password');
                } else {
                    this.textContent = 'Hide';
                    this.setAttribute('aria-label', 'Hide password');
                }
            } else {
                input.type = 'password';
                if (icon && hideIcon) {
                    icon.src = hideIcon;
                    icon.alt = 'Show password';
                    this.setAttribute('aria-label', 'Show password');
                } else {
                    this.textContent = 'Show';
                    this.setAttribute('aria-label', 'Show password');
                }
            }
        });
    });

    // Modal handling
    function showModal(title, message, type = 'success', callback = null, position = 'center') {
        let overlay = document.getElementById('modal-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'modal-overlay';
            document.body.appendChild(overlay);
        }

        overlay.className = 'modal-overlay ' + position;
        overlay.innerHTML = `
            <div class="modal-content${type === 'confirm' ? ' confirm' : ''}">
                <div class="modal-icon"></div>
                <h3></h3>
                <p></p>
                <div class="modal-actions"></div>
            </div>
        `;

        const icon = overlay.querySelector('.modal-icon');
        overlay.querySelector('h3').textContent = title;
        overlay.querySelector('p').textContent = message;
        icon.className = 'modal-icon ' + type;
        icon.textContent = type === 'success' ? '✓' : type === 'error' ? '✕' : '⚠';

        const actions = overlay.querySelector('.modal-actions');
        if (callback) {
            const cancelButton = document.createElement('button');
            cancelButton.className = 'modal-button secondary';
            cancelButton.textContent = 'Batal';
            cancelButton.onclick = function () {
                overlay.classList.remove('show');
            };
            const okButton = document.createElement('button');
            okButton.className = 'modal-button';
            okButton.textContent = 'OK';
            okButton.onclick = function () {
                overlay.classList.remove('show');
                callback();
            };
            actions.appendChild(cancelButton);
            actions.appendChild(okButton);
        } else {
            const okButton = document.createElement('button');
            okButton.className = 'modal-button';
            okButton.textContent = 'OK';
            okButton.onclick = function () {
                overlay.classList.remove('show');
            };
            actions.appendChild(okButton);
        }

        overlay.classList.add('show');
    }

    window.showSuccessModal = function (title, message, callback) {
        showModal(title, message, 'success', callback);
    };

    window.showErrorModal = function (title, message) {
        showModal(title, message, 'error');
    };

    function showConfirmModal(message, callback) {
        showModal('Logout', message, 'confirm', callback);
    }

    document.querySelectorAll('.logout-button').forEach(function (logoutLink) {
        logoutLink.addEventListener('click', function (event) {
            event.preventDefault();
            const href = this.href;
            showConfirmModal('Apakah Anda yakin ingin logout?', function () {
                window.location.href = href;
            });
        });
    });

    // Detect validation messages and show modal
    const errorBox = document.querySelector('.error-box');
    const noticeBox = document.querySelector('.notice');

    if (errorBox) {
        const message = errorBox.textContent.trim();
        showModal('Error', message, 'error');
        errorBox.style.display = 'none';
    }

    if (noticeBox) {
        const message = noticeBox.textContent.trim();
        showModal('Success', message, 'success');
        noticeBox.style.display = 'none';
    }

    // Date/Time formatting - convert to 24-hour format
    document.querySelectorAll('[data-time]').forEach(function (element) {
        const dateStr = element.getAttribute('data-time');
        if (dateStr) {
            const date = new Date(dateStr);
            const formatted = date.toLocaleString('id-ID', {
                year: 'numeric',
                month: '2-digit',
                day: '2-digit',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: false
            }).replace(/\//g, '/').replace(',', '');
            element.textContent = formatted;
        }
    });
});

