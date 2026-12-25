// assets/js/dashboard.js
// Pembaruan dinamis dashboard rekapitulasi gaya Cococart via Fetch API (api/rekap_pesanan.php)
// Keamanan (SR-05): seluruh pembaruan DOM wajib menggunakan textContent, createElement, & createElementNS (tanpa innerHTML).

'use strict';

(function () {
    var SVG_NS = 'http://www.w3.org/2000/svg';

    document.addEventListener('DOMContentLoaded', function () {
        var refreshBtn = document.getElementById('btnRefreshRekap');

        if (refreshBtn) {
            refreshBtn.addEventListener('click', function () {
                fetchDashboardRekap(true);
            });
        }

        // Sinkronisasi awal via Fetch API agar data live & terpantau pada Network DevTools (TC-12)
        fetchDashboardRekap(false);
    });

    function formatRupiah(amount) {
        var num = Number(amount);
        if (!Number.isFinite(num)) {
            num = 0;
        }
        try {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(num));
        } catch (err) {
            return 'Rp ' + String(Math.round(num));
        }
    }

    function setText(id, value) {
        var el = document.getElementById(id);
        if (el) {
            el.textContent = String(value);
        }
    }

    function showBanner(type, message) {
        var banner = document.getElementById('dashboardAlert');
        if (!banner) {
            return;
        }

        if (!message) {
            banner.hidden = true;
            banner.textContent = '';
            return;
        }

        banner.className = 'alert alert--' + type;
        banner.textContent = message;
        banner.hidden = false;
    }

    function getOrderBadgeClass(status) {
        if (status === 'Diproses') {
            return 'status-badge status-badge--process';
        }
        if (status === 'Selesai') {
            return 'status-badge status-badge--done';
        }
        return 'status-badge status-badge--waiting';
    }

    function createPinIconSvg() {
        var svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');

        var path = document.createElementNS(SVG_NS, 'path');
        path.setAttribute('d', 'M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z');
        svg.appendChild(path);

        var circle = document.createElementNS(SVG_NS, 'circle');
        circle.setAttribute('cx', '12');
        circle.setAttribute('cy', '10');
        circle.setAttribute('r', '3');
        svg.appendChild(circle);

        return svg;
    }

    function extractTimeLabel(createdAt) {
        if (typeof createdAt !== 'string' || createdAt.length < 16) {
            return '';
        }
        return createdAt.slice(11, 16) + ' WIB';
    }

    function updateSidebarPendingBadge(count) {
        var pesananLink = document.querySelector('.sidebar-nav a[href="pesanan.php"]');
        if (!pesananLink) {
            return;
        }

        var existingBadge = pesananLink.querySelector('.nav-badge');
        var safeCount = Math.max(0, parseInt(count, 10) || 0);

        if (safeCount === 0) {
            if (existingBadge) {
                existingBadge.remove();
            }
            return;
        }

        if (!existingBadge) {
            existingBadge = document.createElement('span');
            existingBadge.className = 'nav-badge';
            pesananLink.appendChild(existingBadge);
        }

        existingBadge.textContent = String(safeCount);
        existingBadge.setAttribute('title', safeCount + ' pesanan menunggu diproses');
        existingBadge.setAttribute('aria-label', safeCount + ' pesanan menunggu');
    }

    function renderRekapCards(items) {
        var list = document.getElementById('rekapMenuList');
        var emptyState = document.getElementById('rekapEmptyState');

        if (!list || !emptyState) {
            return;
        }

        list.textContent = '';

        if (!Array.isArray(items) || items.length === 0) {
            list.hidden = true;
            emptyState.hidden = false;
            return;
        }

        var fragment = document.createDocumentFragment();

        items.forEach(function (item) {
            var card = document.createElement('article');
            card.className = 'rekap-menu-card';

            var thumbWrap = document.createElement('div');
            thumbWrap.className = 'rekap-menu-thumb-wrap';

            var fotoPath = typeof item.foto_path === 'string' ? item.foto_path.trim() : '';
            if (fotoPath !== '' && fotoPath.indexOf('uploads/products/') === 0) {
                var img = document.createElement('img');
                img.className = 'rekap-menu-thumb';
                img.setAttribute('src', fotoPath);
                img.setAttribute('alt', 'Foto ' + (item.nama_produk || 'Produk'));
                img.setAttribute('loading', 'lazy');
                thumbWrap.appendChild(img);
            } else {
                var fallback = document.createElement('span');
                fallback.textContent = 'Menu';
                thumbWrap.appendChild(fallback);
            }
            card.appendChild(thumbWrap);

            var info = document.createElement('div');
            info.className = 'rekap-menu-info';

            var nameEl = document.createElement('div');
            nameEl.className = 'rekap-menu-name';
            nameEl.textContent = item.nama_produk || '-';
            info.appendChild(nameEl);

            var tags = document.createElement('div');
            tags.className = 'rekap-menu-tags';

            var statusBadge = document.createElement('span');
            statusBadge.className = item.status_ketersediaan === 'Ready'
                ? 'status-badge status-badge--ready'
                : 'status-badge status-badge--po';
            statusBadge.textContent = item.status_ketersediaan || '-';
            tags.appendChild(statusBadge);

            var catEl = document.createElement('span');
            catEl.className = 'rekap-menu-cat';
            catEl.textContent = (item.kategori || '-') + ' · ' + String(item.jumlah_pesanan || 0) + ' order';
            tags.appendChild(catEl);

            info.appendChild(tags);
            card.appendChild(info);

            var metrics = document.createElement('div');
            metrics.className = 'rekap-menu-metrics';

            var qtyEl = document.createElement('span');
            qtyEl.className = 'rekap-menu-qty';
            qtyEl.textContent = String(item.total_porsi || 0) + ' porsi';
            metrics.appendChild(qtyEl);

            var omzetEl = document.createElement('span');
            omzetEl.className = 'rekap-menu-omzet';
            omzetEl.textContent = formatRupiah(item.total_omzet || 0);
            metrics.appendChild(omzetEl);

            card.appendChild(metrics);
            fragment.appendChild(card);
        });

        list.appendChild(fragment);
        list.hidden = false;
        emptyState.hidden = true;
    }

    function renderRecentOrders(orders) {
        var list = document.getElementById('recentOrdersList');
        var emptyState = document.getElementById('recentOrdersEmpty');

        if (!list || !emptyState) {
            return;
        }

        list.textContent = '';

        if (!Array.isArray(orders) || orders.length === 0) {
            list.hidden = true;
            emptyState.hidden = false;
            return;
        }

        var fragment = document.createDocumentFragment();

        orders.forEach(function (order) {
            var li = document.createElement('li');
            li.className = 'cococart-order-card';

            var pinBadge = document.createElement('span');
            pinBadge.className = 'order-pin-badge';
            pinBadge.setAttribute('aria-hidden', 'true');
            pinBadge.appendChild(createPinIconSvg());
            li.appendChild(pinBadge);

            var mid = document.createElement('div');
            mid.className = 'order-card-mid';

            var headline = document.createElement('div');
            headline.className = 'order-card-headline';

            var codeSpan = document.createElement('span');
            codeSpan.className = 'order-card-code';
            codeSpan.textContent = order.kode_pesanan || '-';
            headline.appendChild(codeSpan);

            var timeLabel = extractTimeLabel(order.created_at);
            var suffix = (timeLabel ? ' · ' + timeLabel : '') + ' · ' + (order.titik_cod || '-');
            headline.appendChild(document.createTextNode(suffix));
            mid.appendChild(headline);

            var buyerEl = document.createElement('div');
            buyerEl.className = 'order-card-buyer';
            buyerEl.textContent = order.nama_pembeli || '-';
            mid.appendChild(buyerEl);

            li.appendChild(mid);

            var right = document.createElement('div');
            right.className = 'order-card-right';

            var priceSpan = document.createElement('span');
            priceSpan.className = 'order-card-price';
            priceSpan.textContent = formatRupiah(order.total_harga || 0);
            right.appendChild(priceSpan);

            var statusSpan = document.createElement('span');
            statusSpan.className = getOrderBadgeClass(order.status_pesanan);
            statusSpan.textContent = order.status_pesanan || 'Menunggu';
            right.appendChild(statusSpan);

            li.appendChild(right);
            fragment.appendChild(li);
        });

        list.appendChild(fragment);
        list.hidden = false;
        emptyState.hidden = true;
    }

    function fetchDashboardRekap(isManualTrigger) {
        var refreshBtn = document.getElementById('btnRefreshRekap');
        var btnLabel = refreshBtn ? refreshBtn.querySelector('span') : null;

        if (isManualTrigger && refreshBtn) {
            refreshBtn.disabled = true;
            if (btnLabel) {
                btnLabel.textContent = 'Memuat...';
            }
            showBanner('', '');
        }

        fetch('api/rekap_pesanan.php', {
            method: 'GET',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json'
            }
        })
            .then(function (response) {
                if (response.status === 401) {
                    window.location.href = 'login.php?timeout=1';
                    return null;
                }
                return response.json().then(function (payload) {
                    return { ok: response.ok, payload: payload };
                });
            })
            .then(function (result) {
                if (!result) {
                    return;
                }

                if (!result.ok || !result.payload || result.payload.status !== 'success' || !result.payload.data) {
                    var errMsg = (result.payload && result.payload.message)
                        ? result.payload.message
                        : 'Gagal memuat ulang data rekapitulasi pesanan.';
                    showBanner('error', errMsg);
                    return;
                }

                var data = result.payload.data;
                var summary = data.summary || {};

                setText('statTotalProduk', summary.total_produk_aktif || 0);
                setText(
                    'statProdukCaption',
                    (summary.produk_ready || 0) + ' Ready · ' + (summary.produk_po || 0) + ' PO'
                );

                setText('statPesananHariIni', summary.pesanan_hari_ini || 0);
                setText('statPesananHariIniCaption', 'Tanggal ' + (data.tanggal || '-'));

                setText('statPesananMenunggu', summary.pesanan_menunggu || 0);
                setText(
                    'statPesananMenungguCaption',
                    (summary.pesanan_diproses || 0) + ' Diproses · ' + (summary.pesanan_selesai || 0) + ' Selesai'
                );

                setText('statOmzetHariIni', formatRupiah(summary.omzet_hari_ini || 0));
                setText('rekapLastUpdated', data.updated_at || '-');

                updateSidebarPendingBadge(summary.pesanan_menunggu || 0);
                renderRekapCards(data.rekap_produk_hari_ini || []);
                renderRecentOrders(data.pesanan_terbaru || []);

                if (isManualTrigger) {
                    showBanner('success', 'Data rekapitulasi penjualan berhasil diperbarui.');
                }
            })
            .catch(function () {
                if (isManualTrigger) {
                    showBanner('error', 'Tidak dapat terhubung ke server untuk memuat ulang rekapitulasi.');
                }
            })
            .finally(function () {
                if (isManualTrigger && refreshBtn) {
                    refreshBtn.disabled = false;
                    if (btnLabel) {
                        btnLabel.textContent = 'Muat Ulang Rekap';
                    }
                }
            });
    }
})();
