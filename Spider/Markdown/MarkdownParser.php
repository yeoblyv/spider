<?php

declare(strict_types=1);

namespace Spider\Markdown;

class MarkdownParser implements MarkdownParserInterface
{
    /** @var MarkdownBlockParserInterface[] */
    private array $blockParsers = [];
    private MarkdownInlineParser $inlineParser;
    private MarkdownHeaderBlockParser $headerParser;

    public function __construct()
    {
        $this->inlineParser = new MarkdownInlineParser();
        $this->headerParser = new MarkdownHeaderBlockParser($this->inlineParser);
        $this->blockParsers = [
            $this->headerParser,
            new MarkdownHrBlockParser(),
            new MarkdownCodeBlockParser(),
            new MarkdownBlockquoteBlockParser($this->inlineParser),
            new MarkdownListBlockParser($this->inlineParser),
            new MarkdownTableBlockParser($this->inlineParser),
            new MarkdownParagraphBlockParser($this->inlineParser), // always last!
        ];
    }

    public function parse(string $markdown): string
    {
        $this->headerParser->reset();

        $lines = preg_split('/\r\n|\r|\n/', $markdown) ?: [];
        $result = '';
        $i = 0;
        while ($i < count($lines)) {
            $handled = false;
            foreach ($this->blockParsers as $parser) {
                if ($parser->match($lines[$i])) {
                    list($html, $consumed) = $parser->parse($lines, $i);
                    if ($html !== null) {
                        $result .= $html . "\n";
                    }
                    $i += $consumed ?: 1;
                    $handled = true;
                    break;
                }
            }
            if (!$handled) {
                $i++;
            } // blank / unrecognized line
        }
        return $result;
    }
}
