<?php

declare(strict_types=1);

const PORTAL_NAME = 'Covenant Portal';
const PORTAL_BRAND = 'COVENANT UNIVERSITY';
const DEFAULT_API_BASE = ':8000/api';
const FRONTEND_BASE = '/university-portal/frontend-id_card_request';

function request_scheme(): string
{
    $https = $_SERVER['HTTPS'] ?? '';
    $forwarded = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '';

    if ($https === 'on' || $https === '1' || strtolower((string) $forwarded) === 'https') {
        return 'https';
    }

    return 'http';
}

function frontend_base_path(): string
{
    return rtrim(FRONTEND_BASE, '/');
}

function frontend_url(string $path = '', array $query = []): string
{
    $url = frontend_base_path() . '/' . ltrim($path, '/');

    if ($path === '') {
        $url = frontend_base_path() . '/';
    }

    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }

    return $url;
}

function backend_api_base(): string
{
    $host = '127.0.0.1'; 

    return request_scheme() . '://' . $host . DEFAULT_API_BASE;
}

