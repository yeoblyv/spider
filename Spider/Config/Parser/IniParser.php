<?php

declare(strict_types=1);

namespace Spider\Config\Parser;

class IniParser implements ConfigParserInterface
{
    public function supports(string $filePath): bool
    {
        return strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'ini';
    }

    /** @return array<string, mixed> */
    public function parse(string $filePath): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException("Cannot read INI file: {$filePath}");
        }
        // process_sections = true groups values under their [section] key.
        $data = parse_ini_file($filePath, true);

        if ($data === false) {
            throw new \RuntimeException("Error parsing INI file: {$filePath}");
        }

        return $data;
    }
}
