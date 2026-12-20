<?php

declare(strict_types=1);

namespace Spider\Filesystem;

/**
 * Metadata for {@see FilesystemInterface::write()}.
 *
 * Stores that keep metadata with an object, such as S3, send it with the
 * upload. Local storage writes only the bytes: the web server decides the
 * type of a file it serves.
 *
 * @since 1.0.0
 */
final readonly class WriteOptions
{
    /**
     * @param string|null $contentType  The media type, such as "image/png"; null lets the store choose its default.
     * @param string|null $cacheControl A Cache-Control value served with the object, or null for none.
     *
     * @throws \InvalidArgumentException When a value is empty or contains a control character such as CR, LF or NUL.
     */
    public function __construct(
        public ?string $contentType = null,
        public ?string $cacheControl = null,
    ) {
        self::assertHeaderValue('content type', $contentType);
        self::assertHeaderValue('cache control', $cacheControl);
    }

    private static function assertHeaderValue(string $name, ?string $value): void
    {
        if ($value === null) {
            return;
        }
        // Both values become HTTP header values: a CR or LF would let a
        // caller add headers of its own, and other controls are invalid.
        if (trim($value) === '' || preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $value) === 1) {
            throw new \InvalidArgumentException("The {$name} must be a non-empty value without control characters.");
        }
    }
}
