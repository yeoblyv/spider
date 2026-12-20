<?php

declare(strict_types=1);

namespace Tests\Unit\Http\Message;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Http\Message\Stream;
use Spider\Http\Message\UploadedFile;

final class UploadedFileTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'spider-uploaded-file-test-' . bin2hex(random_bytes(8));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
    }

    /** @return iterable<string, array{int}> */
    public static function uploadErrors(): iterable
    {
        yield 'ini size' => [UPLOAD_ERR_INI_SIZE];
        yield 'form size' => [UPLOAD_ERR_FORM_SIZE];
        yield 'partial' => [UPLOAD_ERR_PARTIAL];
        yield 'no file' => [UPLOAD_ERR_NO_FILE];
        yield 'no tmp dir' => [UPLOAD_ERR_NO_TMP_DIR];
        yield 'cannot write' => [UPLOAD_ERR_CANT_WRITE];
        yield 'extension' => [UPLOAD_ERR_EXTENSION];
    }

    #[DataProvider('uploadErrors')]
    public function test_the_stream_of_a_failed_upload_cannot_be_retrieved(int $error): void
    {
        // PHP reports a failed upload with an empty tmp_name.
        $file = new UploadedFile('', 0, $error);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('upload error');

        $file->getStream();
    }

    #[DataProvider('uploadErrors')]
    public function test_a_failed_upload_cannot_be_moved(int $error): void
    {
        $file = new UploadedFile('', 0, $error);

        try {
            $file->moveTo($this->path('target'));
            self::fail('moveTo() accepted a failed upload.');
        } catch (\RuntimeException $e) {
            self::assertStringContainsString('upload error', $e->getMessage());
        }
        self::assertFileDoesNotExist($this->path('target'));
    }

    public function test_a_stream_backed_partial_upload_cannot_be_moved(): void
    {
        $file = new UploadedFile(Stream::fromString('half a file'), 11, UPLOAD_ERR_PARTIAL);

        try {
            $file->moveTo($this->path('target'));
            self::fail('moveTo() accepted a partial upload.');
        } catch (\RuntimeException) {
        }
        self::assertFileDoesNotExist($this->path('target'));
    }

    /** @return iterable<string, array{int}> */
    public static function invalidErrorCodes(): iterable
    {
        yield 'unknown code' => [99];
        yield 'negative' => [-1];
        yield 'gap in the constants' => [5];
    }

    #[DataProvider('invalidErrorCodes')]
    public function test_an_unknown_error_code_is_rejected(int $error): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new UploadedFile(Stream::fromString(), 0, $error);
    }

    public function test_a_file_backed_upload_without_a_path_throws_a_runtime_exception(): void
    {
        $file = new UploadedFile('', 0, UPLOAD_ERR_OK);

        $this->expectException(\RuntimeException::class);

        $file->getStream();
    }

    public function test_a_file_backed_upload_without_a_path_cannot_be_moved(): void
    {
        $file = new UploadedFile('', 0, UPLOAD_ERR_OK);

        $this->expectException(\RuntimeException::class);

        $file->moveTo($this->path('target'));
    }

    public function test_a_missing_temporary_file_throws_without_a_warning(): void
    {
        $file = new UploadedFile($this->path('missing'), 0, UPLOAD_ERR_OK);

        $this->expectException(\RuntimeException::class);

        $file->getStream();
    }

    public function test_a_file_backed_upload_is_moved(): void
    {
        file_put_contents($this->path('upload'), 'content');
        $file = new UploadedFile($this->path('upload'), 7, UPLOAD_ERR_OK);

        $file->moveTo($this->path('target'));

        self::assertSame('content', file_get_contents($this->path('target')));
        self::assertFileDoesNotExist($this->path('upload'));
    }

    public function test_a_stream_backed_upload_is_copied_to_the_target(): void
    {
        $stream = Stream::fromString('content');
        $stream->read(3);
        $file = new UploadedFile($stream, 7, UPLOAD_ERR_OK);

        $file->moveTo($this->path('target'));

        self::assertSame('content', file_get_contents($this->path('target')));
    }

    public function test_a_second_move_throws(): void
    {
        $file = new UploadedFile(Stream::fromString('content'), 7, UPLOAD_ERR_OK);
        $file->moveTo($this->path('first'));

        $this->expectException(\RuntimeException::class);

        $file->moveTo($this->path('second'));
    }

    public function test_the_stream_of_a_moved_file_cannot_be_retrieved(): void
    {
        $file = new UploadedFile(Stream::fromString('content'), 7, UPLOAD_ERR_OK);
        $file->moveTo($this->path('first'));

        $this->expectException(\RuntimeException::class);

        $file->getStream();
    }

    public function test_an_empty_target_path_is_an_invalid_argument(): void
    {
        $file = new UploadedFile(Stream::fromString('content'), 7, UPLOAD_ERR_OK);

        $this->expectException(\InvalidArgumentException::class);

        $file->moveTo('');
    }

    public function test_moving_a_stream_to_an_unwritable_target_throws_without_a_warning(): void
    {
        $file = new UploadedFile(Stream::fromString('content'), 7, UPLOAD_ERR_OK);

        $this->expectException(\RuntimeException::class);

        $file->moveTo($this->path('missing-directory') . DIRECTORY_SEPARATOR . 'target');
    }

    public function test_moving_a_file_to_an_unwritable_target_throws_without_a_warning(): void
    {
        file_put_contents($this->path('upload'), 'content');
        $file = new UploadedFile($this->path('upload'), 7, UPLOAD_ERR_OK);

        try {
            $file->moveTo($this->path('missing-directory') . DIRECTORY_SEPARATOR . 'target');
            self::fail('moveTo() reported success for an unwritable target.');
        } catch (\RuntimeException) {
        }

        // The failed move leaves the upload usable.
        self::assertSame('content', (string) $file->getStream());
    }

    public function test_metadata_is_reported_as_given(): void
    {
        $file = new UploadedFile(Stream::fromString('content'), 7, UPLOAD_ERR_OK, 'photo.jpg', 'image/jpeg');

        self::assertSame(7, $file->getSize());
        self::assertSame(UPLOAD_ERR_OK, $file->getError());
        self::assertSame('photo.jpg', $file->getClientFilename());
        self::assertSame('image/jpeg', $file->getClientMediaType());
    }

    private function path(string $name): string
    {
        return $this->dir . DIRECTORY_SEPARATOR . $name;
    }
}
