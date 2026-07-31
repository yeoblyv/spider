<?php

namespace Spider\Config\Parser;

class IniParser implements ConfigParserInterface
{
    public function supports($filePath)
    {
        return strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'ini';
    }

    public function parse($filePath)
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
