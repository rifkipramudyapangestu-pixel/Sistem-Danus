<?php
// includes/audit_logger.php
// Helper append-only untuk activity_logs (SR-06, AR-05)

declare(strict_types=1);

/**
 * Catat aktivitas ke activity_logs. TIDAK PERNAH menyimpan password maupun Bearer Token.
 *
 * @param PDO         $pdo
 * @param int|null    $userId        null jika guest / email tak terdaftar
 * @param string      $userRole      'penjual' | 'pembeli' | 'guest'
 * @param string      $actionType    REGISTER_SELLER|REGISTER_BUYER|LOGIN_SUCCESS|
 *                                   LOGIN_FAILED|LOGOUT|ACCESS_DENIED|
 *                                   UPDATE_BUYER_PROFILE|CHANGE_PASSWORD|
 *                                   CREATE_PRODUCT|UPDATE_PRODUCT|DELETE_PRODUCT|
 *                                   CREATE_ORDER|UPDATE_ORDER_STATUS
 * @param string|null $targetTable   'users'|'api_tokens'|'products'|'orders'|null
 * @param int|null    $targetId
 * @param array|null  $oldValue      snapshot lama (akan di-JSON-kan)
 * @param array|null  $newValue      snapshot baru (akan di-JSON-kan)
 * @param string      $resultStatus  'ALLOWED'|'DENIED'
 * @param bool        $throwOnError  true jika dipanggil di dalam transaksi PDO atomik
 */
function catatLogAktivitas(
    PDO $pdo,
    ?int $userId,
    string $userRole,
    string $actionType,
    ?string $targetTable = null,
    ?int $targetId = null,
    ?array $oldValue = null,
    ?array $newValue = null,
    string $resultStatus = 'ALLOWED',
    bool $throwOnError = false
): void {
    // Sanitasi: pastikan tidak ada field password yang bocor
    $oldValue = _sanitizeLogPayload($oldValue);
    $newValue = _sanitizeLogPayload($newValue);
    $resultStatus = _normalizeResultStatus($resultStatus);

    $sql = "INSERT INTO activity_logs
              (user_id, user_role, action_type, target_table, target_id,
               old_value, new_value, result_status)
            VALUES
              (:user_id, :user_role, :action_type, :target_table, :target_id,
               :old_value, :new_value, :result_status)";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':user_id'      => $userId,
            ':user_role'    => $userRole,
            ':action_type'  => $actionType,
            ':target_table' => $targetTable,
            ':target_id'    => $targetId,
            ':old_value'    => $oldValue ? json_encode($oldValue, JSON_UNESCAPED_UNICODE) : null,
            ':new_value'    => $newValue ? json_encode($newValue, JSON_UNESCAPED_UNICODE) : null,
            ':result_status'=> $resultStatus,
        ]);
    } catch (PDOException $e) {
        // Audit log gagal WAJIB dicatat di error_log server;
        // jika di dalam transaksi atomik ($throwOnError = true), lempar ulang agar transaksi rollBack()
        error_log('Audit log failed: ' . $e->getMessage());
        if ($throwOnError) {
            throw $e;
        }
    }
}

/**
 * Hapus field sensitif secara rekursif dari payload sebelum disimpan (SR-06 & DD-06: tanpa password/token).
 */
function _sanitizeLogPayload(?array $payload): ?array
{
    if ($payload === null) {
        return null;
    }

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
    foreach ($payload as $key => $value) {
        if (is_string($key) && in_array(strtolower($key), $forbidden, true)) {
            unset($payload[$key]);
            continue;
        }
        if (is_array($value)) {
            $payload[$key] = _sanitizeLogPayload($value);
        }
    }
    return $payload;
}

/**
 * Normalisasi result_status agar kompatibel dengan ENUM('ALLOWED','DENIED') di database.
 */
function _normalizeResultStatus(string $status): string
{
    $normalized = strtoupper(trim($status));
    $map = [
        'BERHASIL' => 'ALLOWED',
        'ALLOWED'  => 'ALLOWED',
        'DITOLAK'  => 'DENIED',
        'DENIED'   => 'DENIED',
    ];

    return $map[$normalized] ?? 'DENIED';
}