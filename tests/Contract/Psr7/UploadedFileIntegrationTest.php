<?php

declare(strict_types=1);

namespace Tests\Contract\Psr7;

use Http\Psr7Test\UploadedFileIntegrationTest as BaseUploadedFileIntegrationTest;
use Psr\Http\Message\UploadedFileInterface;
use Spider\Http\Factory\StreamFactory;
use Spider\Http\Factory\UploadedFileFactory;

/** Runs the php-http PSR-7 conformance suite against Spider's UploadedFile. */
final class UploadedFileIntegrationTest extends BaseUploadedFileIntegrationTest
{
    private const CONTENT = 'writing to tempfile';

    /** @var list<string> Files in the temp directory before the test ran. */
    private array $tempFilesBefore = [];

    public function createSubject(): UploadedFileInterface
    {
        return (new UploadedFileFactory())->createUploadedFile((new StreamFactory())->createStream(self::CONTENT));
    }

    protected function setUp(): void
    {
        $this->tempFilesBefore = $this->movedFileCandidates();
        parent::setUp();
    }

    /**
     * The suite moves files to random names in the system temp directory and
     * leaves them there; remove the ones this test created.
     */
    protected function tearDown(): void
    {
        foreach (array_diff($this->movedFileCandidates(), $this->tempFilesBefore) as $path) {
            if (is_file($path) && file_get_contents($path) === self::CONTENT) {
                unlink($path);
            }
        }
    }

    /** @return list<string> Paths named like the suite's move targets: 'foo' plus uniqid() with more entropy. */
    private function movedFileCandidates(): array
    {
        $paths = glob(sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'foo*') ?: [];

        return array_values(array_filter(
            $paths,
            static fn (string $path): bool => preg_match('/^foo[0-9a-f]{13}\d\.\d{8}$/D', basename($path)) === 1,
        ));
    }
}
