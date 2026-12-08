// assets/js/validasi.js
// Validasi sisi klien (Constraint Validation API, cek sandi >= 8, konfirmasi real-time, & toggle sandi)
// Catatan: Validasi sisi server di PHP tetap berjalan (Defense in Depth — SR-05).

'use strict';

(function () {
    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggles();
        initFormValidation();
    });

    /**
     * Setel pesan Constraint Validation API dan tampilkan teks galat via textContent.
     */
    function setFieldError(input, message) {
        if (!input) {
            return;
        }
        input.setCustomValidity(message);

        var form = input.form;
        if (!form || !input.id) {
            return;
        }

        var errorSlot = form.querySelector('[data-error-for="' + input.id + '"]');
        if (errorSlot) {
            errorSlot.textContent = message;
            errorSlot.hidden = (message === '');
        }
    }

    /**
     * Validasi satu field pada form registrasi maupun login.
     */
    function validateField(input, form) {
        var name = input.name;
        var rawValue = input.value;
        var trimmed = rawValue.trim();
        var isRegisterForm = Boolean(form.querySelector('[data-password-confirm], [name="confirm_password"]'));

        if (name === 'nama_lengkap') {
            if (trimmed.length === 0) {
                setFieldError(input, 'Nama lengkap wajib diisi.');
            } else if (trimmed.length < 3 || trimmed.length > 100) {
                setFieldError(input, 'Nama lengkap harus antara 3 sampai 100 karakter.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'nama_organisasi') {
            if (trimmed.length === 0) {
                setFieldError(input, 'Nama organisasi (ORMAWA / UKM) wajib diisi.');
            } else if (trimmed.length > 100) {
                setFieldError(input, 'Nama organisasi maksimal 100 karakter.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'email') {
            setFieldError(input, '');
            if (trimmed.length === 0) {
                setFieldError(input, 'Email wajib diisi.');
            } else if (input.validity.typeMismatch || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmed)) {
                setFieldError(input, 'Format alamat email tidak valid.');
            }
            return;
        }

        if (name === 'no_wa') {
            if (trimmed.length === 0) {
                setFieldError(input, 'Nomor WhatsApp wajib diisi.');
            } else if (!/^[0-9]{10,15}$/.test(trimmed)) {
                setFieldError(input, 'Nomor WhatsApp harus berupa 10–15 digit angka.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'password') {
            if (rawValue.length === 0) {
                setFieldError(input, 'Kata sandi wajib diisi.');
            } else if (isRegisterForm && rawValue.length < 8) {
                setFieldError(input, 'Kata sandi minimal harus 8 karakter.');
            } else {
                setFieldError(input, '');
            }

            if (isRegisterForm) {
                var confirmInput = form.querySelector('[data-password-confirm], [name="confirm_password"]');
                if (confirmInput && (confirmInput.value.length > 0 || form.classList.contains('was-validated'))) {
                    validateField(confirmInput, form);
                }
            }
            return;
        }

        if (name === 'confirm_password') {
            var mainInput = form.querySelector('[data-password-main], [name="password"]');
            var mainValue = mainInput ? mainInput.value : '';

            if (rawValue.length === 0) {
                setFieldError(input, 'Konfirmasi kata sandi wajib diisi.');
            } else if (rawValue !== mainValue) {
                setFieldError(input, 'Konfirmasi kata sandi tidak cocok.');
            } else {
                setFieldError(input, '');
            }
        }
    }

    /**
     * Aktifkan tombol tampil/sembunyikan kata sandi (.password-toggle).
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
                button.setAttribute(
                    'aria-label',
                    isHidden ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
                );
            });
        });
    }

    /**
     * Pasang Constraint Validation API & validasi real-time ke seluruh form [data-validate-form].
     */
    function initFormValidation() {
        var forms = document.querySelectorAll('[data-validate-form]');

        forms.forEach(function (form) {
            form.noValidate = true;

            var fields = form.querySelectorAll('input, select, textarea');
            fields.forEach(function (field) {
                if (field.type === 'hidden') {
                    return;
                }

                field.addEventListener('input', function () {
                    validateField(field, form);
                });

                field.addEventListener('blur', function () {
                    validateField(field, form);
                });
            });

            form.addEventListener('submit', function (event) {
                fields.forEach(function (field) {
                    if (field.type !== 'hidden') {
                        validateField(field, form);
                    }
                });

                form.classList.add('was-validated');

                if (!form.checkValidity()) {
                    event.preventDefault();

                    var firstInvalid = form.querySelector(':invalid');
                    if (firstInvalid && typeof firstInvalid.focus === 'function') {
                        firstInvalid.focus();
                    }
                }
            });
        });
    }
})();
