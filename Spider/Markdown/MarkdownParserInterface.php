<?php

declare(strict_types=1);

namespace Spider\Markdown;

interface MarkdownParserInterface
{
    /** Convert Markdown source into HTML. */
    public function parse(string $markdown): string;
}
