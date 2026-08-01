<?php

declare(strict_types=1);

namespace Spider\Config;

use Spider\Config\Parser\ConfigParserInterface;

/**
 * Loads configuration from one or more files, selecting a parser per file.
 * Later files shallow-merge over earlier ones.
 */
class FileConfig implements ConfigInterface
{
    /** @var array<string, mixed> */
    private array $settings = [];

    /**
     * @param string[]                $filePaths
     * @param ConfigParserInterface[] $parsers
     * @throws \InvalidArgumentException When no parser supports a given file.
     */
    public function __construct(array $filePaths, array $parsers)
    {
        foreach ($filePaths as $file) {
            $parsed = null;
            foreach ($parsers as $parser) {
                if ($parser->supports($file)) {
                    $parsed = $parser->parse($file);
                    break;
                }
            }
            if ($parsed === null) {
                throw new \InvalidArgumentException("No parser for file: {$file}");
            }
            $this->settings = array_merge($this->settings, $parsed);
        }
    }

    public function get(string $key): mixed
    {
        if (!$this->has($key)) {
            throw new \InvalidArgumentException("Config key '{$key}' not found.");
        }
        return $this->settings[$key];
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->settings);
    }

    /** @return array<string, mixed> Every loaded setting, e.g. for ConfigCache to snapshot. */
    public function all(): array
    {
        return $this->settings;
    }
}
