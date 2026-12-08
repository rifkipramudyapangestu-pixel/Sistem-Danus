<?php
// logout.php
// Modul Keluar Sistem & Penghapusan Sesi Aman (F-WEB-02: SR-01, SR-06)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/audit_logger.php';
require_once __DIR__ . '/includes/auth_guard.php';

if (isset($_SESSION['user_id'])) {
    catatLogAktivitas(
        $pdo,
        (int) $_SESSION['user_id'],
        (string) ($_SESSION['role'] ?? 'guest'),
        'LOGOUT',
        'users',
        (int) $_SESSION['user_id'],
        null,
        ['event' => 'user_logout'],
        'ALLOWED'
    );
}

destroy_user_session();

header('Location: login.php?logout=1');
exit;
