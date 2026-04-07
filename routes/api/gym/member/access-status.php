<?php

declare(strict_types=1);

require_methods(['GET']);

$requestToken = trim((string) route_param(0, ''));

if ($requestToken === '') {
    json_response(400, [
        'success' => false,
        'message' => 'Request token wajib ada di URL.',
    ]);
}

$accessRequest = find_member_gym_access_request_by_token($requestToken);

if ($accessRequest === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Request QR tidak ditemukan.',
    ]);
}

$user = find_user_by_id((int) ($accessRequest['user_id'] ?? 0));
$brand = find_gym_brand_by_id((int) ($accessRequest['gym_brand_id'] ?? 0));

if ($user === null || $brand === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Data request QR tidak valid.',
    ]);
}

$membership = find_member_gym_join((int) $user['id'], (int) $brand['id']);
$status = strtolower((string) ($accessRequest['status'] ?? 'pending'));
$message = 'QR masih aktif dan sedang menunggu scan.';

if ($status === 'scanned') {
    $message = 'QR sudah discan. Silakan masuk.';
} elseif ($status === 'expired') {
    $message = 'QR request sudah expired.';
}

json_response(200, [
    'success' => true,
    'message' => $message,
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => gym_brand_payload($brand, $membership),
        'access_request' => member_gym_access_request_payload($accessRequest, $requestToken),
    ],
]);
