<?php

declare(strict_types=1);

namespace Tests\Unit\I18n;

use PHPUnit\Framework\TestCase;
use Spider\I18n\Locale;
use Spider\I18n\PluralRules;
use Spider\I18n\Translator;
use Tests\Fixtures\I18n\ArrayMessageLoader;

final class TranslatorTest extends TestCase
{
    /** @param array<string, array<string, array<string, mixed>>> $messages */
    private function translator(array $messages, Locale $locale): Translator
    {
        return new Translator(new ArrayMessageLoader($messages), new PluralRules(), $locale);
    }

    public function test_it_translates_a_default_group_key(): void
    {
        $translator = $this->translator(
            ['en' => ['messages' => ['welcome' => 'Welcome!']]],
            new Locale('en')
        );

        self::assertSame('Welcome!', $translator->trans('welcome'));
    }

    public function test_it_translates_a_grouped_dot_path_key(): void
    {
        $translator = $this->translator(
            ['en' => ['validation' => ['required' => 'This field is required.']]],
            new Locale('en')
        );

        self::assertSame('This field is required.', $translator->trans('validation.required'));
    }

    public function test_it_translates_a_nested_dot_path_key(): void
    {
        $translator = $this->translator(
            ['en' => ['validation' => ['custom' => ['email' => ['required' => 'Email is required.']]]]],
            new Locale('en')
        );

        self::assertSame('Email is required.', $translator->trans('validation.custom.email.required'));
    }

    public function test_it_substitutes_placeholders(): void
    {
        $translator = $this->translator(
            ['en' => ['messages' => ['greeting' => 'Hello, :name!']]],
            new Locale('en')
        );

        self::assertSame('Hello, Ada!', $translator->trans('messages.greeting', ['name' => 'Ada']));
    }

    public function test_a_missing_key_falls_back_to_the_fallback_locale(): void
    {
        $translator = $this->translator(
            ['en' => ['messages' => ['welcome' => 'Welcome!']]],
            new Locale('uk', fallbackCode: 'en')
        );

        self::assertSame('Welcome!', $translator->trans('welcome'));
    }

    public function test_a_key_missing_everywhere_returns_the_key_itself(): void
    {
        $translator = $this->translator([], new Locale('en'));

        self::assertSame('messages.nope', $translator->trans('messages.nope'));
    }

    public function test_an_explicit_locale_argument_overrides_the_translators_locale(): void
    {
        $translator = $this->translator(
            [
                'en' => ['messages' => ['welcome' => 'Welcome!']],
                'uk' => ['messages' => ['welcome' => 'Ласкаво просимо!']],
            ],
            new Locale('en')
        );

        self::assertSame('Ласкаво просимо!', $translator->trans('welcome', [], 'uk'));
    }

    public function test_choice_selects_the_plural_category_for_the_current_locale(): void
    {
        $translator = $this->translator(
            ['en' => ['messages' => ['items' => 'one::count item|other::count items']]],
            new Locale('en')
        );

        self::assertSame('1 item', $translator->choice('items', 1));
        self::assertSame('3 items', $translator->choice('items', 3));
    }

    public function test_choice_uses_the_russian_family_for_a_russian_locale(): void
    {
        $translator = $this->translator(
            ['ru' => ['messages' => ['items' => 'one::count товар|few::count товара|many::count товаров|other::count товара']]],
            new Locale('ru')
        );

        self::assertSame('1 товар', $translator->choice('items', 1));
        self::assertSame('3 товара', $translator->choice('items', 3));
        self::assertSame('5 товаров', $translator->choice('items', 5));
    }

    public function test_choice_falls_back_to_other_for_a_category_the_message_does_not_define(): void
    {
        $translator = $this->translator(
            ['ru' => ['messages' => ['items' => 'other::count items (untranslated)']]],
            new Locale('ru')
        );

        self::assertSame('1 items (untranslated)', $translator->choice('items', 1));
    }

    public function test_choice_treats_an_uncategorized_message_as_plain_text(): void
    {
        $translator = $this->translator(
            ['en' => ['messages' => ['items' => 'You have :count items']]],
            new Locale('en')
        );

        self::assertSame('You have 3 items', $translator->choice('items', 3));
    }
}
