<?php

namespace Spider\Config\Parser;

class JsonParser implements ConfigParserInterface
{
    public function supports($filePath)
    {
        return strtolower(pathinfo($filePath, PATHINFO_EXTENSION)) === 'json';
    }

    public function parse($filePath)
    {
        if (!file_exists($filePath) || !is_readable($filePath)) {
            throw new \RuntimeException("Cannot read JSON file: {$filePath}");
        }
        $json = file_get_contents($filePath);
        $data = json_decode($json, true);
        if (!is_array($data)) {
            throw new \RuntimeException("Error parsing JSON file: {$filePath}");
        }
        
        return $data;
    }
}
