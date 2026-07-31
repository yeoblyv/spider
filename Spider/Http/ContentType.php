<?php

declare(strict_types=1);

namespace Spider\Http;

final class ContentType
{
    public static function fromExtension(string $ext): string
    {
        $map = [
            'html' => 'text/html; charset=utf-8',
            'htm' => 'text/html; charset=utf-8',
            'css' => 'text/css; charset=utf-8',
            'js' => 'application/javascript; charset=utf-8',
            'mjs' => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'jsonld' => 'application/ld+json; charset=utf-8',
            'map' => 'application/json; charset=utf-8',
            'svg' => 'image/svg+xml',
            'png' => 'image/png',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'ico' => 'image/x-icon',
            'txt' => 'text/plain; charset=utf-8',
            'md' => 'text/markdown; charset=utf-8',
            'pdf' => 'application/pdf',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'wasm' => 'application/wasm',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'csv' => 'text/csv; charset=utf-8',
            'zip' => 'application/zip',
            'xml' => 'application/xml; charset=utf-8',
        ];
        $ext = strtolower($ext);
        return $map[$ext] ?? 'application/octet-stream';
    }
}
