<?php

declare(strict_types=1);

require_methods(['GET']);

$memberCode = trim((string) route_param(0, ''));
$gymCode = trim((string) route_param(1, ''));
$limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 20;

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
$logs = list_member_gym_access_logs((int) $user['id'], (int) $brand['id'], $limit);

$history = array_map(static function (array $row): array {
    return [
        'id' => (int) $row['id'],
        'access_method' => $row['access_method'],
        'accessed_at' => $row['accessed_at'],
    ];
}, $logs);

json_response(200, [
    'success' => true,
    'message' => 'History akses member berhasil diambil.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => gym_brand_payload($brand, $membership),
        'summary' => [
            'total' => count($history),
            'limit' => max(1, min($limit, 100)),
        ],
        'history' => $history,
    ],
]);