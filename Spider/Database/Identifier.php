<?php

declare(strict_types=1);

namespace Spider\Database;

/**
 * Allow-lists and quotes SQL identifiers (table and column names).
 *
 * Identifiers cannot be bound as query parameters the way values can, so the
 * only safe defense against identifier injection is validating the string
 * against a strict allow-list before it ever reaches SQL (closes audit
 * finding F-06).
 */
final class Identifier
{
    // The D modifier is required: without it, $ matches before a trailing "\n" too, so "col\n" would pass.
    private const PATTERN = '/^[A-Za-z_][A-Za-z0-9_]*(\.[A-Za-z_][A-Za-z0-9_]*)?$/D';

    /**
     * Validate $name and return it quoted for safe interpolation into SQL.
     * Accepts a bare identifier or a "table.column" qualified pair.
     *
     * @throws \InvalidArgumentException When $name is not a valid identifier.
     */
    public static function quote(string $name): string
    {
        if (preg_match(self::PATTERN, $name) !== 1) {
            throw new \InvalidArgumentException("Invalid SQL identifier: \"{$name}\"");
        }

        return implode('.', array_map(
            static fn (string $part): string => '`' . $part . '`',
            explode('.', $name)
        ));
    }
}
