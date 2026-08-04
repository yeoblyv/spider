<?php

declare(strict_types=1);

namespace Tests\Unit\Config;

use PHPUnit\Framework\TestCase;
use Spider\Config\EnvLoader;

final class EnvLoaderTest extends TestCase
{
    /** @var string[] */
    private array $loadedNames = [];

    private string $file;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'spider-env-test-');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);

        foreach ($this->loadedNames as $name) {
            putenv($name);
            unset($_ENV[$name]);
        }
        $this->loadedNames = [];
    }

    public function test_loads_a_plain_key_value_line(): void
    {
        $this->writeEnv(['APP_ENV=dev']);

        self::assertSame('dev', $this->loadAndGet('APP_ENV'));
    }

    public function test_strips_a_trailing_inline_comment(): void
    {
        $this->writeEnv(['LOG_LEVEL=debug      # production should use warning or above']);

        self::assertSame('debug', $this->loadAndGet('LOG_LEVEL'));
    }

    public function test_keeps_a_hash_with_no_preceding_whitespace(): void
    {
        $this->writeEnv(['TOKEN=a#b']);

        self::assertSame('a#b', $this->loadAndGet('TOKEN'));
    }

    public function test_treats_a_line_that_is_only_a_comment_as_empty(): void
    {
        $this->writeEnv(['EMPTY_VALUE=   # just a note, no value']);

        self::assertSame('', $this->loadAndGet('EMPTY_VALUE'));
    }

    public function test_double_quoted_value_keeps_its_hash_verbatim(): void
    {
        $this->writeEnv(['MESSAGE="hello # not a comment"']);

        self::assertSame('hello # not a comment', $this->loadAndGet('MESSAGE'));
    }

    public function test_single_quoted_value_keeps_its_hash_verbatim(): void
    {
        $this->writeEnv(["MESSAGE='single # also not a comment'"]);

        self::assertSame('single # also not a comment', $this->loadAndGet('MESSAGE'));
    }

    public function test_skips_full_line_comments_and_blank_lines(): void
    {
        $this->writeEnv([
            '# a full-line comment',
            '',
            'APP_KEY=abc123',
        ]);

        self::assertSame('abc123', $this->loadAndGet('APP_KEY'));
    }

    public function test_does_not_override_a_variable_already_in_the_environment(): void
    {
        putenv('APP_ENV=prod');
        $_ENV['APP_ENV'] = 'prod';
        $this->loadedNames[] = 'APP_ENV';

        $this->writeEnv(['APP_ENV=dev']);
        EnvLoader::load($this->file);

        self::assertSame('prod', EnvLoader::get('APP_ENV'));
    }

    public function test_missing_file_is_silently_ignored(): void
    {
        EnvLoader::load($this->file . '.does-not-exist');

        self::assertNull(EnvLoader::get('NEVER_SET'));
    }

    /**
     * @param string[] $lines
     */
    private function writeEnv(array $lines): void
    {
        file_put_contents($this->file, implode("\n", $lines) . "\n");
    }

    private function loadAndGet(string $name): mixed
    {
        EnvLoader::load($this->file);
        $this->loadedNames[] = $name;

        return EnvLoader::get($name);
    }
}
