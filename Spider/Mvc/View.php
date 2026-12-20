<?php

declare(strict_types=1);

namespace Spider\Mvc;

use Spider\Security\Csp\Nonce;
use Spider\Security\Csrf\CsrfTokenManager;

/**
 * Renders PHP templates with HTML-escaped data.
 *
 * Every value passed to render() reaches the template already escaped for
 * HTML text and quoted attributes: strings and Stringable values through
 * htmlspecialchars(), arrays recursively (string keys included). Integers,
 * floats, booleans, null, DateTimeInterface and BackedEnum values pass
 * unchanged; any other object is rejected, because its properties would
 * bypass escaping. Templates print trusted markup with `$raw('name')`, which
 * returns the original value of a top-level variable, and escape values they
 * compute themselves with `$e()`.
 *
 * Templates run in an isolated scope: they see their data and the helpers
 * (`$e`, `$raw`, `$csrf_field`, `$nonce`), never `$this` or the View. A
 * template that throws leaves no partial output and no open output buffer.
 *
 * @since 1.0.0 Escaping by default.
 */
final class View
{
    /** Variable names the helpers occupy; data may not use them. */
    private const RESERVED = ['e', 'raw', 'csrf_field', 'nonce', '__file', '__vars'];

    private string $baseDir;
    private Nonce $nonce;

    /** @param CsrfTokenManager|null $csrf Backs `$csrf_field()`; without it that helper throws. */
    public function __construct(string $baseDir, Nonce $nonce, private readonly ?CsrfTokenManager $csrf = null)
    {
        $this->baseDir = rtrim($baseDir, '/\\');
        $this->nonce = $nonce;
    }

    /**
     * @param array<string, mixed> $data
     * @throws \InvalidArgumentException When a key is reserved or a value cannot be escaped.
     * @throws \RuntimeException When the template does not exist.
     */
    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);
        if (!is_readable($file)) {
            throw new \RuntimeException("View not found: {$file}");
        }

        $vars = [];
        foreach ($data as $key => $value) {
            if (in_array($key, self::RESERVED, true)) {
                throw new \InvalidArgumentException("View data key \"{$key}\" is reserved for a template helper.");
            }
            $vars[$key] = self::escapeValue($value, (string)$key);
        }

        $vars['e'] = static fn (mixed $value): string => self::escapeString(self::stringValue($value, 'value'));
        $vars['raw'] = static function (string $name) use ($data): string {
            if (!array_key_exists($name, $data)) {
                throw new \InvalidArgumentException("No view data named \"{$name}\".");
            }

            return self::stringValue($data[$name], $name);
        };
        $csrf = $this->csrf;
        $vars['csrf_field'] = static function () use ($csrf): string {
            if ($csrf === null) {
                throw new \LogicException('$csrf_field() needs a View built with a CsrfTokenManager.');
            }

            return '<input type="hidden" name="_csrf" value="' . self::escapeString($csrf->token()) . '">';
        };
        // Matches the value SecurityHeadersMiddleware put in the CSP header,
        // because both resolve the same request-scoped Nonce instance.
        $vars['nonce'] = $this->nonce->get();

        return self::capture($file, $vars);
    }

    /**
     * Includes $file with $vars as its only local variables and returns what
     * it printed. On an exception every buffer opened since is discarded, so
     * no partial page reaches the response or later output.
     *
     * @param array<string, mixed> $vars
     */
    private static function capture(string $file, array $vars): string
    {
        $render = static function (string $__file, array $__vars): void {
            extract($__vars, EXTR_SKIP);
            unset($__vars);
            include $__file;
        };

        $level = ob_get_level();
        ob_start();
        try {
            $render($file, $vars);

            return (string)ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }
    }

    private static function escapeValue(mixed $value, string $key): mixed
    {
        if ($value === null || is_int($value) || is_float($value) || is_bool($value)) {
            return $value;
        }
        if (is_string($value)) {
            return self::escapeString($value);
        }
        if ($value instanceof \DateTimeInterface || $value instanceof \BackedEnum) {
            return $value;
        }
        if ($value instanceof \Stringable) {
            return self::escapeString((string)$value);
        }
        if (is_array($value)) {
            $escaped = [];
            foreach ($value as $innerKey => $innerValue) {
                $escapedKey = is_string($innerKey) ? self::escapeString($innerKey) : $innerKey;
                if (array_key_exists($escapedKey, $escaped)) {
                    throw new \InvalidArgumentException("View data \"{$key}\" has keys that collide once escaped.");
                }
                $escaped[$escapedKey] = self::escapeValue($innerValue, $key);
            }

            return $escaped;
        }

        throw new \InvalidArgumentException(sprintf(
            'View data "%s" holds a %s, which cannot be escaped; pass scalars, arrays or Stringable values.',
            $key,
            get_debug_type($value),
        ));
    }

    private static function stringValue(mixed $value, string $name): string
    {
        if ($value === null || is_scalar($value) || $value instanceof \Stringable) {
            return (string)$value;
        }

        throw new \InvalidArgumentException(sprintf('View data "%s" (%s) cannot be printed.', $name, get_debug_type($value)));
    }

    private static function escapeString(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function resolve(string $tpl): string
    {
        $tpl = str_replace(['\\', '..'], ['/', ''], $tpl);
        $tpl = ltrim($tpl, '/');
        return $this->baseDir . '/' . $tpl . '.php';
    }
}
