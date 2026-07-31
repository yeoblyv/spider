<?php

declare(strict_types=1);

namespace Spider\Config\Parser;

class JsonParser implements ConfigParserInterface
{
    public function supports(string $filePath): bool
    {
        return strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'json';
    }

    /** @return array<string, mixed> */
    public function parse(string $filePath): array
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException("Cannot read JSON file: {$filePath}");
        }
        $json = file_get_contents($filePath);
        $data = json_decode((string)$json, true);
        if (!is_array($data)) {
            throw new \RuntimeException("Error parsing JSON file: {$filePath}");
        }

        return $data;
    }
}
