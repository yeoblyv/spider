<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Path\PathProvider;

final class MakeControllerCommand implements CommandInterface
{
    public function __construct(private readonly PathProvider $paths)
    {
    }

    public function name(): string
    {
        return 'make:controller';
    }

    public function description(): string
    {
        return 'Generate a new controller class under Private/App/Controllers.';
    }

    public function handle(Input $input, Output $output): int
    {
        $name = $input->argument(0);
        if ($name === null) {
            $output->error('Usage: make:controller <Name> [--force]');

            return 1;
        }

        $class = str_ends_with($name, 'Controller') ? $name : $name . 'Controller';
        $dir = $this->paths->getBasePath('private') . '/App/Controllers';
        $path = "{$dir}/{$class}.php";

        if (is_file($path) && $input->option('force') !== true) {
            $output->error("Already exists: \"{$path}\" (use --force to overwrite).");

            return 1;
        }

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $output->error("Could not create directory: \"{$dir}\".");

            return 1;
        }

        file_put_contents($path, $this->stub($class));
        $output->info("Created: {$path}");

        return 0;
    }

    private function stub(string $class): string
    {
        return <<<PHP
        <?php

        declare(strict_types=1);

        namespace App\Controllers;

        use Psr\Http\Message\ResponseInterface;
        use Psr\Http\Message\ServerRequestInterface;
        use Spider\Mvc\AbstractController;

        class {$class} extends AbstractController
        {
            public function index(ServerRequestInterface \$request): ResponseInterface
            {
                return \$this->json(['message' => 'Hello from {$class}']);
            }
        }

        PHP;
    }
}
