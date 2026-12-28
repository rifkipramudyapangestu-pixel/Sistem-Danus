<?php
// includes/api_token.php
// Helper REST API Pembeli: respons JSON, ekstraksi Bearer Token, penerbitan/pencabutan token SHA-256 (DD-06, BARU-1, BARU-2)

declare(strict_types=1);

require_once __DIR__ . '/audit_logger.php';

const DANUS_API_TOKEN_TTL_SECONDS = 604800; // 7 hari (168 jam)

/**
 * Kirim respons JSON standar dengan header keamanan dan anti-cache, lalu hentikan eksekusi.
 *
 * @param int                 $statusCode
 * @param array<string,mixed> $payload
 * @param array<int|string,string> $extraHeaders
 */
function danus_api_send_json(int $statusCode, array $payload, array $extraHeaders = []): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    foreach ($extraHeaders as $key => $value) {
        if (is_string($key)) {
            header($key . ': ' . $value);
        } elseif (is_string($value) && $value !== '') {
            header($value);
        }
    }

    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    echo $json !== false ? $json : '{"status":"error","message":"Gagal menyusun respons JSON."}';
    exit;
}

/**
 * Pastikan metode HTTP permintaan sesuai dengan daftar metode yang diizinkan.
 *
 * @param string[] $allowedMethods
 */
function danus_api_require_methods(array $allowedMethods): string
{
    $normalized = array_values(array_unique(array_map(
        static fn (string $m): string => strtoupper(trim($m)),
        $allowedMethods
    )));

    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    if (!in_array($method, $normalized, true)) {
        $allowHeader = implode(', ', $normalized);
        danus_api_send_json(
            405,
            [
                'status'  => 'error',
                'message' => 'Metode tidak diizinkan. Gunakan metode ' . $allowHeader . '.',
            ],
            ['Allow' => $allowHeader]
        );
    }

    return $method;
}

/**
 * Baca dan decode body JSON dari php://input.
 *
 * @return array<string,mixed>
 */
function danus_api_read_json_body(): array
{
    $rawBody = file_get_contents('php://input');
    if ($rawBody === false || trim($rawBody) === '') {
        return [];
    }

    $decoded = json_decode($rawBody, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        danus_api_send_json(400, [
            'status'  => 'error',
            'message' => 'Format body JSON tidak valid.',
        ]);
    }

    return $decoded;
}

/**
 * Ambil nilai header Authorization mentah (mendukung fallback Apache / Laragon / FastCGI).
 */
function _danus_api_get_authorization_header(): ?string
{
    if (!empty($_SERVER['HTTP_AUTHORIZATION']) && is_string($_SERVER['HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['HTTP_AUTHORIZATION']);
    }

    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) && is_string($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
        return trim($_SERVER['REDIRECT_HTTP_AUTHORIZATION']);
    }

    $headers = null;
    if (function_exists('apache_request_headers')) {
        $headers = apache_request_headers();
    } elseif (function_exists('getallheaders')) {
        $headers = getallheaders();
    }

    if (is_array($headers)) {
        foreach ($headers as $key => $value) {
            if (is_string($key) && strcasecmp($key, 'Authorization') === 0 && is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed !== '') {
                    return $trimmed;
                }
            }
        }
    }

    return null;
}

/**
 * Ekstrak Bearer Token 64-karakter heksadesimal dari header Authorization.
 */
function danus_api_get_bearer_token(): ?string
{
    $headerValue = _danus_api_get_authorization_header();
    if ($headerValue === null) {
        return null;
    }

    if (preg_match('/^Bearer\s+(.+)$/i', $headerValue, $matches) !== 1) {
        return null;
    }

    $rawToken = trim($matches[1]);
    if (preg_match('/^[a-f0-9]{64}$/i', $rawToken) !== 1) {
        return null;
    }

    return $rawToken;
}

/**
 * Terbitkan Bearer Token baru (256-bit) dan simpan hash SHA-256 ke api_tokens.
 *
 * @return array{token_id: int, access_token: string, token_type: string, expires_at: string}
 */
function danus_api_create_token(PDO $pdo, int $userId, ?string $deviceName = null): array
{
    $rawToken  = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $rawToken);

    $cleanDevice = null;
    if ($deviceName !== null) {
        $trimmed = trim($deviceName);
        if ($trimmed !== '') {
            $cleanDevice = function_exists('mb_substr')
                ? mb_substr($trimmed, 0, 100, 'UTF-8')
                : substr($trimmed, 0, 100);
        }
    }

    $stmtInsert = $pdo->prepare(
        'INSERT INTO api_tokens (user_id, token_hash, device_name, expires_at)
         VALUES (:user_id, :token_hash, :device_name, DATE_ADD(NOW(), INTERVAL 7 DAY))'
    );
    $stmtInsert->execute([
        ':user_id'     => $userId,
        ':token_hash'  => $tokenHash,
        ':device_name' => $cleanDevice,
    ]);

    $tokenId = (int) $pdo->lastInsertId();

    $stmtFetch = $pdo->prepare('SELECT expires_at FROM api_tokens WHERE id = :id LIMIT 1');
    $stmtFetch->execute([':id' => $tokenId]);
    $expiresAt = (string) ($stmtFetch->fetchColumn() ?: date('Y-m-d H:i:s', time() + DANUS_API_TOKEN_TTL_SECONDS));

    return [
        'token_id'     => $tokenId,
        'access_token' => $rawToken,
        'token_type'   => 'Bearer',
        'expires_at'   => $expiresAt,
    ];
}

/**
 * Autentikasi permintaan endpoint pembeli menggunakan Bearer Token.
 *
 * @return array{
 *     token_id: int,
 *     raw_token: string,
 *     user: array{id: int, nama_lengkap: string, email: string, no_wa: string, role: string, created_at: string}
 * }
 */
function danus_api_authenticate_buyer(PDO $pdo, string $endpointName): array
{
    $rawToken = danus_api_get_bearer_token();
    if ($rawToken === null) {
        danus_api_send_json(401, [
            'status'  => 'error',
            'message' => 'Token autentikasi tidak valid atau telah berakhir.',
        ]);
    }

    $tokenHash = hash('sha256', $rawToken);

    try {
        $stmt = $pdo->prepare(
            'SELECT t.id AS token_id,
                    t.revoked_at,
                    CASE WHEN t.expires_at <= NOW() THEN 1 ELSE 0 END AS is_expired,
                    u.id AS user_id,
                    u.nama_lengkap,
                    u.email,
                    u.no_wa,
                    u.role,
                    u.created_at
             FROM api_tokens t
             INNER JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = :token_hash
             LIMIT 1'
        );
        $stmt->execute([':token_hash' => $tokenHash]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('API token authentication query failed: ' . $e->getMessage());
        danus_api_send_json(500, [
            'status'  => 'error',
            'message' => 'Terjadi kesalahan pada server. Silakan coba lagi nanti.',
        ]);
    }

    if (!$row || $row['revoked_at'] !== null || (int) $row['is_expired'] === 1) {
        danus_api_send_json(401, [
            'status'  => 'error',
            'message' => 'Token autentikasi tidak valid atau telah berakhir.',
        ]);
    }

    $userId = (int) $row['user_id'];
    $role   = (string) $row['role'];

    if ($role !== 'pembeli') {
        catatLogAktivitas(
            $pdo,
            $userId,
            $role,
            'ACCESS_DENIED',
            'users',
            $userId,
            null,
            [
                'endpoint' => $endpointName,
                'reason'   => 'role_not_pembeli',
            ],
            'DENIED'
        );

        danus_api_send_json(403, [
            'status'  => 'error',
            'message' => 'Akses tidak diizinkan untuk peran Anda.',
        ]);
    }

    try {
        $stmtTouch = $pdo->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = :id');
        $stmtTouch->execute([':id' => (int) $row['token_id']]);
    } catch (PDOException $e) {
        error_log('Failed to update api_tokens.last_used_at: ' . $e->getMessage());
    }

    return [
        'token_id'  => (int) $row['token_id'],
        'raw_token' => $rawToken,
        'user'      => [
            'id'           => $userId,
            'nama_lengkap' => (string) $row['nama_lengkap'],
            'email'        => (string) $row['email'],
            'no_wa'        => (string) $row['no_wa'],
            'role'         => $role,
            'created_at'   => (string) $row['created_at'],
        ],
    ];
}

/**
 * Cabut satu token sesi berdasarkan raw token.
 */
function danus_api_revoke_token(PDO $pdo, string $rawToken): bool
{
    if (preg_match('/^[a-f0-9]{64}$/i', $rawToken) !== 1) {
        return false;
    }

    $tokenHash = hash('sha256', $rawToken);
    $stmt = $pdo->prepare(
        'UPDATE api_tokens
         SET revoked_at = NOW()
         WHERE token_hash = :token_hash AND revoked_at IS NULL'
    );
    $stmt->execute([':token_hash' => $tokenHash]);

    return $stmt->rowCount() > 0;
}

/**
 * Cabut seluruh token aktif milik pengguna (opsional mengecualikan token saat ini).
 */
function danus_api_revoke_all_user_tokens(PDO $pdo, int $userId, ?string $exceptRawToken = null): int
{
    if ($exceptRawToken !== null && preg_match('/^[a-f0-9]{64}$/i', $exceptRawToken) === 1) {
        $exceptHash = hash('sha256', $exceptRawToken);
        $stmt = $pdo->prepare(
            'UPDATE api_tokens
             SET revoked_at = NOW()
             WHERE user_id = :user_id
               AND revoked_at IS NULL
               AND token_hash <> :except_hash'
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':except_hash' => $exceptHash,
        ]);

        return $stmt->rowCount();
    }

    $stmt = $pdo->prepare(
        'UPDATE api_tokens
         SET revoked_at = NOW()
         WHERE user_id = :user_id AND revoked_at IS NULL'
    );
    $stmt->execute([':user_id' => $userId]);

    return $stmt->rowCount();
}
