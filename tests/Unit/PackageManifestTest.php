<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The library package must contain only the framework: no application
 * namespace, no console binary, and no defaults resolved from its own
 * install location (which would point inside vendor/ for consumers).
 */
final class PackageManifestTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $manifest;

    protected function setUp(): void
    {
        $manifest = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/composer.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($manifest);
        $this->manifest = $manifest;
    }

    public function test_it_is_the_yeoblyv_spider_library(): void
    {
        self::assertSame('yeoblyv/spider', $this->manifest['name'] ?? null);
        self::assertSame('library', $this->manifest['type'] ?? null);
    }

    public function test_it_autoloads_only_the_framework_namespace(): void
    {
        self::assertSame(['Spider\\' => 'Spider/'], $this->manifest['autoload']['psr-4'] ?? null);
    }

    public function test_it_declares_no_binaries(): void
    {
        self::assertArrayNotHasKey('bin', $this->manifest);
    }

    public function test_framework_code_never_resolves_paths_from_its_own_location(): void
    {
        $offenders = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/Spider', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $code = (string) file_get_contents($file->getPathname());
                if (str_contains($code, '__DIR__') || str_contains($code, '__FILE__')) {
                    $offenders[] = $file->getPathname();
                }
            }
        }

        self::assertSame([], $offenders);
    }
}
