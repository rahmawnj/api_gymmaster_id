<?php

declare(strict_types=1);

require_methods(['GET']);

$gymCode = trim((string) route_param(0, ''));

if ($gymCode === '') {
    json_response(400, [
        'success' => false,
        'message' => 'Gym code wajib ada di URL.',
    ]);
}

$brand = find_gym_brand_by_code($gymCode);

if ($brand === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Brand gym tidak ditemukan.',
    ]);
}

json_response(200, [
    'success' => true,
    'message' => 'Detail brand gym berhasil diambil.',
    'data' => [
        'gym' => [
            'id' => (int) $brand['id'],
            'gym_code' => $brand['gym_code'],
            'name' => $brand['name'],
            'city' => $brand['city'],
            'address' => $brand['address'],
            'description' => $brand['description'],
        ],
    ],
]);