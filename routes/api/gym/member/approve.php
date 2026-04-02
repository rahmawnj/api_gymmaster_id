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

$membership = find_member_gym_join((int) $user['id'], (int) $brand['id']);

if ($membership === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Request join brand gym belum dibuat.',
    ]);
}

$gym = gym_brand_payload($brand, $membership);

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

$update = db()->prepare(
    'UPDATE member_gym_joins
     SET status = :status,
         approved_at = NOW(),
         joined_at = NOW(),
         updated_at = NOW()
     WHERE id = :id'
);
$update->execute([
    'status' => 'joined',
    'id' => (int) $membership['id'],
]);

$updatedMembership = find_member_gym_join((int) $user['id'], (int) $brand['id']);

json_response(200, [
    'success' => true,
    'message' => 'Request join brand gym berhasil disetujui.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => gym_brand_payload($brand, $updatedMembership),
    ],
]);