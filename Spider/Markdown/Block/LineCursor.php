<?php

declare(strict_types=1);

namespace Spider\Markdown\Block;

/**
 * Walks a single line while tracking both its byte offset and its rendered
 * column, where a tab advances to the next multiple of 4 (CommonMark §2.2).
 *
 * Tabs are never expanded in the source; only the *portion* of a tab needed
 * to satisfy an indentation check is consumed. A partially-consumed tab
 * leaves `$pendingSpaces` virtual space columns sitting at the cursor before
 * the next real byte — every read below checks those first — which is what
 * makes a 1-tab indent behave as "4 columns of indent" for block-structure
 * purposes while a tab inside code-block content stays a literal tab byte.
 */
final class LineCursor
{
    private int $offset = 0;
    private int $column = 0;
    private int $pendingSpaces = 0;
    private readonly int $length;

    public function __construct(private readonly string $line)
    {
        $this->length = strlen($line);
    }

    public function column(): int
    {
        return $this->column;
    }

    public function offset(): int
    {
        return $this->offset;
    }

    public function atEnd(): bool
    {
        return $this->pendingSpaces === 0 && $this->offset >= $this->length;
    }

    public function peek(): ?string
    {
        if ($this->pendingSpaces > 0) {
            return ' ';
        }

        return $this->offset < $this->length ? $this->line[$this->offset] : null;
    }

    /** Advances past exactly one column-width of content (of any kind). */
    public function advanceChar(): void
    {
        if ($this->pendingSpaces > 0) {
            $this->pendingSpaces--;
            $this->column++;

            return;
        }
        if ($this->offset >= $this->length) {
            return;
        }
        if ($this->line[$this->offset] === "\t") {
            $this->column += 4 - ($this->column % 4);
        } else {
            $this->column++;
        }
        $this->offset++;
    }

    /** Whether only whitespace remains from the cursor to end of line. */
    public function blankAhead(): bool
    {
        for ($i = $this->offset; $i < $this->length; $i++) {
            if ($this->line[$i] !== ' ' && $this->line[$i] !== "\t") {
                return false;
            }
        }

        return true;
    }

    /**
     * Consumes up to `$maxColumns` columns of leading space/tab, whichever comes first.
     *
     * @return int columns actually consumed
     */
    public function consumeIndent(int $maxColumns): int
    {
        $consumed = 0;
        while ($consumed < $maxColumns) {
            if ($this->pendingSpaces > 0) {
                $this->pendingSpaces--;
                $this->column++;
                $consumed++;

                continue;
            }
            if ($this->offset >= $this->length) {
                break;
            }
            $ch = $this->line[$this->offset];
            if ($ch === ' ') {
                $this->offset++;
                $this->column++;
                $consumed++;
            } elseif ($ch === "\t") {
                $tabWidth = 4 - ($this->column % 4);
                if ($consumed + $tabWidth <= $maxColumns) {
                    $this->offset++;
                    $this->column += $tabWidth;
                    $consumed += $tabWidth;
                } else {
                    // Partial consumption: the tab byte is consumed, but only
                    // part of its width counts toward this call — the rest
                    // resurfaces as virtual spaces for the next read. Only the
                    // counted portion advances the column; the overshoot must
                    // NOT also be added, or it would be double-counted once
                    // pendingSpaces is later walked through.
                    $claimed = $maxColumns - $consumed;
                    $this->pendingSpaces = $tabWidth - $claimed;
                    $this->offset++;
                    $this->column += $claimed;
                    $consumed = $maxColumns;
                }
            } else {
                break;
            }
        }

        return $consumed;
    }

    /** Consumes any amount of leading space/tab; returns the columns consumed. */
    public function consumeAllIndent(): int
    {
        $start = $this->column;
        while (!$this->atEnd() && ($this->peek() === ' ' || $this->peek() === "\t")) {
            $this->advanceChar();
        }

        return $this->column - $start;
    }

    /** The remainder of the line from the cursor onward, restoring any partially-consumed tab as literal spaces. */
    public function restOfLine(): string
    {
        $rest = substr($this->line, $this->offset);
        if ($this->pendingSpaces > 0) {
            $rest = str_repeat(' ', $this->pendingSpaces) . $rest;
        }

        return $rest;
    }

    public function raw(): string
    {
        return $this->line;
    }

    /** @return array{int, int, int} */
    public function snapshot(): array
    {
        return [$this->offset, $this->column, $this->pendingSpaces];
    }

    /** @param array{int, int, int} $state */
    public function restore(array $state): void
    {
        [$this->offset, $this->column, $this->pendingSpaces] = $state;
    }
}
