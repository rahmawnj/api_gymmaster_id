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