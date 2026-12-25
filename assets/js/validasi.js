// assets/js/validasi.js
// Validasi sisi klien (Constraint Validation API, cek sandi >= 8, konfirmasi real-time, & toggle sandi)
// Catatan: Validasi sisi server di PHP tetap berjalan (Defense in Depth — SR-05).

'use strict';

(function () {
    document.addEventListener('DOMContentLoaded', function () {
        initPasswordToggles();
        initFormValidation();
        initProductFormValidation();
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
    /**
     * Setel pesan galat untuk grup input (misalnya radio button status_ketersediaan).
     */
    function setGroupError(form, fieldName, firstInput, message) {
        if (firstInput) {
            firstInput.setCustomValidity(message);
        }

        var errorSlot = form.querySelector('[data-error-for="' + fieldName + '"]');
        if (errorSlot) {
            errorSlot.textContent = message;
            errorSlot.hidden = (message === '');
        }
    }

    /**
     * Validasi satu field pada form tambah/ubah produk ([data-product-form]).
     */
    function validateProductField(input, form) {
        var name = input.name;
        var rawValue = input.value;
        var trimmed = typeof rawValue === 'string' ? rawValue.trim() : '';

        if (name === 'nama_produk') {
            if (trimmed.length === 0) {
                setFieldError(input, 'Nama produk wajib diisi.');
            } else if (trimmed.length < 2 || trimmed.length > 120) {
                setFieldError(input, 'Nama produk harus antara 2 sampai 120 karakter.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'kategori') {
            var allowedCategories = ['Makanan Berat', 'Camilan', 'Minuman', 'Merchandise'];
            if (allowedCategories.indexOf(trimmed) === -1) {
                setFieldError(input, 'Pilih kategori produk yang valid.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'harga') {
            if (trimmed.length === 0) {
                setFieldError(input, 'Harga produk wajib diisi.');
            } else if (!/^\d+$/.test(trimmed) || parseInt(trimmed, 10) <= 0) {
                setFieldError(input, 'Harga harus berupa bilangan bulat lebih dari 0.');
            } else if (parseInt(trimmed, 10) > 100000000) {
                setFieldError(input, 'Harga melebihi batas maksimum yang diizinkan.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'lokasi_gedung') {
            if (trimmed.length === 0) {
                setFieldError(input, 'Lokasi gedung wajib diisi.');
            } else if (trimmed.length > 80) {
                setFieldError(input, 'Lokasi gedung maksimal 80 karakter.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'status_ketersediaan') {
            var radios = form.querySelectorAll('input[name="status_ketersediaan"]');
            var selected = form.querySelector('input[name="status_ketersediaan"]:checked');
            var firstRadio = radios.length > 0 ? radios[0] : input;
            var isValidStatus = selected && (selected.value === 'Ready' || selected.value === 'PO');

            setGroupError(
                form,
                'status_ketersediaan',
                firstRadio,
                isValidStatus ? '' : 'Status ketersediaan hanya boleh Ready atau PO.'
            );
            return;
        }

        if (name === 'foto') {
            var files = input.files;
            var isRequired = input.hasAttribute('required');
            var maxBytes = 2 * 1024 * 1024;
            var allowedExts = ['jpg', 'jpeg', 'png'];
            var allowedMimes = ['image/jpeg', 'image/png'];

            if (!files || files.length === 0) {
                if (isRequired) {
                    setFieldError(input, 'Foto produk wajib diunggah (JPG, JPEG, atau PNG maksimal 2 MB).');
                } else {
                    setFieldError(input, '');
                }
                return;
            }

            var file = files[0];
            var dotIdx = file.name.lastIndexOf('.');
            var ext = dotIdx !== -1 ? file.name.slice(dotIdx + 1).toLowerCase() : '';

            if (allowedExts.indexOf(ext) === -1 || (file.type && allowedMimes.indexOf(file.type) === -1)) {
                setFieldError(input, 'Format foto hanya mendukung JPG, JPEG, atau PNG.');
            } else if (file.size <= 0 || file.size > maxBytes) {
                setFieldError(input, 'Ukuran foto produk maksimal 2 MB.');
            } else {
                setFieldError(input, '');
            }
            return;
        }

        if (name === 'deskripsi') {
            if (trimmed.length > 2000) {
                setFieldError(input, 'Deskripsi produk maksimal 2000 karakter.');
            } else {
                setFieldError(input, '');
            }
        }
    }

    /**
     * Pasang Constraint Validation API & validasi real-time ke form produk [data-product-form].
     */
    function initProductFormValidation() {
        var forms = document.querySelectorAll('[data-product-form]');

        forms.forEach(function (form) {
            form.noValidate = true;

            var fields = form.querySelectorAll('input, select, textarea');
            fields.forEach(function (field) {
                if (field.type === 'hidden') {
                    return;
                }

                var eventName = (field.tagName === 'SELECT' || field.type === 'file' || field.type === 'radio')
                    ? 'change'
                    : 'input';

                field.addEventListener(eventName, function () {
                    validateProductField(field, form);
                });

                field.addEventListener('blur', function () {
                    validateProductField(field, form);
                });
            });

            form.addEventListener('submit', function (event) {
                fields.forEach(function (field) {
                    if (field.type !== 'hidden') {
                        validateProductField(field, form);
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
