<?php

declare(strict_types=1);

namespace Tests\Unit\Mvc;

use PHPUnit\Framework\TestCase;
use Spider\Mvc\View;
use Spider\Security\Csp\Nonce;

final class ViewTest extends TestCase
{
    private function view(?string $dir = null): View
    {
        return new View($dir ?? dirname(__DIR__, 2) . '/Fixtures/Mvc/Views', new Nonce());
    }

    public function test_strings_are_escaped_before_the_template_sees_them(): void
    {
        self::assertSame(
            '<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>',
            $this->view()->render('echo', ['name' => '<script>alert(1)</script>']),
        );
    }

    public function test_stringable_values_are_escaped(): void
    {
        $value = new class () implements \Stringable {
            public function __toString(): string
            {
                return '<b>';
            }
        };

        self::assertSame('<p>&lt;b&gt;</p>', $this->view()->render('echo', ['name' => $value]));
    }

    public function test_nested_arrays_are_escaped_keys_included(): void
    {
        self::assertSame('&lt;b&gt;=&quot;x&quot;;plain=y;', $this->view()->render('keys', ['map' => ['<b>' => '"x"', 'plain' => 'y']]));
        self::assertSame('&lt;i&gt;=&#039;;', $this->view()->render('nested', ['map' => ['outer' => ['<i>' => "'"]]]));
    }

    public function test_keys_that_collide_once_escaped_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        // Invalid UTF-8 is replaced with U+FFFD, so these two keys become one.
        $this->view()->render('keys', ['map' => ["\xFF" => 1, "\xFE" => 2]]);
    }

    public function test_scalars_dates_and_null_pass_unchanged(): void
    {
        $html = $this->view()->render('types', [
            'int' => 7,
            'float' => 1.5,
            'flag' => true,
            'date' => new \DateTimeImmutable('2026-12-20'),
            'nothing' => null,
        ]);

        self::assertSame('7|1.5|true|2026|null', $html);
    }

    public function test_raw_prints_the_original_value(): void
    {
        self::assertSame('<em>trusted</em>', $this->view()->render('raw', ['html' => '<em>trusted</em>']));
    }

    public function test_raw_for_unknown_data_throws(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->view()->render('raw_missing');
    }

    public function test_the_escape_helper_escapes_template_values(): void
    {
        self::assertSame('&lt;i&gt;|3', $this->view()->render('helper'));
    }

    public function test_reserved_helper_names_cannot_be_data_keys(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->view()->render('echo', ['e' => 'x', 'name' => 'y']);
    }

    public function test_objects_that_cannot_be_escaped_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('View data "name" holds a stdClass');

        $this->view()->render('echo', ['name' => new \stdClass()]);
    }

    public function test_templates_do_not_see_the_view_or_the_raw_data(): void
    {
        self::assertSame('no-this|no-data', $this->view()->render('scope', ['other' => 'x']));
    }

    public function test_a_throwing_template_leaves_no_buffer_and_no_output(): void
    {
        $level = ob_get_level();
        ob_start();
        try {
            $this->view()->render('throws');
            self::fail('The template should have thrown.');
        } catch (\RuntimeException $e) {
            self::assertSame('boom', $e->getMessage());
        }
        $leaked = (string) ob_get_clean();

        self::assertSame($level, ob_get_level());
        self::assertSame('', $leaked);
    }

    public function test_the_sample_search_page_prints_the_query_escaped_once(): void
    {
        $views = dirname(__DIR__, 3) . '/skeleton/spider-app/Private/App/Views';

        $html = $this->view($views)->render('search', ['query' => '<b>x</b>', 'results' => []]);

        self::assertSame(2, substr_count($html, '&lt;b&gt;x&lt;/b&gt;'));
        self::assertStringNotContainsString('<b>x</b>', $html);
        self::assertStringNotContainsString('&amp;lt;', $html);
    }
}
