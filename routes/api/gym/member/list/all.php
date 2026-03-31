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
    'SELECT gb.id, gb.gym_code, gb.name, gb.city, gb.address, gb.description, mgj.joined_at
     FROM gym_brands gb
     LEFT JOIN member_gym_joins mgj
        ON mgj.gym_brand_id = gb.id AND mgj.user_id = :user_id
     ORDER BY gb.name ASC'
);
$statement->execute(['user_id' => (int) $user['id']]);
$rows = $statement->fetchAll();

$joinedCount = 0;
$notJoinedCount = 0;
$gyms = array_map(static function (array $row) use (&$joinedCount, &$notJoinedCount): array {
    $isJoined = $row['joined_at'] !== null;

    if ($isJoined) {
        $joinedCount++;
    } else {
        $notJoinedCount++;
    }

    return [
        'id' => (int) $row['id'],
        'gym_code' => $row['gym_code'],
        'name' => $row['name'],
        'city' => $row['city'],
        'address' => $row['address'],
        'description' => $row['description'],
        'is_joined' => $isJoined,
        'status' => $isJoined ? 'joined' : 'not_joined',
        'joined_at' => $row['joined_at'],
    ];
}, $rows);

json_response(200, [
    'success' => true,
    'message' => 'List semua gym berhasil diambil.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'summary' => [
            'total' => count($gyms),
            'joined' => $joinedCount,
            'not_joined' => $notJoinedCount,
        ],
        'gyms' => $gyms,
    ],
]);
