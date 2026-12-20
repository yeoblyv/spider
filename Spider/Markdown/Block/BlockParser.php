<?php

declare(strict_types=1);

namespace Spider\Markdown\Block;

/**
 * Builds a block-structure tree from Markdown source, following the two-phase
 * strategy CommonMark's own spec describes (Appendix: "A parsing strategy"):
 * for every line, first match as far as possible into the currently open
 * containers, then open any new containers/leaf the remainder of the line
 * starts, then either continue or close the open leaf block.
 *
 * Inline content (emphasis, links, code spans, …) is deliberately left
 * unparsed here — each leaf block keeps its raw text in {@see Block::$lines}
 * for {@see \Spider\Markdown\Inline\InlineParser} to process once the block
 * structure (and therefore link reference definitions) is fully known.
 *
 * Block quotes and list items nest at most $maxNestingDepth levels deep. A
 * marker beyond that depth does not open a container: it stays in the line
 * as paragraph text. CommonMark sets no such limit, but its spec examples
 * never come close to it, and without one a single line of "> > > ..." or
 * "- - - ..." builds one tree level per two bytes of input.
 */
final class BlockParser
{
    /** Default for {@see self::__construct()}'s $maxNestingDepth. */
    public const DEFAULT_MAX_NESTING_DEPTH = 100;

    private const HTML_BLOCK_TAGS_6 = [
        'address', 'article', 'aside', 'base', 'basefont', 'blockquote', 'body',
        'caption', 'center', 'col', 'colgroup', 'dd', 'details', 'dialog', 'dir',
        'div', 'dl', 'dt', 'fieldset', 'figcaption', 'figure', 'footer', 'form',
        'frame', 'frameset', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'head', 'header',
        'hr', 'html', 'iframe', 'legend', 'li', 'link', 'main', 'menu', 'menuitem',
        'nav', 'noframes', 'ol', 'optgroup', 'option', 'p', 'param', 'search',
        'section', 'summary', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead',
        'title', 'tr', 'track', 'ul',
    ];

    private const HTML_TAG_ATTRS = '(?:[ \t]+[A-Za-z_:][A-Za-z0-9_.:-]*(?:[ \t]*=[ \t]*(?:[^ \t\n"\'=<>`]+|\'[^\']*\'|"[^"]*"))?)*';

    /** @var array<string, array{dest: string, title: ?string}> Normalized label => destination/title, gathered as paragraphs are finalized. */
    private array $references = [];

    /** @var list<Block> Path from the Document root to the deepest currently open block. */
    private array $path = [];

    /**
     * @param int $maxNestingDepth How many block quotes and list items may
     *   enclose one another; deeper markers are kept as paragraph text.
     */
    public function __construct(private readonly int $maxNestingDepth = self::DEFAULT_MAX_NESTING_DEPTH)
    {
        if ($maxNestingDepth < 1) {
            throw new \InvalidArgumentException('The maximum nesting depth must be at least 1.');
        }
    }

    public function parse(string $markdown): Block
    {
        $this->references = [];

        $markdown = str_replace(["\r\n", "\r"], "\n", $markdown);
        $lines = explode("\n", $markdown);
        if ($lines !== [] && end($lines) === '') {
            array_pop($lines);
        }

        $document = new Block(BlockType::Document);
        $this->path = [$document];

        foreach ($lines as $line) {
            $this->processLine($line);
        }

        $this->closeBlocksBelow(0);
        $this->convertTables($document);

        return $document;
    }

    /** @return array<string, array{dest: string, title: ?string}> */
    public function references(): array
    {
        return $this->references;
    }

    // ------------------------------------------------------------------
    // Line processing
    // ------------------------------------------------------------------

    private function processLine(string $rawLine): void
    {
        $originalTail = $this->path[count($this->path) - 1];
        $lazyParagraph = $originalTail->type === BlockType::Paragraph ? $originalTail : null;

        $cursor = new LineCursor($rawLine);

        // Phase 1: match as deep as possible into the currently open containers.
        $matchedDepth = 1;
        $nesting = 0;
        for ($i = 1, $n = count($this->path); $i < $n; $i++) {
            $block = $this->path[$i];
            if ($block->type === BlockType::BlockQuote) {
                if (!$this->matchBlockQuoteMarker($cursor)) {
                    break;
                }
                $matchedDepth++;
                $nesting++;
            } elseif ($block->type === BlockType::ListBlock) {
                $matchedDepth++;
            } elseif ($block->type === BlockType::ListItem) {
                if ($cursor->blankAhead()) {
                    $matchedDepth++;
                    $nesting++;

                    continue;
                }
                $snapshot = $cursor->snapshot();
                $needed = $block->itemContentColumn - $cursor->column();
                $consumed = $cursor->consumeIndent(max(0, $needed));
                if ($consumed < $needed) {
                    $cursor->restore($snapshot);
                    break;
                }
                $matchedDepth++;
                $nesting++;
            } else {
                break; // a leaf block, handled below rather than by this loop
            }
        }

        $isBlank = $cursor->blankAhead();
        $hasOpenLeaf = count($this->path) === $matchedDepth + 1
            && in_array($this->path[$matchedDepth]->type, [BlockType::Paragraph, BlockType::CodeBlock, BlockType::HtmlBlock], true);
        $openLeaf = $hasOpenLeaf ? $this->path[$matchedDepth] : null;

        // Fenced/indented code blocks and HTML block types 1-5 swallow lines
        // verbatim until their own closing condition — never re-checked
        // against new block starts, and never lazily continued across a
        // container that failed to match.
        if ($openLeaf !== null && $openLeaf->type === BlockType::CodeBlock) {
            if ($this->continueCodeBlock($openLeaf, $cursor, $isBlank)) {
                return;
            }
            // An indented code block closed without consuming this line (it
            // no longer has 4 columns of indent) — fall through and let the
            // rest of processLine treat it as a fresh block start.
            $this->finalizeBlock($openLeaf);
            array_pop($this->path);
            $openLeaf = null;
        }
        if ($openLeaf !== null && $openLeaf->type === BlockType::HtmlBlock && $openLeaf->htmlBlockType !== 6 && $openLeaf->htmlBlockType !== 7) {
            $this->continueHtmlBlock($openLeaf, $cursor, $isBlank);

            return;
        }
        if ($openLeaf !== null && $openLeaf->type === BlockType::HtmlBlock) {
            // Types 6/7 close on the first blank line; otherwise swallow verbatim.
            if ($isBlank) {
                $openLeaf->open = false;
            } else {
                $this->continueHtmlBlock($openLeaf, $cursor, $isBlank);

                return;
            }
        }

        if ($isBlank) {
            if (count($this->path) === $matchedDepth + 1) {
                $this->path[$matchedDepth]->lastLineBlank = true;
            }
            $this->closeBlocksBelow($matchedDepth);
            if ($matchedDepth > 1) {
                $container = $this->path[$matchedDepth - 1];
                if ($container->type !== BlockType::BlockQuote) {
                    $container->lastLineBlank = true;
                }
            }

            return;
        }

        // Lazy continuation: the deepest block in the *original* tree was an
        // open paragraph, but one of the intervening containers failed to
        // match on this line. It still continues, verbatim, unless the line
        // is itself a block start allowed to interrupt a paragraph.
        if ($lazyParagraph !== null && $lazyParagraph->open && count($this->path) !== $matchedDepth + 1) {
            $enclosingList = $lazyParagraph->parent !== null && $lazyParagraph->parent->type === BlockType::ListItem
                ? $lazyParagraph->parent->parent
                : null;
            if (!$this->lineInterruptsParagraph($cursor, $enclosingList)) {
                $lazyParagraph->lines[] = trim($cursor->restOfLine());

                return;
            }
        }

        // Open-paragraph interruption check (containers all matched, tail is a paragraph).
        if ($openLeaf !== null && $openLeaf->type === BlockType::Paragraph) {
            $setext = $this->matchSetextUnderline($cursor);
            if ($setext !== null) {
                // A leading reference definition must be stripped before
                // deciding this is a heading at all — if that's all the
                // paragraph was, it vanishes entirely, and the underline
                // line has nothing left to convert (spec example 216: "==="
                // is not a setext underline for an empty paragraph).
                $this->finalizeBlock($openLeaf);
                if ($openLeaf->lines !== []) {
                    $this->convertParagraphToSetextHeading($openLeaf, $setext);
                    $this->path = array_slice($this->path, 0, $matchedDepth);

                    return;
                }
                $openLeaf->open = false;
                $this->path = array_slice($this->path, 0, $matchedDepth);
            } elseif (!$this->lineInterruptsParagraph($cursor, null, $nesting < $this->maxNestingDepth)) {
                $openLeaf->lines[] = ltrim($cursor->restOfLine());

                return;
            }
        }

        // Phase 2: open any new containers (block quote / list item) the
        // remainder of the line starts.
        $container = $this->path[$matchedDepth - 1];
        $closed = false;
        while (true) {
            // A line that could be read as either a thematic break or a
            // bullet-list marker (e.g. "* * *", "- - -") is always a
            // thematic break — never open a list for it.
            if ($this->matchThematicBreak(clone $cursor)) {
                break;
            }
            if ($nesting >= $this->maxNestingDepth) {
                // Too deep: the rest of the line, markers included, becomes paragraph text.
                break;
            }
            if ($this->tryBlockQuoteStart($cursor)) {
                if (!$closed) {
                    $this->closeBlocksBelow($matchedDepth);
                    $closed = true;
                }
                $bq = new Block(BlockType::BlockQuote);
                $container->appendChild($bq);
                $this->path[] = $bq;
                $container = $bq;
                $matchedDepth = count($this->path);
                $nesting++;

                continue;
            }

            $marker = $this->tryListMarkerStart($cursor, false);
            if ($marker !== null) {
                if (!$closed) {
                    $this->closeBlocksBelow($matchedDepth);
                    $closed = true;
                }
                $reuse = $container->type === BlockType::ListBlock && $this->sameListType($container, $marker);
                if (!$reuse && $container->type === BlockType::ListBlock) {
                    // The open list's own type doesn't match this marker (a
                    // different bullet char, or a different ordered
                    // delimiter) — it closes too, and the new list becomes
                    // its sibling rather than its child.
                    $this->finalizeBlock($container);
                    $container->open = false;
                    array_pop($this->path);
                    $container = $this->path[count($this->path) - 1];
                }
                $list = $reuse ? $container : null;
                if ($list === null) {
                    $list = new Block(BlockType::ListBlock);
                    $list->listIsOrdered = $marker['ordered'];
                    $list->listBulletChar = $marker['bullet'];
                    $list->listDelimiter = $marker['delimiter'];
                    $list->listStart = $marker['start'];
                    $container->appendChild($list);
                    $this->path[] = $list;
                }
                $item = new Block(BlockType::ListItem);
                $item->itemMarkerWidth = $marker['markerWidth'];
                $item->itemContentColumn = $marker['contentColumn'];
                $list->appendChild($item);
                $this->path[] = $item;
                $container = $item;
                $matchedDepth = count($this->path);
                $nesting++;

                continue;
            }

            break;
        }

        if (!$closed) {
            // Nothing new opened: a ListBlock is only a valid attachment
            // point for a ListItem, never a bare leaf, so if the deepest
            // matched container is still the list wrapper (its item failed
            // to continue), the list closes too.
            if ($container->type === BlockType::ListBlock) {
                $matchedDepth--;
                $container = $this->path[$matchedDepth - 1];
            }
            $this->closeBlocksBelow($matchedDepth);
        }

        if ($cursor->blankAhead()) {
            // A just-opened container (e.g. a list item whose marker has
            // nothing after it) with nothing left on the line: it starts
            // empty rather than with a spurious blank leaf.
            return;
        }

        $this->openLeafBlockAt($container, $cursor);
    }

    /**
     * Whether the line at the cursor is one of the block starts allowed to interrupt an open paragraph.
     *
     * @param bool $containersAllowed False at the nesting limit, where a block
     *   quote or list marker cannot open a container and so continues the paragraph.
     */
    private function lineInterruptsParagraph(LineCursor $cursor, ?Block $enclosingList = null, bool $containersAllowed = true): bool
    {
        $probe = clone $cursor;
        if ($this->matchThematicBreak($probe)) {
            return true;
        }
        $probe = clone $cursor;
        if ($this->matchAtxHeading($probe) !== null) {
            return true;
        }
        $probe = clone $cursor;
        if ($this->matchFencedCodeOpen($probe) !== null) {
            return true;
        }
        $probe = clone $cursor;
        $html = $this->matchHtmlBlockStart($probe);
        if ($html !== null && $html['type'] !== 7) {
            return true;
        }
        if (!$containersAllowed) {
            return false;
        }
        $probe = clone $cursor;
        if ($this->tryBlockQuoteStart($probe)) {
            return true;
        }
        $probe = clone $cursor;
        if ($this->tryListMarkerStart($probe, true, $enclosingList) !== null) {
            return true;
        }

        return false;
    }

    /** Opens whichever leaf block the cursor's remaining content indicates, appending it to $container. */
    private function openLeafBlockAt(Block $container, LineCursor $cursor): void
    {
        if ($this->matchThematicBreak($cursor)) {
            $container->appendChild(new Block(BlockType::ThematicBreak));

            return;
        }

        $atx = $this->matchAtxHeading($cursor);
        if ($atx !== null) {
            $h = new Block(BlockType::Heading);
            $h->headingLevel = $atx['level'];
            $h->lines = [$atx['text']];
            $container->appendChild($h);

            return;
        }

        $fence = $this->matchFencedCodeOpen($cursor);
        if ($fence !== null) {
            $code = new Block(BlockType::CodeBlock);
            $code->codeIsFenced = true;
            $code->codeFenceChar = $fence['char'];
            $code->codeFenceLength = $fence['length'];
            $code->codeFenceIndent = $fence['indent'];
            $code->codeInfo = $fence['info'];
            $container->appendChild($code);
            $this->path[] = $code;

            return;
        }

        $html = $this->matchHtmlBlockStart($cursor);
        if ($html !== null) {
            $block = new Block(BlockType::HtmlBlock);
            $block->htmlBlockType = $html['type'];
            $block->lines = [$html['line']];
            $container->appendChild($block);
            if ($this->htmlTypeClosesOnOwnLine($html['type'], $html['line'])) {
                $block->open = false;
            } else {
                $this->path[] = $block;
            }

            return;
        }

        $indented = $this->matchIndentedCode($cursor);
        if ($indented !== null) {
            $code = new Block(BlockType::CodeBlock);
            $code->codeIsFenced = false;
            $code->lines = [$indented];
            $container->appendChild($code);
            $this->path[] = $code;

            return;
        }

        $paragraph = new Block(BlockType::Paragraph);
        $paragraph->lines = [ltrim($cursor->restOfLine())];
        $container->appendChild($paragraph);
        $this->path[] = $paragraph;
    }

    private function convertParagraphToSetextHeading(Block $paragraph, int $level): void
    {
        $heading = new Block(BlockType::Heading);
        $heading->headingLevel = $level;
        $heading->headingIsSetext = true;
        $heading->lines = [trim(implode("\n", $paragraph->lines))];
        $heading->parent = $paragraph->parent;
        $heading->open = false;

        $parent = $paragraph->parent;
        if ($parent !== null) {
            foreach ($parent->children as $i => $child) {
                if ($child === $paragraph) {
                    $parent->children[$i] = $heading;

                    break;
                }
            }
        }
    }

    private function closeBlocksBelow(int $depth): void
    {
        for ($i = count($this->path) - 1; $i >= $depth; $i--) {
            $this->finalizeBlock($this->path[$i]);
            $this->path[$i]->open = false;
        }
        $this->path = array_slice($this->path, 0, max($depth, 1));
    }

    // ------------------------------------------------------------------
    // Container matchers
    // ------------------------------------------------------------------

    private function matchBlockQuoteMarker(LineCursor $c): bool
    {
        $snapshot = $c->snapshot();
        $c->consumeIndent(3);
        if ($c->peek() !== '>') {
            $c->restore($snapshot);

            return false;
        }
        $c->advanceChar();
        if ($c->peek() === ' ' || $c->peek() === "\t") {
            $c->consumeIndent(1);
        }

        return true;
    }

    private function tryBlockQuoteStart(LineCursor $c): bool
    {
        if ($this->indentAhead($c) > 3) {
            return false;
        }

        return $this->matchBlockQuoteMarker($c);
    }

    /**
     * @param bool $insideOpenParagraph When true, the "cannot interrupt a
     *   paragraph" restrictions apply (spec §5.2): an empty item never
     *   interrupts, and an ordered marker only does when it starts at 1 —
     *   unless $enclosingList shows we're not starting a new list but
     *   extending one already open of the exact same type, in which case
     *   neither restriction applies.
     * @return array{ordered: bool, bullet: string, delimiter: string, start: int, markerWidth: int, contentColumn: int}|null
     */
    private function tryListMarkerStart(LineCursor $c, bool $insideOpenParagraph, ?Block $enclosingList = null): ?array
    {
        if ($this->indentAhead($c) > 3) {
            return null;
        }

        $snapshot = $c->snapshot();
        $indent = $c->consumeAllIndent();
        if ($indent > 3) {
            $c->restore($snapshot);

            return null;
        }

        $rest = $c->restOfLine();
        $ordered = false;
        $bullet = '';
        $delimiter = '';
        $start = 1;
        $markerLen = 0;

        if (preg_match('/^([*+\-])(?=[ \t]|$)/', $rest, $m) === 1) {
            $bullet = $m[1];
            $markerLen = 1;
        } elseif (preg_match('/^(\d{1,9})([.)])(?=[ \t]|$)/', $rest, $m) === 1) {
            $ordered = true;
            $start = (int)$m[1];
            $delimiter = $m[2];
            $markerLen = strlen($m[1]) + 1;
        } else {
            $c->restore($snapshot);

            return null;
        }

        $afterMarker = substr($rest, $markerLen);

        if ($insideOpenParagraph) {
            // The "empty item" / "ordered marker must start at 1" restrictions
            // only guard against a *fresh* list being misread out of plain
            // prose (spec examples 304/305); once a paragraph already lives
            // inside some list item, any valid marker — matching that list's
            // type or not — is free to interrupt it (spec example 302, where
            // "3) baz" starts a brand-new list right after one ending in "."
            // items).
            $extendsEnclosingList = $enclosingList !== null;

            if (($afterMarker === '' || trim($afterMarker) === '') && !$extendsEnclosingList) {
                $c->restore($snapshot);

                return null;
            }
            if ($ordered && $start !== 1 && !$extendsEnclosingList) {
                $c->restore($snapshot);

                return null;
            }
        }

        for ($i = 0; $i < $markerLen; $i++) {
            $c->advanceChar();
        }
        $markerEndColumn = $c->column();

        // Measured in columns, not characters: a tab can advance several
        // columns in one step, and the 1-4-vs-5+ distinction below is
        // defined in terms of columns (CommonMark §2.2/§5.2).
        $afterMarkerSnapshot = $c->snapshot();
        while (($c->peek() === ' ' || $c->peek() === "\t") && ($c->column() - $markerEndColumn) < 5) {
            $c->advanceChar();
        }
        $columnsAdvanced = $c->column() - $markerEndColumn;
        $blankAfterMarker = $c->blankAhead();

        if ($blankAfterMarker) {
            $contentColumn = $markerEndColumn + 1;
        } elseif ($columnsAdvanced >= 1 && $columnsAdvanced <= 4) {
            $contentColumn = $markerEndColumn + $columnsAdvanced;
        } else {
            // 5+ spaces: only one counts as part of the marker: the rest
            // stays as literal indentation in the item's content (which is
            // what makes e.g. "1.     code" become an indented code block).
            $c->restore($afterMarkerSnapshot);
            $c->consumeIndent(1);
            $contentColumn = $markerEndColumn + 1;
        }

        return [
            'ordered' => $ordered,
            'bullet' => $bullet,
            'delimiter' => $delimiter,
            'start' => $start,
            'markerWidth' => $markerLen,
            'contentColumn' => $contentColumn,
        ];
    }

    /** @param array{ordered: bool, bullet: string, delimiter: string, start: int, markerWidth: int, contentColumn: int} $marker */
    private function sameListType(Block $list, array $marker): bool
    {
        if ($list->listIsOrdered !== $marker['ordered']) {
            return false;
        }

        return $marker['ordered'] ? $list->listDelimiter === $marker['delimiter'] : $list->listBulletChar === $marker['bullet'];
    }

    private function indentAhead(LineCursor $c): int
    {
        $snap = $c->snapshot();
        $col = $c->consumeAllIndent();
        $c->restore($snap);

        return $col;
    }

    // ------------------------------------------------------------------
    // Leaf matchers
    // ------------------------------------------------------------------

    /**
     * These leaf-start matchers are tried in sequence against the same
     * cursor (see {@see openLeafBlockAt}) — every one of them, on a failed
     * match, MUST leave the cursor exactly as it found it, or a rejected
     * candidate would silently eat leading indentation the next candidate
     * relies on. Their result is always self-contained, so it's simplest to
     * just always restore before returning, success or failure alike.
     */
    private function matchThematicBreak(LineCursor $c): bool
    {
        $snapshot = $c->snapshot();
        if ($this->indentAhead($c) > 3) {
            return false;
        }
        $c->consumeAllIndent();
        $rest = $c->restOfLine();
        $matched = preg_match('/^([-_*])[ \t]*(?:\1[ \t]*){2,}$/', $rest) === 1;
        $c->restore($snapshot);

        return $matched;
    }

    /** @return array{level: int, text: string}|null */
    private function matchAtxHeading(LineCursor $c): ?array
    {
        $snapshot = $c->snapshot();
        if ($this->indentAhead($c) > 3) {
            return null;
        }
        $c->consumeAllIndent();
        $rest = $c->restOfLine();
        $c->restore($snapshot);
        if (preg_match('/^(#{1,6})(?:[ \t]+(.*?)|())[ \t]*$/', $rest, $m) !== 1) {
            return null;
        }
        $raw = $m[2] ?? '';
        $raw = preg_replace('/(?:^|[ \t]+)#+[ \t]*$/', '', $raw) ?? $raw;

        return ['level' => strlen($m[1]), 'text' => trim($raw)];
    }

    /** @return array{char: string, length: int, indent: int, info: ?string}|null */
    private function matchFencedCodeOpen(LineCursor $c): ?array
    {
        $snapshot = $c->snapshot();
        $indent = $this->indentAhead($c);
        if ($indent > 3) {
            return null;
        }
        $c->consumeAllIndent();
        $rest = $c->restOfLine();
        $c->restore($snapshot);
        if (preg_match('/^(`{3,}|~{3,})[ \t]*(.*)$/', $rest, $m) !== 1) {
            return null;
        }
        $fenceChar = $m[1][0];
        $infoRaw = rtrim($m[2]);
        if ($fenceChar === '`' && str_contains($infoRaw, '`')) {
            return null;
        }

        return [
            'char' => $fenceChar,
            'length' => strlen($m[1]),
            'indent' => $indent,
            'info' => $infoRaw === '' ? null : $this->unescapeAndDecodeEntities($infoRaw),
        ];
    }

    private function matchIndentedCode(LineCursor $c): ?string
    {
        $snapshot = $c->snapshot();
        $consumed = $c->consumeIndent(4);
        if ($consumed < 4) {
            $c->restore($snapshot);

            return null;
        }

        return $c->restOfLine();
    }

    private function matchSetextUnderline(LineCursor $c): ?int
    {
        $snapshot = $c->snapshot();
        if ($this->indentAhead($c) > 3) {
            return null;
        }
        $c->consumeAllIndent();
        $rest = $c->restOfLine();
        $c->restore($snapshot);
        if (preg_match('/^=+[ \t]*$/', $rest) === 1) {
            return 1;
        }
        if (preg_match('/^-+[ \t]*$/', $rest) === 1) {
            return 2;
        }

        return null;
    }

    /** @return array{type: int, line: string}|null */
    private function matchHtmlBlockStart(LineCursor $c): ?array
    {
        $snapshot = $c->snapshot();
        if ($this->indentAhead($c) > 3) {
            $c->restore($snapshot);

            return null;
        }
        $c->consumeAllIndent();
        $rest = $c->restOfLine();
        $c->restore($snapshot);

        if (preg_match('/^<(?:script|pre|style|textarea)(?:[ \t>]|$)/i', $rest) === 1) {
            return ['type' => 1, 'line' => $rest];
        }
        if (str_starts_with($rest, '<!--')) {
            return ['type' => 2, 'line' => $rest];
        }
        if (str_starts_with($rest, '<?')) {
            return ['type' => 3, 'line' => $rest];
        }
        if (preg_match('/^<![A-Za-z]/', $rest) === 1) {
            return ['type' => 4, 'line' => $rest];
        }
        if (str_starts_with($rest, '<![CDATA[')) {
            return ['type' => 5, 'line' => $rest];
        }
        if (preg_match('/^<\/?([A-Za-z][A-Za-z0-9-]*)(?:[ \t\/>]|$)/', $rest, $m) === 1
            && in_array(strtolower($m[1]), self::HTML_BLOCK_TAGS_6, true)
        ) {
            return ['type' => 6, 'line' => $rest];
        }
        $tag = '[A-Za-z][A-Za-z0-9-]*' . self::HTML_TAG_ATTRS . '[ \t]*\/?';
        if (
            preg_match('/^<(' . $tag . ')>[ \t]*$/', $rest) === 1
            || preg_match('/^<\/([A-Za-z][A-Za-z0-9-]*)[ \t]*>[ \t]*$/', $rest) === 1
        ) {
            return ['type' => 7, 'line' => $rest];
        }

        return null;
    }

    private function htmlTypeClosesOnOwnLine(int $type, string $firstLine): bool
    {
        return match ($type) {
            1 => (bool)preg_match('/<\/(?:script|pre|style|textarea)>/i', $firstLine),
            2 => str_contains($firstLine, '-->'),
            3 => str_contains($firstLine, '?>'),
            4 => str_contains($firstLine, '>'),
            5 => str_contains($firstLine, ']]>'),
            default => false,
        };
    }

    /** @return bool whether the line was consumed by this block; false means it closed without consuming, and the caller must reprocess the line. */
    private function continueCodeBlock(Block $code, LineCursor $c, bool $isBlank): bool
    {
        if ($code->codeIsFenced) {
            if (!$isBlank && $this->indentAhead($c) <= 3) {
                $probeSnapshot = $c->snapshot();
                $c->consumeAllIndent();
                $rest = $c->restOfLine();
                if (preg_match('/^' . preg_quote($code->codeFenceChar, '/') . '{' . $code->codeFenceLength . ',}[ \t]*$/', $rest) === 1) {
                    $code->open = false;
                    array_pop($this->path);

                    return true;
                }
                $c->restore($probeSnapshot);
            }
            $c->consumeIndent($code->codeFenceIndent);
            $code->lines[] = $c->restOfLine();

            return true;
        }

        if ($isBlank) {
            // A blank-but-not-empty line keeps whatever whitespace remains
            // past the block's own 4-column indent (spec example 112).
            $c->consumeIndent(4);
            $code->lines[] = $c->restOfLine();
            $code->lastLineBlank = true;

            return true;
        }

        $snapshot = $c->snapshot();
        $indent = $c->consumeIndent(4);
        if ($indent < 4) {
            $c->restore($snapshot);
            $code->open = false;

            return false;
        }
        $code->lines[] = $c->restOfLine();
        $code->lastLineBlank = false;

        return true;
    }

    private function continueHtmlBlock(Block $html, LineCursor $c, bool $isBlank): void
    {
        $line = $c->restOfLine();
        $html->lines[] = $line;
        if (in_array($html->htmlBlockType, [1, 2, 3, 4, 5], true) && $this->htmlTypeClosesOnOwnLine($html->htmlBlockType, $line)) {
            $html->open = false;
            array_pop($this->path);
        }
    }

    // ------------------------------------------------------------------
    // Finalization
    // ------------------------------------------------------------------

    private function finalizeBlock(Block $block): void
    {
        if ($block->type === BlockType::Paragraph) {
            $this->stripLeadingReferenceDefinitions($block);
            if ($block->lines === [] && $block->parent !== null) {
                // Entirely consumed by link reference definitions: it produces no output at all.
                $block->parent->children = array_values(array_filter(
                    $block->parent->children,
                    static fn (Block $child): bool => $child !== $block
                ));
            }
        } elseif ($block->type === BlockType::ListBlock) {
            $this->computeListTightness($block);
        }
    }

    /**
     * A list is loose (and only loose) if some item is followed by another
     * item with a blank line between them, or some item directly contains
     * two block-level children with a blank line between them (CommonMark
     * §5.3) — mirroring cmark's own `blocks_ends_with_blank_line` check: a
     * trailing blank line only breaks tightness when something follows it.
     */
    private function computeListTightness(Block $list): void
    {
        $items = $list->children;
        $itemCount = count($items);
        $tight = true;

        foreach ($items as $index => $item) {
            $hasNextItem = $index < $itemCount - 1;
            if ($this->endsWithBlankLine($item) && $hasNextItem) {
                $tight = false;

                break;
            }
            $childCount = count($item->children);
            foreach ($item->children as $childIndex => $child) {
                if ($childIndex > 0 && $child->precededByBlankLine) {
                    $tight = false;

                    break 2;
                }
                $hasNextChild = $childIndex < $childCount - 1;
                if ($this->endsWithBlankLine($child) && ($hasNextItem || $hasNextChild)) {
                    $tight = false;

                    break 2;
                }
            }
        }

        $list->listTight = $tight;
    }

    /**
     * Whether $node, or its last descendant through lists and list items,
     * ended on a blank line. Closed blocks never change again, so their
     * answer is cached: each list then costs time in its own items only,
     * instead of a walk to the deepest descendant for every enclosing list.
     */
    private function endsWithBlankLine(Block $node): bool
    {
        if ($node->endsWithBlankLine !== null) {
            return $node->endsWithBlankLine;
        }

        if ($node->lastLineBlank) {
            $result = true;
        } elseif ($node->type !== BlockType::ListBlock && $node->type !== BlockType::ListItem) {
            $result = false;
        } else {
            $last = $node->lastChild();
            $result = $last !== null && $this->endsWithBlankLine($last);
        }

        if (!$node->open) {
            $node->endsWithBlankLine = $result;
        }

        return $result;
    }

    private function stripLeadingReferenceDefinitions(Block $paragraph): void
    {
        if ($paragraph->lines === []) {
            return;
        }

        // One joined copy, read by offset: re-joining the remaining lines for
        // every definition would make a run of definitions quadratic.
        $text = implode("\n", $paragraph->lines);
        $length = strlen($text);
        $offset = 0;
        $consumedLines = 0;
        while ($offset < $length) {
            $result = $this->tryParseReferenceDefinition($text, $offset);
            if ($result === null) {
                break;
            }
            [$label, $dest, $title, $end] = $result;
            $normalized = $this->normalizeLabel($label);
            if ($normalized !== '' && !isset($this->references[$normalized])) {
                $this->references[$normalized] = ['dest' => $dest, 'title' => $title];
            }
            $consumedLines += max(1, substr_count($text, "\n", $offset, $end - $offset) + ($text[$end - 1] === "\n" ? 0 : 1));
            $offset = $end;
        }

        if ($consumedLines > 0) {
            $paragraph->lines = array_slice($paragraph->lines, $consumedLines);
        }
    }

    /**
     * Parses one link reference definition starting at byte $offset of $text.
     *
     * The patterns are anchored with \G at the offset, and (*NO_START_OPT)
     * keeps PCRE from searching the rest of the text for a required
     * character before each anchored attempt.
     *
     * @return array{0: string, 1: string, 2: ?string, 3: int}|null [label, dest, title, offset just past the definition and its line ending]
     */
    private function tryParseReferenceDefinition(string $text, int $offset): ?array
    {
        if (preg_match('/(*NO_START_OPT)\G[ \t]{0,3}\[((?:[^\[\]\\\\]|\\\\.){1,999})\]:[ \t]*\n?[ \t]*/su', $text, $m, 0, $offset) !== 1) {
            return null;
        }
        $label = $m[1];
        $pos = $offset + strlen($m[0]);

        if (preg_match('/(*NO_START_OPT)\G(?:<([^<>\n]*)>|(\S+))/su', $text, $dm, 0, $pos) !== 1) {
            return null;
        }
        $dest = str_starts_with($dm[0], '<') ? $dm[1] : $dm[0];
        $pos += strlen($dm[0]);

        $title = null;
        $afterDest = $pos;
        $titleMatched = false;
        if (preg_match('/(*NO_START_OPT)\G(?:[ \t]*\n[ \t]*|[ \t]+)(["\'(])((?:[^\\\\]|\\\\.)*?)(["\')])[ \t]*(?=\n|$)/su', $text, $tm, 0, $afterDest) === 1) {
            $open = $tm[1];
            $close = $tm[3];
            $valid = ($open === '"' && $close === '"') || ($open === "'" && $close === "'") || ($open === '(' && $close === ')');
            if ($valid) {
                $title = $tm[2];
                $pos = $afterDest + strlen($tm[0]);
                $titleMatched = true;
            }
        }

        if (!self::lineEndsAt($text, $pos)) {
            if (!$titleMatched || !self::lineEndsAt($text, $afterDest)) {
                return null;
            }
            $title = null;
            $pos = $afterDest;
        }

        $pos += strspn($text, " \t", $pos);
        if ($pos < strlen($text) && $text[$pos] === "\n") {
            $pos++;
        }

        return [$label, $this->unescapeAndDecodeEntities($dest), $title !== null ? $this->unescapeAndDecodeEntities($title) : null, $pos];
    }

    /** Whether only spaces and tabs remain on the line that contains byte $pos. */
    private static function lineEndsAt(string $text, int $pos): bool
    {
        $pos += strspn($text, " \t", $pos);

        return $pos >= strlen($text) || $text[$pos] === "\n";
    }

    private function unescapeAndDecodeEntities(string $s): string
    {
        $s = preg_replace('/\\\\([!-\/:-@\[-`{-~])/', '$1', $s) ?? $s;

        return \Spider\Markdown\Inline\Entities::decode($s);
    }

    private function normalizeLabel(string $label): string
    {
        $label = preg_replace('/\s+/u', ' ', trim($label)) ?? $label;

        return mb_strtolower($label, 'UTF-8');
    }

    // ------------------------------------------------------------------
    // GFM tables (extension, not part of the core CommonMark spec) — a
    // finished paragraph whose first two lines are a header row and a
    // matching delimiter row is converted to a Table block.
    // ------------------------------------------------------------------

    private function convertTables(Block $block): void
    {
        foreach ($block->children as $i => $child) {
            if ($child->type === BlockType::Paragraph) {
                $table = $this->tryBuildTable($child);
                if ($table !== null) {
                    $table->parent = $block;
                    $block->children[$i] = $table;

                    continue;
                }
            }
            $this->convertTables($child);
        }
    }

    private function tryBuildTable(Block $paragraph): ?Block
    {
        $lines = $paragraph->lines;
        if (count($lines) < 2) {
            return null;
        }
        if (!str_contains($lines[0], '|') && !str_contains($lines[1], '|')) {
            return null;
        }

        $header = $this->splitTableRow($lines[0]);
        $delimiterCells = $this->splitTableRow($lines[1]);
        if ($header === [] || count($delimiterCells) !== count($header)) {
            return null;
        }
        $align = [];
        foreach ($delimiterCells as $cell) {
            if (preg_match('/^:?-+:?$/', $cell) !== 1) {
                return null;
            }
            $left = str_starts_with($cell, ':');
            $right = str_ends_with($cell, ':');
            $align[] = $left && $right ? 'center' : ($right ? 'right' : ($left ? 'left' : ''));
        }

        $table = new Block(BlockType::Table);
        $table->tableHeader = $header;
        $table->tableAlign = $align;
        for ($i = 2, $n = count($lines); $i < $n; $i++) {
            if (!str_contains($lines[$i], '|')) {
                break;
            }
            $row = $this->splitTableRow($lines[$i]);
            $row = array_pad(array_slice($row, 0, count($header)), count($header), '');
            $table->tableRows[] = $row;
        }

        return $table;
    }

    /** @return list<string> */
    private function splitTableRow(string $line): array
    {
        $line = trim($line);
        $line = preg_replace('/^\\\\?\|/', '', $line) ?? $line;
        $line = preg_replace('/(?<!\\\\)\|$/', '', $line) ?? $line;

        $cells = preg_split('/(?<!\\\\)\|/', $line) ?: [];

        return array_map(static fn (string $c): string => str_replace('\\|', '|', trim($c)), $cells);
    }
}
