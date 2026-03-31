<?php

declare(strict_types=1);

require_methods(['POST']);

$payload = request_input();

$name = trim((string) ($payload['name'] ?? ''));
$email = trim((string) ($payload['email'] ?? ''));
$password = (string) ($payload['password'] ?? '');
$phone = trim((string) ($payload['phone'] ?? ''));
$provinceId = $payload['province_id'] ?? null;
$cityId = $payload['city_id'] ?? null;
$districtId = $payload['district_id'] ?? null;
$subDistrictId = $payload['sub_district_id'] ?? null;
$postCode = trim((string) ($payload['post_code'] ?? ''));
$address = trim((string) ($payload['address'] ?? ''));

$errors = [];

if ($name === '') {
    $errors['name'] = ['Nama wajib diisi.'];
}

if ($email === '') {
    $errors['email'] = ['Email wajib diisi.'];
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = ['Format email tidak valid.'];
}

if ($password === '') {
    $errors['password'] = ['Password wajib diisi.'];
} elseif (strlen($password) < 6) {
    $errors['password'] = ['Password minimal 6 karakter.'];
}

if ($phone === '') {
    $errors['phone'] = ['Nomor telepon wajib diisi.'];
} elseif (!preg_match('/^[0-9+\-\s]+$/', $phone)) {
    $errors['phone'] = ['Nomor telepon hanya boleh angka, spasi, plus, atau strip.'];
}

$numericFields = [
    'province_id' => $provinceId,
    'city_id' => $cityId,
    'district_id' => $districtId,
    'sub_district_id' => $subDistrictId,
];

foreach ($numericFields as $field => $value) {
    if ($value === null || $value === '') {
        $errors[$field] = ['Field wajib diisi.'];
        continue;
    }

    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
        $errors[$field] = ['Field harus berupa angka.'];
    }
}

if ($postCode === '') {
    $errors['post_code'] = ['Kode pos wajib diisi.'];
} elseif (!preg_match('/^[0-9]{3,10}$/', $postCode)) {
    $errors['post_code'] = ['Kode pos harus berupa 3 sampai 10 digit angka.'];
}

if ($address === '') {
    $errors['address'] = ['Alamat wajib diisi.'];
}

if (!isset($errors['email'])) {
    $emailCheck = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $emailCheck->execute(['email' => $email]);

    if ($emailCheck->fetch()) {
        $errors['email'] = ['Email sudah terdaftar.'];
    }
}

if ($errors !== []) {
    json_response(422, [
        'success' => false,
        'message' => 'Validasi register gagal.',
        'errors' => $errors,
    ]);
}

$memberCode = generate_member_code();

$statement = db()->prepare(
    'INSERT INTO users (
        member_code,
        name,
        email,
        password,
        phone,
        province_id,
        city_id,
        district_id,
        sub_district_id,
        post_code,
        address,
        created_at,
        updated_at
    ) VALUES (
        :member_code,
        :name,
        :email,
        :password,
        :phone,
        :province_id,
        :city_id,
        :district_id,
        :sub_district_id,
        :post_code,
        :address,
        NOW(),
        NOW()
    )'
);
$statement->execute([
    'member_code' => $memberCode,
    'name' => $name,
    'email' => $email,
    'password' => $password,
    'phone' => $phone,
    'province_id' => (int) $provinceId,
    'city_id' => (int) $cityId,
    'district_id' => (int) $districtId,
    'sub_district_id' => (int) $subDistrictId,
    'post_code' => $postCode,
    'address' => $address,
]);

$userId = (int) db()->lastInsertId();
$token = issue_access_token($userId);

json_response(201, [
    'success' => true,
    'message' => 'Register berhasil.',
    'data' => [
        'token' => $token,
        'token_type' => 'Bearer',
        'user' => [
            'id' => $userId,
            'member_code' => $memberCode,
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'province_id' => (int) $provinceId,
            'city_id' => (int) $cityId,
            'district_id' => (int) $districtId,
            'sub_district_id' => (int) $subDistrictId,
            'post_code' => $postCode,
            'address' => $address,
        ],
    ],
]);
