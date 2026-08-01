<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\MakeControllerCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Path\PathProvider;

final class MakeControllerCommandTest extends TestCase
{
    private string $privateDir;

    protected function setUp(): void
    {
        $this->privateDir = sys_get_temp_dir() . '/spider-make-controller-test-' . bin2hex(random_bytes(8));
        mkdir($this->privateDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $dir = $this->privateDir . '/App/Controllers';
        foreach (glob($dir . '/*.php') ?: [] as $file) {
            unlink($file);
        }
        @rmdir($dir);
        @rmdir($this->privateDir . '/App');
        @rmdir($this->privateDir);
    }

    private function paths(): PathProvider
    {
        $paths = new PathProvider();
        $paths->setBasePath('private', $this->privateDir);

        return $paths;
    }

    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    public function test_it_generates_a_controller_file(): void
    {
        $exit = (new MakeControllerCommand($this->paths()))->handle(new Input(['Widget']), $this->consoleOutput());

        $path = $this->privateDir . '/App/Controllers/WidgetController.php';
        self::assertSame(0, $exit);
        self::assertFileExists($path);
        self::assertStringContainsString('class WidgetController extends AbstractController', file_get_contents($path));
    }

    public function test_a_name_already_ending_in_controller_is_not_doubled(): void
    {
        (new MakeControllerCommand($this->paths()))->handle(new Input(['WidgetController']), $this->consoleOutput());

        self::assertFileExists($this->privateDir . '/App/Controllers/WidgetController.php');
        self::assertFileDoesNotExist($this->privateDir . '/App/Controllers/WidgetControllerController.php');
    }

    public function test_missing_the_name_argument_fails(): void
    {
        $exit = (new MakeControllerCommand($this->paths()))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(1, $exit);
    }

    public function test_it_refuses_to_overwrite_an_existing_file_without_force(): void
    {
        $command = new MakeControllerCommand($this->paths());
        $command->handle(new Input(['Widget']), $this->consoleOutput());
        $path = $this->privateDir . '/App/Controllers/WidgetController.php';
        $original = file_get_contents($path);

        $exit = $command->handle(new Input(['Widget']), $this->consoleOutput());

        self::assertSame(1, $exit);
        self::assertSame($original, file_get_contents($path));
    }

    public function test_force_overwrites_an_existing_file(): void
    {
        $command = new MakeControllerCommand($this->paths());
        $command->handle(new Input(['Widget']), $this->consoleOutput());
        $path = $this->privateDir . '/App/Controllers/WidgetController.php';
        file_put_contents($path, '// modified by hand');

        $exit = $command->handle(new Input(['Widget', '--force']), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertStringContainsString('class WidgetController', file_get_contents($path));
    }
}
