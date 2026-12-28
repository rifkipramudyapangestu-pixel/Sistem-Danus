<?php
// log_aktivitas.php
// Modul Riwayat Audit Aktivitas Akun Penjual — Read-Only / Append-Only (F-WEB-07: SR-06, AR-05, TC-12)

declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth_guard.php';
require_once __DIR__ . '/includes/product_helper.php';

require_seller_auth();

$sellerId = (int) $_SESSION['user_id'];

const DANUS_AUDIT_ACTION_TYPES = [
    'LOGIN_SUCCESS',
    'LOGIN_FAILED',
    'ACCESS_DENIED',
    'REGISTER_SELLER',
    'LOGOUT',
    'CREATE_PRODUCT',
    'UPDATE_PRODUCT',
    'DELETE_PRODUCT',
    'UPDATE_ORDER_STATUS',
];

const DANUS_AUDIT_RESULT_STATUSES = [
    'ALLOWED',
    'DENIED',
];

$filterAction = trim((string) ($_GET['action'] ?? ''));
if ($filterAction !== '' && !in_array($filterAction, DANUS_AUDIT_ACTION_TYPES, true)) {
    $filterAction = '';
}

$filterResult = trim((string) ($_GET['result'] ?? ''));
if ($filterResult !== '' && !in_array($filterResult, DANUS_AUDIT_RESULT_STATUSES, true)) {
    $filterResult = '';
}

/**
 * Dekode JSON nilai audit dan pastikan tidak pernah memuat field sensitif (Defense in Depth — SR-06).
 *
 * @return array<string, mixed>|null
 */
function danus_decode_audit_json(?string $rawJson): ?array
{
    if ($rawJson === null || trim($rawJson) === '') {
        return null;
    }

    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        return null;
    }

    $sanitize = static function (array $data) use (&$sanitize): array {
        $forbidden = [
            'password',
            'password_hash',
            'confirm_password',
            'current_password',
            'old_password',
            'new_password',
            'confirm_new_password',
            'csrf_token',
            'token',
            'access_token',
            'bearer_token',
            'refresh_token',
            'token_hash',
            'authorization',
        ];
        foreach ($data as $key => $val) {
            if (is_string($key) && in_array(strtolower($key), $forbidden, true)) {
                unset($data[$key]);
                continue;
            }
            if (is_array($val)) {
                $data[$key] = $sanitize($val);
            }
        }
        return $data;
    };

    return $sanitize($decoded);
}

/**
 * Format ringkasan perubahan nilai lama/baru untuk tampilan read-only log audit.
 *
 * @return array{mode: string, items: array<int, array<string, string>>}
 */
function danus_format_audit_diff(?string $oldJson, ?string $newJson): array
{
    $old = danus_decode_audit_json($oldJson);
    $new = danus_decode_audit_json($newJson);

    if ($old === null && $new === null) {
        return ['mode' => 'empty', 'items' => []];
    }

    if ($old !== null && $new !== null) {
        $changes = [];
        $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
        foreach ($allKeys as $key) {
            $oldVal = $old[$key] ?? null;
            $newVal = $new[$key] ?? null;
            if ($oldVal !== $newVal) {
                $changes[] = [
                    'field' => (string) $key,
                    'old'   => is_scalar($oldVal) ? (string) $oldVal : ($oldVal === null ? '-' : json_encode($oldVal)),
                    'new'   => is_scalar($newVal) ? (string) $newVal : ($newVal === null ? '-' : json_encode($newVal)),
                ];
            }
        }
        if (empty($changes)) {
            return [
                'mode'  => 'note',
                'items' => [['label' => 'Tidak ada perubahan kolom utama']],
            ];
        }
        return ['mode' => 'diff', 'items' => $changes];
    }

    $source = $new ?? $old ?? [];
    $prefix = ($new !== null) ? 'new' : 'old';
    $pairs  = [];
    foreach ($source as $key => $val) {
        if ($val === null || $val === '') {
            continue;
        }
        $strVal = is_scalar($val) ? (string) $val : (string) json_encode($val, JSON_UNESCAPED_UNICODE);
        $pairs[] = [
            'field' => (string) $key,
            'value' => danus_truncate($strVal, 64),
        ];
    }

    return [
        'mode'  => $prefix,
        'items' => array_slice($pairs, 0, 4),
    ];
}

$logs      = [];
$loadError = '';

try {
    // Strictly READ-ONLY & scoped ke user_id yang sedang login (PRD F-WEB-07, AR-05)
    $sql = 'SELECT id, user_id, user_role, action_type, target_table, target_id,
                   old_value, new_value, result_status, created_at
            FROM activity_logs
            WHERE user_id = :user_id';
    $params = [':user_id' => $sellerId];

    if ($filterAction !== '') {
        $sql .= ' AND action_type = :action_type';
        $params[':action_type'] = $filterAction;
    }

    if ($filterResult !== '') {
        $sql .= ' AND result_status = :result_status';
        $params[':result_status'] = $filterResult;
    }

    $sql .= ' ORDER BY created_at DESC, id DESC LIMIT 50';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('Fetch activity logs failed: ' . $e->getMessage());
    $loadError = 'Gagal memuat riwayat aktivitas akun. Silakan muat ulang halaman.';
}

$hasActiveFilter = ($filterAction !== '' || $filterResult !== '');

$pageTitle   = 'Log Aktivitas — DanusGo';
$activeMenu  = 'log_aktivitas';
$headerTitle = 'Log Aktivitas & Audit Sistem';

require_once __DIR__ . '/includes/header.php';
?>
<section class="page-header" aria-label="Informasi Log Audit">
    <div>
        <p class="page-subtitle">
            Menampilkan maksimal 50 aktivitas terbaru akun <strong><?php echo danusEscape($_SESSION['nama_lengkap'] ?? 'Penjual'); ?></strong>.
        </p>
    </div>
    <a href="dashboard.php" class="btn btn--secondary">Kembali ke Dashboard</a>
</section>

<div class="alert alert--info" role="note">
    <p>
        <strong>Mode Baca Saja (Append-Only):</strong> Catatan audit aktivitas keamanan tidak dapat diubah atau dihapus melalui aplikasi demi menjaga akuntabilitas dan integritas data (SR-06 &amp; AR-05). Kata sandi tidak pernah dicatat di log ini.
    </p>
</div>

<?php if ($loadError !== ''): ?>
    <div class="alert alert--error" role="alert">
        <p><?php echo danusEscape($loadError); ?></p>
    </div>
<?php endif; ?>

<section class="table-card" aria-labelledby="auditLogTitle">
    <div class="catalog-toolbar">
        <div>
            <h2 id="auditLogTitle" class="table-card-title">Riwayat Audit Aktivitas (Read-Only)</h2>
            <p class="table-card-subtitle">Jejak autentikasi, pengelolaan katalog, pembaruan pesanan COD, dan penolakan akses.</p>
        </div>

        <form method="GET" action="log_aktivitas.php" class="table-toolbar" role="search" aria-label="Filter Log Aktivitas">
            <div class="filter-controls">
                <select name="action" class="filter-select" aria-label="Filter jenis aksi">
                    <option value="">Semua Jenis Aksi</option>
                    <?php foreach (DANUS_AUDIT_ACTION_TYPES as $actionOpt): ?>
                        <option
                            value="<?php echo danusEscape($actionOpt); ?>"
                            <?php echo $filterAction === $actionOpt ? 'selected' : ''; ?>
                        >
                            <?php echo danusEscape($actionOpt); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="result" class="filter-select" aria-label="Filter status hasil">
                    <option value="">Semua Hasil</option>
                    <?php foreach (DANUS_AUDIT_RESULT_STATUSES as $resOpt): ?>
                        <option
                            value="<?php echo danusEscape($resOpt); ?>"
                            <?php echo $filterResult === $resOpt ? 'selected' : ''; ?>
                        >
                            <?php echo danusEscape($resOpt); ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn--secondary">Terapkan</button>
                <?php if ($hasActiveFilter): ?>
                    <a href="log_aktivitas.php" class="btn btn--secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if (empty($logs) && $loadError === ''): ?>
        <div class="empty-state" role="status">
            <h3 class="empty-state-title">Belum Ada Catatan Aktivitas</h3>
            <p class="empty-state-desc">
                <?php if ($hasActiveFilter): ?>
                    Tidak ada catatan aktivitas yang sesuai dengan filter yang dipilih.
                <?php else: ?>
                    Aktivitas akun Anda akan tercatat otomatis di tabel ini setiap kali melakukan operasi penting.
                <?php endif; ?>
            </p>
            <?php if ($hasActiveFilter): ?>
                <a href="log_aktivitas.php" class="btn btn--secondary">Tampilkan Semua Log</a>
            <?php endif; ?>
        </div>
    <?php elseif (!empty($logs)): ?>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Peran</th>
                        <th>Aksi</th>
                        <th>Target</th>
                        <th>Detail / Perubahan</th>
                        <th>Hasil</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <?php
                        $role        = (string) $log['user_role'];
                        $roleClass   = $role === 'penjual' ? 'role-badge--seller' : 'role-badge--guest';
                        $resStatus   = (string) $log['result_status'];
                        $resClass    = $resStatus === 'ALLOWED' ? 'status-badge--allowed' : 'status-badge--denied';
                        $targetLabel = $log['target_table']
                            ? $log['target_table'] . ($log['target_id'] !== null ? ' #' . (int) $log['target_id'] : '')
                            : '-';
                        $diff        = danus_format_audit_diff($log['old_value'], $log['new_value']);
                        ?>
                        <tr>
                            <td class="audit-time"><?php echo danusEscape($log['created_at']); ?></td>
                            <td>
                                <span class="role-badge <?php echo danusEscape($roleClass); ?>">
                                    <?php echo danusEscape($role); ?>
                                </span>
                            </td>
                            <td>
                                <span class="action-code-tag"><?php echo danusEscape($log['action_type']); ?></span>
                            </td>
                            <td class="target-code"><?php echo danusEscape($targetLabel); ?></td>
                            <td>
                                <?php if ($diff['mode'] === 'diff'): ?>
                                    <div class="diff-list">
                                        <?php foreach ($diff['items'] as $chg): ?>
                                            <div class="diff-pill">
                                                <span><?php echo danusEscape($chg['field']); ?>:</span>
                                                <span class="diff-old"><?php echo danusEscape(danus_truncate($chg['old'], 36)); ?></span>
                                                <span class="diff-arrow">&rarr;</span>
                                                <span class="diff-new"><?php echo danusEscape(danus_truncate($chg['new'], 36)); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php elseif ($diff['mode'] === 'new' || $diff['mode'] === 'old'): ?>
                                    <div class="diff-list">
                                        <?php foreach ($diff['items'] as $pair): ?>
                                            <div class="diff-pill">
                                                <span><?php echo danusEscape($pair['field']); ?>:</span>
                                                <span class="<?php echo $diff['mode'] === 'new' ? 'diff-new' : 'diff-old'; ?>">
                                                    <?php echo danusEscape($pair['value']); ?>
                                                </span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php elseif ($diff['mode'] === 'note'): ?>
                                    <span class="diff-empty"><?php echo danusEscape($diff['items'][0]['label']); ?></span>
                                <?php else: ?>
                                    <span class="diff-empty">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo danusEscape($resClass); ?>">
                                    <?php echo danusEscape($resStatus); ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
<?php
require_once __DIR__ . '/includes/footer.php';
