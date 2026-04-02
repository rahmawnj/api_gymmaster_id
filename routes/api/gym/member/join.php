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

$existingJoin = find_member_gym_join((int) $user['id'], (int) $brand['id']);

if ($existingJoin !== null) {
    $gym = gym_brand_payload($brand, $existingJoin);

    if ($gym['status'] === 'joined') {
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
                'gym' => $gym,
            ],
        ]);
    }

    json_response(200, [
        'success' => true,
        'message' => 'Request join brand gym sedang menunggu persetujuan.',
        'data' => [
            'member' => [
                'id' => (int) $user['id'],
                'member_code' => $user['member_code'],
                'name' => $user['name'],
                'email' => $user['email'],
            ],
            'gym' => $gym,
        ],
    ]);
}

$insert = db()->prepare(
    'INSERT INTO member_gym_joins (user_id, gym_brand_id, status, requested_at, created_at, updated_at)
     VALUES (:user_id, :gym_brand_id, :status, NOW(), NOW(), NOW())'
);
$insert->execute([
    'user_id' => (int) $user['id'],
    'gym_brand_id' => (int) $brand['id'],
    'status' => 'pending',
]);

$membership = find_member_gym_join((int) $user['id'], (int) $brand['id']);

json_response(201, [
    'success' => true,
    'message' => 'Request join brand gym berhasil dikirim.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => gym_brand_payload($brand, $membership),
    ],
]);