<?php

declare(strict_types=1);

require_methods(['POST']);

$memberCode = trim((string) route_param(0, ''));

if ($memberCode === '') {
    json_response(400, [
        'success' => false,
        'message' => 'Member code wajib ada di URL.',
    ]);
}

$payload = request_input();

$name = trim((string) ($payload['name'] ?? ''));
$phone = trim((string) ($payload['phone'] ?? ''));
$address = trim((string) ($payload['address'] ?? ''));
$provinceId = $payload['province_id'] ?? null;
$cityId = $payload['city_id'] ?? null;
$districtId = $payload['district_id'] ?? null;
$subDistrictId = $payload['sub_district_id'] ?? null;
$postCode = trim((string) ($payload['post_code'] ?? ''));

$errors = [];

if ($name === '') {
    $errors['name'] = ['Nama wajib diisi.'];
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

if ($errors !== []) {
    json_response(422, [
        'success' => false,
        'message' => 'Validasi update profile gagal.',
        'errors' => $errors,
    ]);
}

$statement = db()->prepare(
    'SELECT id, member_code, email
     FROM users
     WHERE member_code = :member_code
     LIMIT 1'
);
$statement->execute(['member_code' => $memberCode]);
$targetUser = $statement->fetch();

if (!$targetUser) {
    json_response(404, [
        'success' => false,
        'message' => 'Member tidak ditemukan.',
    ]);
}

$update = db()->prepare(
    'UPDATE users
     SET name = :name,
         phone = :phone,
         address = :address,
         province_id = :province_id,
         city_id = :city_id,
         district_id = :district_id,
         sub_district_id = :sub_district_id,
         post_code = :post_code,
         updated_at = NOW()
     WHERE id = :id'
);
$update->execute([
    'id' => (int) $targetUser['id'],
    'name' => $name,
    'phone' => $phone,
    'address' => $address,
    'province_id' => (int) $provinceId,
    'city_id' => (int) $cityId,
    'district_id' => (int) $districtId,
    'sub_district_id' => (int) $subDistrictId,
    'post_code' => $postCode,
]);

$refresh = db()->prepare(
    'SELECT id, member_code, name, email, phone, province_id, city_id, district_id, sub_district_id, post_code, address
     FROM users
     WHERE id = :id
     LIMIT 1'
);
$refresh->execute(['id' => (int) $targetUser['id']]);
$user = $refresh->fetch();

json_response(200, [
    'success' => true,
    'message' => 'Profile berhasil diupdate.',
    'data' => [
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
