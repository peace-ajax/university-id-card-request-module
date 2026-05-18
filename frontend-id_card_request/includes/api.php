<?php

declare(strict_types=1);

function api_request(string $method, string $path, ?array $payload = null, ?string $token = null): array
{
    $url = backend_api_base() . '/' . ltrim($path, '/');
    $headers = ['Accept: application/json'];
    $body = null;

    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
    }

    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $responseHeaders = [];
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => strtoupper($method),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_HEADERFUNCTION => static function ($curl, string $header) use (&$responseHeaders): int {
            $length = strlen($header);
            $parts = explode(':', $header, 2);

            if (count($parts) === 2) {
                $responseHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }

            return $length;
        },
    ]);

    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }

    $raw = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $error = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return [
            'ok' => false,
            'status' => 0,
            'error' => $error ?: 'Unable to reach API.',
            'data' => null,
            'headers' => $responseHeaders,
        ];
    }

    $decoded = json_decode($raw, true);

    return [
        'ok' => $status >= 200 && $status < 300,
        'status' => $status,
        'error' => $status >= 200 && $status < 300 ? null : (($decoded['message'] ?? null) ?: 'Request failed.'),
        'data' => $decoded,
        'headers' => $responseHeaders,
    ];
}

function api_get(string $path, ?string $token = null): array
{
    return api_request('GET', $path, null, $token);
}

function api_post(string $path, array $payload, ?string $token = null): array
{
    return api_request('POST', $path, $payload, $token);
}

function api_patch(string $path, array $payload = [], ?string $token = null): array
{
    return api_request('PATCH', $path, $payload, $token);
}

function api_auth_login(string $username, string $password): array
{
    $email = filter_var($username, FILTER_VALIDATE_EMAIL) ? $username : null;

    if (!$email) {
        return [
            'ok' => false,
            'status' => 422,
            'error' => 'A valid email address is required.',
            'data' => null,
        ];
    }

    return api_post('auth/login', [
        'email' => $email,
        'password' => $password,
    ]);
}

function api_future_student_profile(?string $token): ?array
{
    if (!$token) return null;

    $response = api_get('auth/me', $token);

    if ($response['ok']) {
        return $response['data']['data'] ?? $response['data']; 
    }

    return null;
}

function api_future_upload(array $file, string $kind, ?string $token): ?array
{
    // 1. Check if PHP itself blocked the upload (e.g., file too large for php.ini)
    if (!$token) {
        die("<h3>DEBUG: Authorization Token is missing!</h3>");
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        die("<h3>DEBUG: PHP failed to receive the file.</h3> Error Code: " . ($file['error'] ?? 'unknown') . ". <br><em>(If error code is 1, the image exceeds your php.ini upload_max_filesize limit.)</em>");
    }

    $candidates = [
        'applications/upload-photo',
        'uploads',
    ];

    foreach ($candidates as $candidate) {
        $url = backend_api_base() . '/' . ltrim($candidate, '/');
        $headers = ['Accept: application/json'];

        if ($token) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }

        $postFields = [
            'kind' => $kind,
            'file' => new CURLFile(
                $file['tmp_name'],
                $file['type'] ?: 'application/octet-stream',
                $file['name'] ?: ($kind . '-upload')
            ),
        ];

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => $postFields,
        ]);

        $raw = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);

        // 2. FORCE DEBUG OUTPUT TO SCREEN for our specific route
        if ($candidate === 'applications/upload-photo') {
            echo "<div style='background:#f8d7da; color:#721c24; padding:20px; border:1px solid #f5c6cb; font-family:sans-serif;'>";
            echo "<h2>🚨 Upload Debug Information</h2>";
            echo "<b>Target URL:</b> " . htmlspecialchars($url) . "<br><br>";
            echo "<b>HTTP Status Code:</b> " . htmlspecialchars((string)$status) . " <em>(200 means success, 404 = route missing, 422 = validation failed, 500 = server crash)</em><br><br>";
            echo "<b>Raw Laravel Response:</b><br>";
            echo "<pre style='background:#fff; padding:10px; border:1px solid #ccc;'>" . htmlspecialchars((string)$raw) . "</pre>";
            echo "</div>";
            exit; // Stop the script here so you can see the error
        }

        $decoded = json_decode((string)$raw, true);
        if (!empty($decoded['data'])) {
            return $decoded['data'];
        }
    }

    return null;
}

