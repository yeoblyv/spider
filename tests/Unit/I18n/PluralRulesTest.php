<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;
use Spider\I18n\PluralRules;

final class PluralRulesTest extends TestCase
{
    public function test_english_style_default_has_only_one_and_other(): void
    {
        $rules = new PluralRules();

        self::assertSame('other', $rules->category('en', 0));
        self::assertSame('one', $rules->category('en', 1));
        self::assertSame('other', $rules->category('en', 2));
        self::assertSame('other', $rules->category('en', 11));
    }

    public function test_an_unlisted_locale_falls_back_to_the_default_family(): void
    {
        $rules = new PluralRules();

        self::assertSame('one', $rules->category('fr', 1));
        self::assertSame('other', $rules->category('fr', 2));
    }

    /** @return iterable<string, array{int, string}> */
    public static function russianCases(): iterable
    {
        yield 'one: 1' => [1, 'one'];
        yield 'one: 21' => [21, 'one'];
        yield 'one: 101' => [101, 'one'];
        yield 'few: 2' => [2, 'few'];
        yield 'few: 3' => [3, 'few'];
        yield 'few: 4' => [4, 'few'];
        yield 'few: 22' => [22, 'few'];
        yield 'few: 102' => [102, 'few'];
        yield 'many: 0' => [0, 'many'];
        yield 'many: 5' => [5, 'many'];
        yield 'many: 9' => [9, 'many'];
        yield 'many: 10' => [10, 'many'];
        yield 'many: 11' => [11, 'many'];
        yield 'many: 12' => [12, 'many'];
        yield 'many: 14' => [14, 'many'];
        yield 'many: 20' => [20, 'many'];
        yield 'many: 25' => [25, 'many'];
        yield 'many: 100' => [100, 'many'];
        yield 'many: 111' => [111, 'many'];
    }

    /** @dataProvider russianCases */
    public function test_russian_plural_categories(int $count, string $expected): void
    {
        $rules = new PluralRules();

        self::assertSame($expected, $rules->category('ru', $count));
    }

    public function test_ukrainian_shares_the_russian_family(): void
    {
        $rules = new PluralRules();

        self::assertSame('one', $rules->category('uk', 1));
        self::assertSame('few', $rules->category('uk', 3));
        self::assertSame('many', $rules->category('uk', 5));
    }

    public function test_locale_matching_is_case_and_region_insensitive(): void
    {
        $rules = new PluralRules();

        self::assertSame('few', $rules->category('RU-RU', 3));
        self::assertSame('few', $rules->category('ru_RU', 3));
    }
}
