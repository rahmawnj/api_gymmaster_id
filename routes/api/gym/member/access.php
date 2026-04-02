<?php

declare(strict_types=1);

require_methods(['GET']);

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

$membership = find_active_member_gym_join((int) $user['id'], (int) $brand['id']);

if ($membership === null) {
    json_response(403, [
        'success' => false,
        'message' => 'Akses ditolak. Membership member di brand gym ini belum aktif.',
        'data' => [
            'member' => [
                'id' => (int) $user['id'],
                'member_code' => $user['member_code'],
                'name' => $user['name'],
                'email' => $user['email'],
            ],
            'gym' => gym_brand_payload($brand, find_member_gym_join((int) $user['id'], (int) $brand['id'])),
        ],
    ]);
}

$accessLog = record_member_gym_access((int) $user['id'], (int) $brand['id'], 'qr');

json_response(201, [
    'success' => true,
    'message' => 'Akses member berhasil dicatat.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => gym_brand_payload($brand, $membership),
        'access_log' => [
            'id' => (int) ($accessLog['id'] ?? 0),
            'access_method' => $accessLog['access_method'] ?? 'qr',
            'accessed_at' => $accessLog['accessed_at'] ?? null,
        ],
    ],
]);