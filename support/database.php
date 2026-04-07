<?php

declare(strict_types=1);

function database_config(): array
{
    static $config = null;

    if ($config === null) {
        /** @var array $config */
        $config = require __DIR__ . '/../config/database.php';
    }

    return $config;
}

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = database_config();
    $dsn = sprintf(
        '%s:host=%s;port=%d;dbname=%s;charset=%s',
        $config['driver'],
        $config['host'],
        $config['port'],
        $config['database'],
        $config['charset']
    );

    try {
        $pdo = new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
    } catch (PDOException $exception) {
        json_response(500, [
            'success' => false,
            'message' => 'Koneksi database gagal.',
            'error' => $exception->getMessage(),
        ]);
    }

    return $pdo;
}

function issue_access_token(int $userId): string
{
    $token = bin2hex(random_bytes(24));

    $statement = db()->prepare(
        'INSERT INTO personal_access_tokens (user_id, token, created_at) VALUES (:user_id, :token, NOW())'
    );
    $statement->execute([
        'user_id' => $userId,
        'token' => hash('sha256', $token),
    ]);

    return $token;
}

function bearer_token(): ?string
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

    if ($authorization === '' && function_exists('getallheaders')) {
        $headers = getallheaders();
        $authorization = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    }

    if (!is_string($authorization) || $authorization === '') {
        return null;
    }

    if (!preg_match('/Bearer\s+(.*)$/i', $authorization, $matches)) {
        return null;
    }

    $token = trim($matches[1]);

    return $token !== '' ? $token : null;
}

function find_user_by_access_token(string $token): ?array
{
    $statement = db()->prepare(
        'SELECT u.id, u.member_code, u.name, u.email, u.phone, u.province_id, u.city_id, u.district_id, u.sub_district_id, u.post_code, u.address
         FROM personal_access_tokens pat
         INNER JOIN users u ON u.id = pat.user_id
         WHERE pat.token = :token
         ORDER BY pat.id DESC
         LIMIT 1'
    );
    $statement->execute([
        'token' => hash('sha256', $token),
    ]);

    $user = $statement->fetch();

    return is_array($user) ? $user : null;
}

function require_auth_user(): array
{
    $token = bearer_token();

    if ($token === null) {
        json_response(401, [
            'success' => false,
            'message' => 'Bearer token wajib dikirim.',
        ]);
    }

    $user = find_user_by_access_token($token);

    if ($user === null) {
        json_response(401, [
            'success' => false,
            'message' => 'Token tidak valid.',
        ]);
    }

    return $user;
}

function generate_member_code(): string
{
    do {
        $parts = [];

        for ($group = 0; $group < 4; $group++) {
            $chunk = '';

            for ($i = 0; $i < 4; $i++) {
                $random = random_int(0, 35);
                $chunk .= $random < 10
                    ? (string) $random
                    : chr(55 + $random);
            }

            $parts[] = $chunk;
        }

        $memberCode = implode('-', $parts);
        $statement = db()->prepare('SELECT id FROM users WHERE member_code = :member_code LIMIT 1');
        $statement->execute(['member_code' => $memberCode]);
    } while ($statement->fetch());

    return $memberCode;
}

function find_user_by_member_code(string $memberCode): ?array
{
    $statement = db()->prepare(
        'SELECT id, member_code, name, email, phone, province_id, city_id, district_id, sub_district_id, post_code, address
         FROM users
         WHERE member_code = :member_code
         LIMIT 1'
    );
    $statement->execute(['member_code' => $memberCode]);

    $user = $statement->fetch();

    return is_array($user) ? $user : null;
}

function find_user_by_id(int $userId): ?array
{
    $statement = db()->prepare(
        'SELECT id, member_code, name, email, phone, province_id, city_id, district_id, sub_district_id, post_code, address
         FROM users
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute([
        'id' => $userId,
    ]);

    $user = $statement->fetch();

    return is_array($user) ? $user : null;
}

function find_gym_brand_by_code(string $gymCode): ?array
{
    $statement = db()->prepare(
        'SELECT id, gym_code, name, city, address, description
         FROM gym_brands
         WHERE gym_code = :gym_code
         LIMIT 1'
    );
    $statement->execute(['gym_code' => $gymCode]);

    $brand = $statement->fetch();

    return is_array($brand) ? $brand : null;
}

function find_gym_brand_by_id(int $gymBrandId): ?array
{
    $statement = db()->prepare(
        'SELECT id, gym_code, name, city, address, description
         FROM gym_brands
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute([
        'id' => $gymBrandId,
    ]);

    $brand = $statement->fetch();

    return is_array($brand) ? $brand : null;
}

function find_member_gym_join(int $userId, int $gymBrandId): ?array
{
    $statement = db()->prepare(
        'SELECT id, user_id, gym_brand_id, status, requested_at, approved_at, joined_at, created_at, updated_at
         FROM member_gym_joins
         WHERE user_id = :user_id AND gym_brand_id = :gym_brand_id
         LIMIT 1'
    );
    $statement->execute([
        'user_id' => $userId,
        'gym_brand_id' => $gymBrandId,
    ]);

    $membership = $statement->fetch();

    return is_array($membership) ? $membership : null;
}

function resolve_gym_membership_status(?array $membership): array
{
    if ($membership === null) {
        return [
            'status' => 'request',
            'is_joined' => false,
            'can_request_join' => true,
            'requested_at' => null,
            'approved_at' => null,
            'joined_at' => null,
        ];
    }

    $status = strtolower(trim((string) ($membership['status'] ?? '')));

    if ($status === '') {
        $status = $membership['joined_at'] !== null ? 'joined' : 'pending';
    }

    if ($status === 'joined') {
        return [
            'status' => 'joined',
            'is_joined' => true,
            'can_request_join' => false,
            'requested_at' => $membership['requested_at'] ?? null,
            'approved_at' => $membership['approved_at'] ?? null,
            'joined_at' => $membership['joined_at'] ?? null,
        ];
    }

    return [
        'status' => 'pending',
        'is_joined' => false,
        'can_request_join' => false,
        'requested_at' => $membership['requested_at'] ?? null,
        'approved_at' => $membership['approved_at'] ?? null,
        'joined_at' => $membership['joined_at'] ?? null,
    ];
}

function gym_brand_payload(array $brand, ?array $membership = null): array
{
    $status = resolve_gym_membership_status($membership);

    return [
        'id' => (int) $brand['id'],
        'gym_code' => $brand['gym_code'],
        'name' => $brand['name'],
        'city' => $brand['city'],
        'address' => $brand['address'],
        'description' => $brand['description'],
        'is_joined' => $status['is_joined'],
        'can_request_join' => $status['can_request_join'],
        'status' => $status['status'],
        'requested_at' => $status['requested_at'],
        'approved_at' => $status['approved_at'],
        'joined_at' => $status['joined_at'],
    ];
}

function find_active_member_gym_join(int $userId, int $gymBrandId): ?array
{
    $membership = find_member_gym_join($userId, $gymBrandId);

    if ($membership === null) {
        return null;
    }

    return strtolower((string) ($membership['status'] ?? '')) === 'joined'
        ? $membership
        : null;
}

function access_request_ttl_seconds(): int
{
    return 60;
}

function expire_stale_member_gym_access_requests(?int $userId = null, ?int $gymBrandId = null): void
{
    $conditions = [
        "status = 'pending'",
        'expires_at <= NOW()',
    ];
    $params = [];

    if ($userId !== null) {
        $conditions[] = 'user_id = :user_id';
        $params['user_id'] = $userId;
    }

    if ($gymBrandId !== null) {
        $conditions[] = 'gym_brand_id = :gym_brand_id';
        $params['gym_brand_id'] = $gymBrandId;
    }

    $statement = db()->prepare(
        'UPDATE member_gym_access_requests
         SET status = \'expired\',
             updated_at = NOW()
         WHERE ' . implode(' AND ', $conditions)
    );
    $statement->execute($params);
}

function expire_active_member_gym_access_requests(int $userId, int $gymBrandId): void
{
    $statement = db()->prepare(
        'UPDATE member_gym_access_requests
         SET status = \'expired\',
             updated_at = NOW()
         WHERE user_id = :user_id
           AND gym_brand_id = :gym_brand_id
           AND status = \'pending\''
    );
    $statement->execute([
        'user_id' => $userId,
        'gym_brand_id' => $gymBrandId,
    ]);
}

function load_member_gym_access_request_by_id(int $requestId): ?array
{
    $statement = db()->prepare(
        'SELECT mgar.id, mgar.user_id, mgar.gym_brand_id, mgar.request_token, mgar.status, mgar.requested_at, mgar.expires_at,
                mgar.scanned_at, mgar.access_log_id, mgar.created_at, mgar.updated_at,
                log.access_method, log.accessed_at
         FROM member_gym_access_requests mgar
         LEFT JOIN member_gym_access_logs log ON log.id = mgar.access_log_id
         WHERE mgar.id = :id
         LIMIT 1'
    );
    $statement->execute([
        'id' => $requestId,
    ]);

    $request = $statement->fetch();

    return is_array($request) ? $request : null;
}

function load_member_gym_access_request_by_token_hash(string $tokenHash): ?array
{
    $statement = db()->prepare(
        'SELECT mgar.id, mgar.user_id, mgar.gym_brand_id, mgar.request_token, mgar.status, mgar.requested_at, mgar.expires_at,
                mgar.scanned_at, mgar.access_log_id, mgar.created_at, mgar.updated_at,
                log.access_method, log.accessed_at
         FROM member_gym_access_requests mgar
         LEFT JOIN member_gym_access_logs log ON log.id = mgar.access_log_id
         WHERE mgar.request_token = :request_token
         LIMIT 1'
    );
    $statement->execute([
        'request_token' => $tokenHash,
    ]);

    $request = $statement->fetch();

    return is_array($request) ? $request : null;
}

function member_gym_access_request_is_expired(array $request): bool
{
    $expiresAt = $request['expires_at'] ?? null;

    if (!is_string($expiresAt) || $expiresAt === '') {
        return false;
    }

    $expiresAtTimestamp = strtotime($expiresAt);

    return $expiresAtTimestamp !== false && $expiresAtTimestamp <= time();
}

function refresh_member_gym_access_request_state(?array $request): ?array
{
    if ($request === null) {
        return null;
    }

    $status = strtolower(trim((string) ($request['status'] ?? 'pending')));

    if ($status !== 'pending' || !member_gym_access_request_is_expired($request)) {
        return $request;
    }

    $statement = db()->prepare(
        'UPDATE member_gym_access_requests
         SET status = \'expired\',
             updated_at = NOW()
         WHERE id = :id
           AND status = \'pending\''
    );
    $statement->execute([
        'id' => (int) $request['id'],
    ]);

    return load_member_gym_access_request_by_id((int) $request['id']) ?? $request;
}

function find_member_gym_access_request_by_id(int $requestId): ?array
{
    return refresh_member_gym_access_request_state(load_member_gym_access_request_by_id($requestId));
}

function find_member_gym_access_request_by_token(string $token): ?array
{
    return refresh_member_gym_access_request_state(
        load_member_gym_access_request_by_token_hash(hash('sha256', $token))
    );
}

function create_member_gym_access_request(int $userId, int $gymBrandId): array
{
    expire_stale_member_gym_access_requests($userId, $gymBrandId);
    expire_active_member_gym_access_requests($userId, $gymBrandId);

    $plainToken = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $plainToken);
    $expiresAt = (new DateTimeImmutable())
        ->modify('+' . access_request_ttl_seconds() . ' seconds')
        ->format('Y-m-d H:i:s');

    $statement = db()->prepare(
        'INSERT INTO member_gym_access_requests (
            user_id,
            gym_brand_id,
            request_token,
            status,
            requested_at,
            expires_at,
            created_at,
            updated_at
        ) VALUES (
            :user_id,
            :gym_brand_id,
            :request_token,
            :status,
            NOW(),
            :expires_at,
            NOW(),
            NOW()
        )'
    );
    $statement->execute([
        'user_id' => $userId,
        'gym_brand_id' => $gymBrandId,
        'request_token' => $tokenHash,
        'status' => 'pending',
        'expires_at' => $expiresAt,
    ]);

    $request = find_member_gym_access_request_by_id((int) db()->lastInsertId());

    return [
        'request' => $request ?? [],
        'request_token' => $plainToken,
    ];
}

function consume_member_gym_access_request(int $requestId, int $userId, int $gymBrandId): array
{
    $connection = db();
    $connection->beginTransaction();

    try {
        $lock = $connection->prepare(
            'SELECT id, status, expires_at
             FROM member_gym_access_requests
             WHERE id = :id
             LIMIT 1
             FOR UPDATE'
        );
        $lock->execute([
            'id' => $requestId,
        ]);

        $request = $lock->fetch();

        if (!is_array($request)) {
            $connection->commit();

            return [];
        }

        $status = strtolower(trim((string) ($request['status'] ?? 'pending')));

        if ($status !== 'pending') {
            $connection->commit();

            return find_member_gym_access_request_by_id($requestId) ?? [];
        }

        $expiresAtTimestamp = strtotime((string) ($request['expires_at'] ?? ''));

        if ($expiresAtTimestamp !== false && $expiresAtTimestamp <= time()) {
            $expire = $connection->prepare(
                'UPDATE member_gym_access_requests
                 SET status = \'expired\',
                     updated_at = NOW()
                 WHERE id = :id'
            );
            $expire->execute([
                'id' => $requestId,
            ]);

            $connection->commit();

            return find_member_gym_access_request_by_id($requestId) ?? [];
        }

        $insertLog = $connection->prepare(
            'INSERT INTO member_gym_access_logs (user_id, gym_brand_id, access_method, accessed_at, created_at)
             VALUES (:user_id, :gym_brand_id, :access_method, NOW(), NOW())'
        );
        $insertLog->execute([
            'user_id' => $userId,
            'gym_brand_id' => $gymBrandId,
            'access_method' => 'qr',
        ]);

        $accessLogId = (int) $connection->lastInsertId();

        $update = $connection->prepare(
            'UPDATE member_gym_access_requests
             SET status = \'scanned\',
                 scanned_at = NOW(),
                 access_log_id = :access_log_id,
                 updated_at = NOW()
             WHERE id = :id'
        );
        $update->execute([
            'access_log_id' => $accessLogId,
            'id' => $requestId,
        ]);

        $connection->commit();
    } catch (Throwable $throwable) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }

        throw $throwable;
    }

    return find_member_gym_access_request_by_id($requestId) ?? [];
}

function member_gym_access_request_flash(array $request): array
{
    $status = strtolower(trim((string) ($request['status'] ?? 'pending')));

    if ($status === 'scanned') {
        $scannedAt = $request['scanned_at'] ?? null;
        $message = 'QR berhasil discan. Silakan masuk.';

        if (is_string($scannedAt) && $scannedAt !== '') {
            $message = 'QR berhasil discan pada ' . $scannedAt . '. Silakan masuk.';
        }

        return [
            'type' => 'success',
            'title' => 'Silakan masuk',
            'message' => $message,
        ];
    }

    if ($status === 'expired') {
        return [
            'type' => 'warning',
            'title' => 'QR sudah expired',
            'message' => 'Masa berlaku QR sudah habis. Silakan refresh untuk meminta QR baru.',
        ];
    }

    return [
        'type' => 'info',
        'title' => 'Menunggu scan',
        'message' => 'QR aktif selama 1 menit. Jika belum discan sampai habis, minta QR baru.',
    ];
}

function member_gym_access_request_payload(array $request, ?string $plainToken = null): array
{
    $status = strtolower(trim((string) ($request['status'] ?? 'pending')));
    $expiresAt = $request['expires_at'] ?? null;
    $expiresAtTimestamp = is_string($expiresAt) ? strtotime($expiresAt) : false;
    $expiresInSeconds = $status === 'pending' && $expiresAtTimestamp !== false
        ? max(0, $expiresAtTimestamp - time())
        : 0;
    $scanUrl = $plainToken !== null ? api_url('/api/gym/member/access/scan/' . rawurlencode($plainToken)) : null;
    $statusUrl = $plainToken !== null ? api_url('/api/gym/member/access/status/' . rawurlencode($plainToken)) : null;

    return [
        'id' => (int) ($request['id'] ?? 0),
        'status' => $status,
        'display_state' => $status === 'scanned'
            ? 'allow_entry'
            : ($status === 'expired' ? 'expired' : 'pending_scan'),
        'request_token' => $plainToken,
        'requested_at' => $request['requested_at'] ?? null,
        'expires_at' => $expiresAt,
        'expires_in_seconds' => $expiresInSeconds,
        'refresh_after_seconds' => $expiresInSeconds,
        'is_expired' => $status === 'expired',
        'is_scanned' => $status === 'scanned',
        'scanned_at' => $request['scanned_at'] ?? null,
        'scan_url' => $scanUrl,
        'status_url' => $statusUrl,
        'qr_payload' => $scanUrl,
        'flash' => member_gym_access_request_flash($request),
        'access_log' => isset($request['access_log_id']) && $request['access_log_id'] !== null
            ? [
                'id' => (int) $request['access_log_id'],
                'access_method' => $request['access_method'] ?? 'qr',
                'accessed_at' => $request['accessed_at'] ?? null,
            ]
            : null,
    ];
}

function record_member_gym_access(int $userId, int $gymBrandId, string $accessMethod = 'qr'): array
{
    $insert = db()->prepare(
        'INSERT INTO member_gym_access_logs (user_id, gym_brand_id, access_method, accessed_at, created_at)
         VALUES (:user_id, :gym_brand_id, :access_method, NOW(), NOW())'
    );
    $insert->execute([
        'user_id' => $userId,
        'gym_brand_id' => $gymBrandId,
        'access_method' => $accessMethod,
    ]);

    $statement = db()->prepare(
        'SELECT id, user_id, gym_brand_id, access_method, accessed_at, created_at
         FROM member_gym_access_logs
         WHERE id = :id
         LIMIT 1'
    );
    $statement->execute([
        'id' => (int) db()->lastInsertId(),
    ]);

    return $statement->fetch() ?: [];
}

function list_member_gym_access_logs(int $userId, int $gymBrandId, int $limit = 20): array
{
    $limit = max(1, min($limit, 100));

    $statement = db()->prepare(
        "SELECT id, user_id, gym_brand_id, access_method, accessed_at, created_at
         FROM member_gym_access_logs
         WHERE user_id = :user_id AND gym_brand_id = :gym_brand_id
         ORDER BY accessed_at DESC, id DESC
         LIMIT {$limit}"
    );
    $statement->execute([
        'user_id' => $userId,
        'gym_brand_id' => $gymBrandId,
    ]);

    return $statement->fetchAll();
}
