<?php

declare(strict_types=1);

require_once __DIR__ . '/support/database.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$routeParams = [];

function json_response(int $status, array $payload): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_json(): array
{
    $rawBody = file_get_contents('php://input');

    if ($rawBody === false || trim($rawBody) === '') {
        return [];
    }

    $decoded = json_decode($rawBody, true);

    if (!is_array($decoded)) {
        json_response(400, [
            'success' => false,
            'message' => 'Request body harus berupa JSON object yang valid.',
        ]);
    }

    return $decoded;
}

function request_input(): array
{
    $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));

    if (str_contains($contentType, 'application/json')) {
        return request_json();
    }

    if ($_POST !== []) {
        return $_POST;
    }

    return request_json();
}

function require_methods(array $allowedMethods): void
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    $normalized = array_map('strtoupper', $allowedMethods);

    if (!in_array($method, $normalized, true)) {
        header('Allow: ' . implode(', ', $normalized));

        json_response(405, [
            'success' => false,
            'message' => 'Method tidak diizinkan.',
            'allowed_methods' => $normalized,
        ]);
    }
}

function current_path(): string
{
    $requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $requestPath = is_string($requestPath) && $requestPath !== '' ? $requestPath : '/';

    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $basePath = $scriptDir === '/' ? '' : rtrim($scriptDir, '/');

    if ($basePath !== '' && str_starts_with($requestPath, $basePath)) {
        $requestPath = substr($requestPath, strlen($basePath)) ?: '/';
    }

    return '/' . ltrim($requestPath, '/');
}

function api_url(string $path = ''): string
{
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    $basePath = $scriptDir === '/' ? '' : rtrim($scriptDir, '/');
    $normalizedPath = $path === '' ? '' : '/' . ltrim($path, '/');

    return $scheme . '://' . $host . $basePath . $normalizedPath;
}

function set_route_params(array $params): void
{
    $GLOBALS['routeParams'] = array_values($params);
}

function route_param(int $index, ?string $default = null): ?string
{
    return $GLOBALS['routeParams'][$index] ?? $default;
}

$path = current_path();

if ($path === '/') {
    json_response(200, [
        'success' => true,
        'message' => 'Native PHP API server aktif.',
        'api_group' => '/api',
        'example_endpoint' => '/api/auth/login',
    ]);
}

if (!str_starts_with($path, '/api')) {
    json_response(404, [
        'success' => false,
        'message' => 'Route tidak ditemukan. Gunakan prefix /api.',
    ]);
}

$endpoint = trim(substr($path, 4), '/');

if ($endpoint === '') {
    json_response(200, [
        'success' => true,
        'message' => 'API group /api siap dipakai.',
        'available_routes' => [
            'POST /api/auth/login',
            'POST /api/auth/register',
            'POST /api/auth/profile/member/update/{member_code}',
            'GET /api/gym/brand/detail/{gym_code}',
            'POST /api/gym/member/join/{member_code}/{gym_code}',
            'POST /api/gym/member/approve/{member_code}/{gym_code}',
            'GET /api/gym/member/access/{member_code}/{gym_code}',
            'GET /api/gym/member/access/status/{request_token}',
            'GET /api/gym/member/access/scan/{request_token}',
            'POST /api/gym/member/access/scan/{request_token}',
            'GET /api/gym/member/history/{member_code}/{gym_code}',
            'GET /api/gym/member/list/joined/{member_code}',
            'GET /api/gym/member/list/not-joined/{member_code}',
            'GET /api/gym/member/list/all',
        ],
    ]);
}

$segments = array_values(array_filter(explode('/', $endpoint), static fn (string $segment): bool => $segment !== ''));

foreach ($segments as $segment) {
    if (!preg_match('/^[a-zA-Z0-9_-]+$/', $segment)) {
        json_response(400, [
            'success' => false,
            'message' => 'Format route tidak valid.',
        ]);
    }
}

if (
    count($segments) > 4
    && $segments[0] === 'gym'
    && $segments[1] === 'member'
    && $segments[2] === 'list'
    && $segments[3] === 'all'
) {
    json_response(404, [
        'success' => false,
        'message' => 'Endpoint tidak ditemukan.',
        'endpoint' => '/api/' . $endpoint,
    ]);
}

$customRouteMap = [
    'gym/member/access/status' => __DIR__ . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'gym' . DIRECTORY_SEPARATOR . 'member' . DIRECTORY_SEPARATOR . 'access-status.php',
    'gym/member/access/scan' => __DIR__ . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . 'gym' . DIRECTORY_SEPARATOR . 'member' . DIRECTORY_SEPARATOR . 'access-scan.php',
];

$handlerFile = null;
$routeParams = [];
$matchedCustomPrefix = null;

foreach ($customRouteMap as $prefix => $customHandlerFile) {
    $prefixSegments = explode('/', $prefix);

    if (array_slice($segments, 0, count($prefixSegments)) === $prefixSegments) {
        $matchedCustomPrefix = $prefixSegments;
        $handlerFile = $customHandlerFile;
        $routeParams = array_slice($segments, count($prefixSegments));
        break;
    }
}

if ($matchedCustomPrefix === null) {
    for ($length = count($segments); $length > 0; $length--) {
        $candidateSegments = array_slice($segments, 0, $length);
        $candidateFile = __DIR__ . DIRECTORY_SEPARATOR . 'routes' . DIRECTORY_SEPARATOR . 'api' . DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $candidateSegments) . '.php';

        if (is_file($candidateFile)) {
            $handlerFile = $candidateFile;
            $routeParams = array_slice($segments, $length);
            break;
        }
    }
}

if ($handlerFile === null) {
    json_response(404, [
        'success' => false,
        'message' => 'Endpoint tidak ditemukan.',
        'endpoint' => '/api/' . $endpoint,
    ]);
}

set_route_params($routeParams);

require $handlerFile;

