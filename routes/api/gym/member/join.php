<?php

declare(strict_types=1);

require_methods(['POST']);

$memberCode = trim((string) route_param(0, ''));
$gymCode = trim((string) route_param(1, ''));

if ($memberCode === '' || $gymCode === '') {
    json_response(400, [
        'success' => false,
        'message' => 'Member code dan gym code wajib ada di URL.',
    ]);
}

$user = find_user_by_member_code($memberCode);

if ($user === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Member tidak ditemukan.',
    ]);
}

$brand = find_gym_brand_by_code($gymCode);

if ($brand === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Brand gym tidak ditemukan.',
    ]);
}

$check = db()->prepare(
    'SELECT id, joined_at
     FROM member_gym_joins
     WHERE user_id = :user_id AND gym_brand_id = :gym_brand_id
     LIMIT 1'
);
$check->execute([
    'user_id' => (int) $user['id'],
    'gym_brand_id' => (int) $brand['id'],
]);
$existingJoin = $check->fetch();

if ($existingJoin) {
    json_response(200, [
        'success' => true,
        'message' => 'Member sudah join ke brand gym ini.',
        'data' => [
            'member' => [
                'id' => (int) $user['id'],
                'member_code' => $user['member_code'],
                'name' => $user['name'],
                'email' => $user['email'],
            ],
            'gym' => [
                'id' => (int) $brand['id'],
                'gym_code' => $brand['gym_code'],
                'name' => $brand['name'],
                'city' => $brand['city'],
                'address' => $brand['address'],
                'description' => $brand['description'],
                'is_joined' => true,
                'status' => 'joined',
                'joined_at' => $existingJoin['joined_at'],
            ],
        ],
    ]);
}

$insert = db()->prepare(
    'INSERT INTO member_gym_joins (user_id, gym_brand_id, joined_at, created_at)
     VALUES (:user_id, :gym_brand_id, NOW(), NOW())'
);
$insert->execute([
    'user_id' => (int) $user['id'],
    'gym_brand_id' => (int) $brand['id'],
]);

$joinedAt = db()->query('SELECT NOW() AS joined_at')->fetch()['joined_at'] ?? null;

json_response(201, [
    'success' => true,
    'message' => 'Request join brand gym berhasil.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => [
            'id' => (int) $brand['id'],
            'gym_code' => $brand['gym_code'],
            'name' => $brand['name'],
            'city' => $brand['city'],
            'address' => $brand['address'],
            'description' => $brand['description'],
            'is_joined' => true,
            'status' => 'joined',
            'joined_at' => $joinedAt,
        ],
    ],
]);
