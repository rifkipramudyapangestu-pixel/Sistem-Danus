<?php
// includes/footer.php
// Template semantik <footer> dan penutup dokumen HTML5 untuk DanusHub

declare(strict_types=1);

$isAuthPage = isset($isAuthPage) && (bool) $isAuthPage;
$extraScripts = isset($extraScripts) && is_array($extraScripts) ? $extraScripts : [];

if (!function_exists('danusEscape')) {
    function danusEscape(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}
?>
<?php if ($isAuthPage): ?>
    </main>
    <footer class="auth-footer">
        <p>&copy; <?php echo date('Y'); ?> DanusHub &mdash; Kelompok 4 D4 TRPL Politeknik Negeri Cilacap</p>
    </footer>
    </div>
<?php else: ?>
    </main>
    <footer class="site-footer">
        <p>&copy; <?php echo date('Y'); ?> DanusHub &mdash; Platform Digital Sentralisasi Pemasaran Danus Kemahasiswaan</p>
        <p class="footer-meta">Kelompok 4 &bull; D4 TRPL Politeknik Negeri Cilacap</p>
    </footer>
    </div>
    </div>
    </div>

    <script>
        (function () {
            var toggleBtn = document.getElementById('sidebarToggle');
            var sidebar = document.getElementById('sidebarNav');
            var backdrop = document.getElementById('sidebarBackdrop');

            if (!toggleBtn || !sidebar || !backdrop) {
                return;
            }

            function setSidebarOpen(isOpen) {
                sidebar.classList.toggle('is-open', isOpen);
                backdrop.hidden = !isOpen;
                toggleBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            }

            toggleBtn.addEventListener('click', function () {
                var willOpen = !sidebar.classList.contains('is-open');
                setSidebarOpen(willOpen);
            });

            backdrop.addEventListener('click', function () {
                setSidebarOpen(false);
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
                    setSidebarOpen(false);
                    toggleBtn.focus();
                }
            });
        })();
    </script>
<?php endif; ?>

<?php foreach ($extraScripts as $scriptPath): ?>
    <?php if (is_string($scriptPath) && $scriptPath !== ''): ?>
        <script src="<?php echo danusEscape($scriptPath); ?>" defer></script>
    <?php endif; ?>
<?php endforeach; ?>
</body>

</html>