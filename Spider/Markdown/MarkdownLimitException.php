<?php

declare(strict_types=1);

namespace Spider\Markdown;

/**
 * Markdown input exceeds a limit set on {@see MarkdownParser}, so it was
 * rejected before any parsing work.
 *
 * @since 1.0.0
 */
final class MarkdownLimitException extends \RuntimeException
{
}
