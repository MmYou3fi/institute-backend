<?php

declare(strict_types=1);

namespace Core;

final class Cors
{
    public static function handle(): void
    {
        $configured = trim((string) Env::get('CORS_ORIGIN', '*'));
        $requestOrigin = trim((string) ($_SERVER['HTTP_ORIGIN'] ?? ''));

        if ($configured === '' || $configured === '*') {
            if ($requestOrigin !== '') {
                $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
                $sameOrigin = $host !== '' && $requestOrigin === ($scheme . '://' . $host);
                header('Access-Control-Allow-Origin: ' . ($sameOrigin ? $requestOrigin : '*'));
                if ($sameOrigin) {
                    header('Vary: Origin');
                }
            } else {
                header('Access-Control-Allow-Origin: *');
            }
        } else {
            header('Access-Control-Allow-Origin: ' . $configured);
            header('Vary: Origin');
        }

        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization');
        header('Access-Control-Expose-Headers: Content-Disposition');

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }
    }
}