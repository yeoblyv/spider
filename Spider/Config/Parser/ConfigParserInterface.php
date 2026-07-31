<?php

declare(strict_types=1);

namespace Spider\Config\Parser;

/**
 * Parses a configuration file format into an associative array.
 */
interface ConfigParserInterface
{
    /** Whether this parser handles the given file (typically by extension). */
    public function supports(string $filePath): bool;

    /**
     * @return array<string, mixed>
     * @throws \RuntimeException On read or syntax errors.
     */
    public function parse(string $filePath): array;
}
