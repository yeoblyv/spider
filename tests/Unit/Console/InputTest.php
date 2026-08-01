<?php

declare(strict_types=1);

namespace Tests\Unit\Console;

use PHPUnit\Framework\TestCase;
use Spider\Console\Input;

final class InputTest extends TestCase
{
    public function test_positional_arguments_are_collected_in_order(): void
    {
        $input = new Input(['make:controller', 'Widget']);

        self::assertSame(['make:controller', 'Widget'], $input->arguments());
        self::assertSame('make:controller', $input->argument(0));
        self::assertSame('Widget', $input->argument(1));
    }

    public function test_a_missing_argument_index_returns_null(): void
    {
        $input = new Input([]);

        self::assertNull($input->argument(0));
    }

    public function test_a_bare_flag_option_is_true(): void
    {
        $input = new Input(['--force']);

        self::assertTrue($input->option('force'));
        self::assertTrue($input->hasOption('force'));
    }

    public function test_a_valued_option_is_captured(): void
    {
        $input = new Input(['--path=src/Foo.php']);

        self::assertSame('src/Foo.php', $input->option('path'));
    }

    public function test_an_option_with_an_embedded_equals_sign_keeps_the_rest_as_its_value(): void
    {
        $input = new Input(['--filter=a=b']);

        self::assertSame('a=b', $input->option('filter'));
    }

    public function test_an_unset_option_returns_the_given_default(): void
    {
        $input = new Input([]);

        self::assertSame('fallback', $input->option('missing', 'fallback'));
        self::assertFalse($input->hasOption('missing'));
    }

    public function test_options_and_arguments_can_be_mixed(): void
    {
        $input = new Input(['make:migration', 'create_users_table', '--force']);

        self::assertSame(['make:migration', 'create_users_table'], $input->arguments());
        self::assertTrue($input->option('force'));
    }
}
