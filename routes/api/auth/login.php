<?php

declare(strict_types=1);

require_methods(['POST']);

$payload = request_input();

$email = trim((string) ($payload['email'] ?? ''));
$password = (string) ($payload['password'] ?? '');

if ($email === '' || $password === '') {
    json_response(422, [
        'success' => false,
        'message' => 'Email dan password wajib diisi.',
        'errors' => [
            'email' => $email === '' ? ['Email wajib diisi.'] : [],
            'password' => $password === '' ? ['Password wajib diisi.'] : [],
        ],
    ]);
}

$statement = db()->prepare(
    'SELECT id, member_code, name, email, password, phone, province_id, city_id, district_id, sub_district_id, post_code, address
     FROM users
     WHERE email = :email
     LIMIT 1'
);
$statement->execute(['email' => $email]);
$user = $statement->fetch();

if (!$user || $password !== (string) $user['password']) {
    json_response(401, [
        'success' => false,
        'message' => 'Email atau password salah.',
    ]);
}

$token = issue_access_token((int) $user['id']);
unset($user['password']);

json_response(200, [
    'success' => true,
    'message' => 'Login berhasil.',
    'data' => [
        'token' => $token,
        'token_type' => 'Bearer',
        'user' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'province_id' => (int) $user['province_id'],
            'city_id' => (int) $user['city_id'],
            'district_id' => (int) $user['district_id'],
            'sub_district_id' => (int) $user['sub_district_id'],
            'post_code' => $user['post_code'],
            'address' => $user['address'],
        ],
    ],
]);
