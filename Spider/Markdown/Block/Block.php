<?php

declare(strict_types=1);

namespace Spider\Markdown\Block;

/**
 * A node in the block-structure tree built by {@see BlockParser}.
 *
 * One class covers every block type (container and leaf) rather than a
 * subclass per type, mirroring cmark's own single tagged-struct node — the
 * fields below are simply left unused for types that don't need them.
 */
final class Block
{
    /** @var Block[] Container blocks (Document, BlockQuote, ListItem) hold child blocks. */
    public array $children = [];

    public ?Block $parent = null;

    /** Whether this block still accepts continuation lines. */
    public bool $open = true;

    /**
     * Raw, un-inline-parsed source lines accumulated for a leaf block (Paragraph, CodeBlock, HtmlBlock).
     * @var list<string>
     */
    public array $lines = [];

    /** Was the line most recently added to this block blank? Used for list tightness and lazy-continuation rules. */
    public bool $lastLineBlank = false;

    /** Was there a blank line between this block and the previous sibling? A list is loose if any item has one (CommonMark §5.3). */
    public bool $precededByBlankLine = false;

    /** Cached answer to "does this closed block end with a blank line?"; null until computed. */
    public ?bool $endsWithBlankLine = null;

    // --- Heading ---
    public int $headingLevel = 0;
    public bool $headingIsSetext = false;

    // --- CodeBlock ---
    public bool $codeIsFenced = false;
    public string $codeFenceChar = '';
    public int $codeFenceLength = 0;
    public int $codeFenceIndent = 0;
    public ?string $codeInfo = null;

    // --- HtmlBlock ---
    public int $htmlBlockType = 0;

    // --- ListBlock ---
    public bool $listIsOrdered = false;
    public string $listBulletChar = '*';
    public string $listDelimiter = '.';
    public int $listStart = 1;
    public bool $listTight = true;

    // --- ListItem ---
    /** Column (0-based, tabs expanded) at which the item's content begins — continuation lines must be indented at least this far. */
    public int $itemContentColumn = 0;
    public int $itemMarkerWidth = 0;

    // --- Table (GFM extension) ---
    /** @var list<string> */
    public array $tableHeader = [];
    /** @var list<string> */
    public array $tableAlign = [];
    /** @var list<list<string>> */
    public array $tableRows = [];

    public function __construct(public readonly BlockType $type)
    {
    }

    public function appendChild(Block $child): void
    {
        // A blank line directly inside this container is only "trailing"
        // (and so only breaks list tightness) until more content follows it
        // — once a new child arrives, that blank line is old news for this
        // container, but it becomes the new child's own preceding-gap flag.
        $child->precededByBlankLine = $this->lastLineBlank;
        $this->lastLineBlank = false;
        $child->parent = $this;
        $this->children[] = $child;
    }

    public function lastChild(): ?Block
    {
        $count = count($this->children);

        return $count > 0 ? $this->children[$count - 1] : null;
    }
}
