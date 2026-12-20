<?php

declare(strict_types=1);

namespace Tests\Security;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Spider\Mvc\View;
use Spider\Security\Csp\Nonce;

/**
 * View data is escaped before a template prints it, so the usual injection
 * vectors render as inert text in element content and in quoted attributes
 * (single or double quotes) without the template doing anything.
 */
final class TemplateEscapingTest extends TestCase
{
    /** @return iterable<string, array{string}> */
    public static function vectors(): iterable
    {
        yield 'script element' => ['<script>alert(1)</script>'];
        yield 'attribute break-out' => ['"><img src=x onerror=alert(1)>'];
        yield 'single-quoted attribute break-out' => ["' onmouseover='alert(1)"];
    }

    #[DataProvider('vectors')]
    public function test_injection_vectors_render_inert(string $payload): void
    {
        $html = (new View(dirname(__DIR__) . '/Fixtures/Mvc/Views', new Nonce()))
            ->render('attributes', ['title' => $payload, 'label' => $payload]);

        self::assertStringNotContainsString('<script', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString("' onmouseover", $html);
        self::assertStringNotContainsString('">', substr($html, 0, (int) strpos($html, 'href')));
        self::assertSame(1, substr_count($html, '<a '));
    }
}
