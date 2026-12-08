// assets/js/validasi.js
// Validasi sisi klien (Constraint Validation API, konfirmasi sandi, dan toggle sandi)

'use strict';

(function () {
    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggles();
        initFormValidation();
    });

    /**
     * Aktifkan tombol tampil/sembunyi kata sandi tanpa mengubah layout input.
     */
    function initPasswordToggles() {
        var toggleButtons = document.querySelectorAll('[data-toggle-password]');

        toggleButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                var targetId = button.getAttribute('data-toggle-password');
                if (!targetId) {
                    return;
                }

                var input = document.getElementById(targetId);
                if (!input) {
                    return;
                }

                var isHidden = input.type === 'password';
                input.type = isHidden ? 'text' : 'password';
                button.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            });
        });
    }

    /**
     * Pasang Constraint Validation API dan validasi kecocokan kata sandi pada form.
     */
    function initFormValidation() {
        var forms = document.querySelectorAll('[data-validate-form]');

        forms.forEach(function (form) {
            var mainPassword = form.querySelector('[data-password-main]');
            var confirmPassword = form.querySelector('[data-password-confirm]');
            var confirmErrorEl = document.getElementById('confirmPasswordError');

            function syncPasswordMatch() {
                if (!mainPassword || !confirmPassword) {
                    return;
                }

                if (confirmPassword.value !== '' && mainPassword.value !== confirmPassword.value) {
                    confirmPassword.setCustomValidity('Konfirmasi kata sandi tidak cocok.');
                    if (confirmErrorEl) {
                        confirmErrorEl.textContent = 'Konfirmasi kata sandi harus sama dengan kata sandi.';
                        confirmErrorEl.hidden = false;
                    }
                } else {
                    confirmPassword.setCustomValidity('');
                    if (confirmErrorEl) {
                        confirmErrorEl.textContent = '';
                        confirmErrorEl.hidden = true;
                    }
                }
            }

            if (mainPassword && confirmPassword) {
                mainPassword.addEventListener('input', syncPasswordMatch);
                confirmPassword.addEventListener('input', syncPasswordMatch);
            }

            form.addEventListener('submit', function (event) {
                syncPasswordMatch();
                form.classList.add('was-validated');

                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();

                    var firstInvalid = form.querySelector(':invalid');
                    if (firstInvalid && typeof firstInvalid.focus === 'function') {
                        firstInvalid.focus();
                    }
                }
            });
        });
    }
})();
