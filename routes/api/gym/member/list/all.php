<?php

declare(strict_types=1);

require_methods(['GET']);

$memberCode = isset($_GET['member_code']) ? trim((string) $_GET['member_code']) : '';

$user = null;

if ($memberCode !== '') {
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
         ORDER BY gb.name ASC'
    );
    $statement->execute(['user_id' => (int) $user['id']]);
} else {
    $statement = db()->prepare(
        'SELECT gb.id, gb.gym_code, gb.name, gb.city, gb.address, gb.description
         FROM gym_brands gb
         ORDER BY gb.name ASC'
    );
    $statement->execute();
}

$rows = $statement->fetchAll();

$summary = [
    'request' => 0,
    'pending' => 0,
    'joined' => 0,
];

$gyms = array_map(static function (array $row) use (&$summary): array {
    $membership = isset($row['membership_id']) && $row['membership_id'] !== null
        ? [
            'status' => $row['membership_status'],
            'requested_at' => $row['requested_at'],
            'approved_at' => $row['approved_at'],
            'joined_at' => $row['joined_at'],
        ]
        : null;

    $gym = gym_brand_payload($row, $membership);
    $summary[$gym['status']]++;

    return $gym;
}, $rows);

json_response(200, [
    'success' => true,
    'message' => $user === null
        ? 'List semua gym berhasil diambil tanpa filter member.'
        : 'List semua gym berhasil diambil.',
    'data' => [
        'member' => $user === null
            ? null
            : [
                'id' => (int) $user['id'],
                'member_code' => $user['member_code'],
                'name' => $user['name'],
                'email' => $user['email'],
            ],
        'summary' => [
            'total' => count($gyms),
            'request' => $summary['request'],
            'pending' => $summary['pending'],
            'joined' => $summary['joined'],
        ],
        'gyms' => $gyms,
    ],
]);