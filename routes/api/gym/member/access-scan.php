<?php

declare(strict_types=1);

require_methods(['GET', 'POST']);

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
            'access_request' => member_gym_access_request_payload($accessRequest, $requestToken),
        ],
    ]);
}

$status = strtolower((string) ($accessRequest['status'] ?? 'pending'));

if ($status === 'scanned') {
    json_response(200, [
        'success' => true,
        'message' => 'QR sudah pernah discan. Member sudah boleh masuk.',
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
}

if ($status === 'expired') {
    json_response(410, [
        'success' => false,
        'message' => 'QR request sudah expired.',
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
}

$scannedRequest = consume_member_gym_access_request(
    (int) $accessRequest['id'],
    (int) $user['id'],
    (int) $brand['id']
);
$scannedStatus = strtolower((string) ($scannedRequest['status'] ?? 'pending'));

if ($scannedStatus === 'expired') {
    json_response(410, [
        'success' => false,
        'message' => 'QR request sudah expired.',
        'data' => [
            'member' => [
                'id' => (int) $user['id'],
                'member_code' => $user['member_code'],
                'name' => $user['name'],
                'email' => $user['email'],
            ],
            'gym' => gym_brand_payload($brand, $membership),
            'access_request' => member_gym_access_request_payload($scannedRequest, $requestToken),
        ],
    ]);
}

json_response(201, [
    'success' => true,
    'message' => 'QR berhasil discan. Silakan masuk.',
    'data' => [
        'member' => [
            'id' => (int) $user['id'],
            'member_code' => $user['member_code'],
            'name' => $user['name'],
            'email' => $user['email'],
        ],
        'gym' => gym_brand_payload($brand, $membership),
        'access_request' => member_gym_access_request_payload($scannedRequest, $requestToken),
    ],
]);
