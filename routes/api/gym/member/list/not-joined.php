<?php

declare(strict_types=1);

require_methods(['GET']);

$memberCode = trim((string) route_param(0, ''));

if ($memberCode === '') {
    json_response(400, [
        'success' => false,
        'message' => 'Member code wajib ada di URL.',
    ]);
}

$user = find_user_by_member_code($memberCode);

if ($user === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Member tidak ditemukan.',
    ]);
}

$statement = db()->prepare(
    'SELECT gb.id, gb.gym_code, gb.name, gb.city, gb.address, gb.description,
            mgj.id AS membership_id, mgj.status AS membership_status, mgj.requested_at, mgj.approved_at, mgj.joined_at
     FROM gym_brands gb
     LEFT JOIN member_gym_joins mgj
        ON mgj.gym_brand_id = gb.id AND mgj.user_id = :user_id
     WHERE mgj.id IS NULL OR mgj.status = :status
     ORDER BY gb.name ASC'
);
$statement->execute([
    'user_id' => (int) $user['id'],
    'status' => 'pending',
]);
$rows = $statement->fetchAll();

$gyms = array_map(static function (array $row): array {
    $membership = $row['membership_id'] === null
        ? null
        : [
            'status' => $row['membership_status'],
            'requested_at' => $row['requested_at'],
            'approved_at' => $row['approved_at'],
            'joined_at' => $row['joined_at'],
        ];

    return gym_brand_payload($row, $membership);
}, $rows);

json_response(200, [
    'success' => true,
    'message' => 'List brand gym available berhasil diambil.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'total' => count($gyms),
        'gyms' => $gyms,
    ],
]);