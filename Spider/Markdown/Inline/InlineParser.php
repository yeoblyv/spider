<?php

declare(strict_types=1);

namespace Spider\Markdown\Inline;

use Spider\Markdown\Utf8;

/**
 * Converts one leaf block's raw text into inline HTML, following CommonMark
 * §6: a single left-to-right scan builds a doubly-linked list of text/
 * delimiter nodes (resolving code spans, autolinks, and links/images as
 * brackets close), then the delimiter stack is walked once more to pair
 * emphasis/strong-emphasis runs (spec Appendix "A parsing strategy").
 *
 * Raw HTML — both inline tags and the spec's autolink-adjacent constructs —
 * is recognized structurally but rendered escaped, not passed through: an
 * intentional, documented deviation from strict CommonMark output so this
 * parser stays safe to use on untrusted input. See `docs/architecture/` for
 * the rationale.
 */
final class InlineParser
{
    /**
     * URL schemes refused in link/image/autolink destinations — the spec
     * imposes no restriction at all, but a script-executing or otherwise
     * dangerous scheme has no legitimate reason to appear in Markdown
     * content, so this deny-list (matching the approach real-world
     * sanitizers like DOMPurify take) keeps the parser safe on untrusted
     * input while staying spec-compliant for every other scheme (irc:,
     * tel:, and any custom scheme all pass through unmodified).
     */
    private const DENIED_SCHEMES = ['javascript', 'vbscript', 'data', 'file'];

    /** Narrow allow-list of data: URIs, images only. */
    private const ALLOWED_DATA_IMAGE_PREFIXES = ['data:image/png;', 'data:image/jpeg;', 'data:image/gif;', 'data:image/webp;'];

    /** @var array<string, array{dest: string, title: ?string}> */
    private array $references;

    private const TEXT = 0;
    private const DELIM = 1;

    /*
     * The node list is kept as parallel arrays indexed by node id rather
     * than one array per node: ids grow monotonically, so these stay packed
     * lists of scalars, several times smaller than an array per node, which
     * keeps peak memory proportional to the input with a small constant.
     */

    /** @var array<int, int> Node id => self::TEXT or self::DELIM. */
    private array $nodeType = [];
    /** @var array<int, string> Node id => rendered HTML (text node) or delimiter character (delimiter node). */
    private array $nodeHtml = [];
    /** @var array<int, ?int> */
    private array $nodePrev = [];
    /** @var array<int, ?int> */
    private array $nodeNext = [];
    /** @var array<int, int> Delimiter node id => run length still unmatched. */
    private array $delimCount = [];
    /** @var array<int, bool> */
    private array $delimCanOpen = [];
    /** @var array<int, bool> */
    private array $delimCanClose = [];
    private int $nextId = 0;
    private ?int $head = null;
    private ?int $tail = null;

    /**
     * The delimiter stack (emphasis runs still eligible to open/close) as
     * its own doubly-linked list over the same node ids, separate from the
     * main text/html node list above. A flat array here would make removal
     * (splicing out a matched opener/closer pair, or truncating the whole
     * stack when a link/image closes) cost O(remaining stack length) even
     * with array_splice — fine occasionally, but on adversarial input with
     * many short-lived delimiters it degrades to O(n²) overall. A linked
     * list makes every removal O(1) regardless of how much stack remains.
     * @var array<int, ?int> node id => previous delimiter id in the stack
     */
    private array $delimPrev = [];
    /** @var array<int, ?int> node id => next delimiter id in the stack */
    private array $delimNext = [];
    private ?int $delimHead = null;
    private ?int $delimTail = null;

    /*
     * The bracket stack ("[" and "![" openers still waiting for "]"), as
     * parallel lists for the same reason as the node arrays above.
     */

    /** @var list<int> Text node holding the opener. */
    private array $bracketNode = [];
    /** @var list<bool> */
    private array $bracketIsImage = [];
    /** @var list<?int> Delimiter stack top when the opener was seen. */
    private array $bracketStackBottom = [];
    /** @var list<int> Byte offset just after the opener, where its raw label starts. */
    private array $bracketRawStart = [];

    /**
     * Link openers ("[") below this bracket index are inactive: a link
     * already formed after them, and links may not contain links. Image
     * openers stay usable. One index instead of a flag per bracket keeps
     * forming a link O(1) however many openers are still waiting.
     */
    private int $linkOpenerFloor = 0;

    /** @var array<int, list<int>>|null Backtick run length => ascending start offsets of the runs; built on first use. */
    private ?array $backtickRuns = null;

    /** @var array<int, int> Backtick run length => index of the first run that may still close a code span. */
    private array $backtickRunCursor = [];

    /** @var array<string, array{0: int, 1: int}> Needle => [offset searched from, offset found or -1]. */
    private array $nextOccurrenceCache = [];

    /** @param array<string, array{dest: string, title: ?string}> $references */
    public function __construct(array $references = [])
    {
        $this->references = $references;
    }

    public function parse(string $text): string
    {
        $this->nodeType = [];
        $this->nodeHtml = [];
        $this->nodePrev = [];
        $this->nodeNext = [];
        $this->delimCount = [];
        $this->delimCanOpen = [];
        $this->delimCanClose = [];
        $this->nextId = 0;
        $this->head = null;
        $this->tail = null;
        $this->delimPrev = [];
        $this->delimNext = [];
        $this->delimHead = null;
        $this->delimTail = null;
        $this->bracketNode = [];
        $this->bracketIsImage = [];
        $this->bracketStackBottom = [];
        $this->bracketRawStart = [];
        $this->linkOpenerFloor = 0;
        $this->backtickRuns = null;
        $this->backtickRunCursor = [];
        $this->nextOccurrenceCache = [];

        $this->scan(Utf8::prepare($text));
        $this->processEmphasis(null);
        $this->trimTrailingSpaces($this->tail);

        return $this->renderFrom($this->head);
    }

    /** Trailing spaces at the very end of a block carry no meaning (only a trailing newline turns them into a break) — strip them. */
    private function trimTrailingSpaces(?int $nodeId): void
    {
        if ($nodeId !== null && $this->nodeType[$nodeId] === self::TEXT) {
            $this->nodeHtml[$nodeId] = rtrim($this->nodeHtml[$nodeId], ' ');
        }
    }

    // ------------------------------------------------------------------
    // Linked-list plumbing
    // ------------------------------------------------------------------

    /** Creates a node with no links yet and returns its id. */
    private function newNode(int $type, string $html): int
    {
        $id = $this->nextId++;
        $this->nodeType[$id] = $type;
        $this->nodeHtml[$id] = $html;
        $this->nodePrev[$id] = null;
        $this->nodeNext[$id] = null;

        return $id;
    }

    private function append(int $type, string $html): int
    {
        $id = $this->newNode($type, $html);
        $this->nodePrev[$id] = $this->tail;
        if ($this->tail !== null) {
            $this->nodeNext[$this->tail] = $id;
        }
        $this->tail = $id;
        if ($this->head === null) {
            $this->head = $id;
        }

        return $id;
    }

    private function appendText(string $html): int
    {
        return $this->append(self::TEXT, $html);
    }

    private function appendDelim(string $char, int $count, bool $canOpen, bool $canClose): int
    {
        $id = $this->append(self::DELIM, $char);
        $this->delimCount[$id] = $count;
        $this->delimCanOpen[$id] = $canOpen;
        $this->delimCanClose[$id] = $canClose;
        $this->delimPrev[$id] = $this->delimTail;
        $this->delimNext[$id] = null;
        if ($this->delimTail !== null) {
            $this->delimNext[$this->delimTail] = $id;
        } else {
            $this->delimHead = $id;
        }
        $this->delimTail = $id;

        return $id;
    }

    /** Removes a delimiter from the stack in O(1) — it stays in the main node list as literal text. */
    private function unlinkDelim(int $id): void
    {
        $prev = $this->delimPrev[$id] ?? null;
        $next = $this->delimNext[$id] ?? null;
        if ($prev !== null) {
            $this->delimNext[$prev] = $next;
        } else {
            $this->delimHead = $next;
        }
        if ($next !== null) {
            $this->delimPrev[$next] = $prev;
        } else {
            $this->delimTail = $prev;
        }
        unset($this->delimPrev[$id], $this->delimNext[$id]);
    }

    /** Truncates the list at (and including) $fromId, replacing that whole suffix with one new text node. */
    private function replaceSuffixWithText(int $fromId, string $html): void
    {
        $prev = $this->nodePrev[$fromId];
        $this->tail = $prev;
        if ($prev !== null) {
            $this->nodeNext[$prev] = null;
        } else {
            $this->head = null;
        }
        $this->appendText($html);
    }

    // ------------------------------------------------------------------
    // Left-to-right scan
    // ------------------------------------------------------------------

    private function scan(string $text): void
    {
        $len = strlen($text);
        $i = 0;
        while ($i < $len) {
            $ch = $text[$i];

            if ($ch === '\\') {
                $next = $i + 1 < $len ? $text[$i + 1] : null;
                if ($next === "\n") {
                    $this->trimTrailingSpaces($this->tail);
                    $this->appendText("<br />\n");
                    $i += 2;
                    while ($i < $len && $text[$i] === ' ') {
                        $i++;
                    }

                    continue;
                }
                if ($next !== null && preg_match('/[!-\/:-@\[-`{-~]/', $next) === 1) {
                    $this->appendText($this->escape($next));
                    $i += 2;

                    continue;
                }
                $this->appendText($this->escapeAndDecode('\\'));
                $i++;

                continue;
            }

            if ($ch === '`') {
                $consumed = $this->scanCodeSpan($text, $i);
                if ($consumed !== null) {
                    $i = $consumed;

                    continue;
                }
                $run = $this->countRun($text, $i, '`');
                $this->appendText($this->escape(str_repeat('`', $run)));
                $i += $run;

                continue;
            }

            if ($ch === "\n") {
                // 2+ trailing spaces before a line ending is a hard break;
                // fewer is a soft break — either way the trailing spaces
                // themselves are insignificant and never rendered.
                $hardBreak = false;
                if ($this->tail !== null && $this->nodeType[$this->tail] === self::TEXT && preg_match('/  +$/', $this->nodeHtml[$this->tail]) === 1) {
                    $hardBreak = true;
                }
                $this->trimTrailingSpaces($this->tail);
                $this->appendText($hardBreak ? "<br />\n" : "\n");
                $i++;
                // Leading spaces of the next line are insignificant.
                while ($i < $len && $text[$i] === ' ') {
                    $i++;
                }

                continue;
            }

            if ($ch === '*' || $ch === '_') {
                $run = $this->countRun($text, $i, $ch);
                $before = $i > 0 ? $this->charBefore($text, $i) : null;
                $after = $i + $run < $len ? $this->charAt($text, $i + $run) : null;
                [$canOpen, $canClose] = $this->flanking($ch, $before, $after);
                $this->appendDelim($ch, $run, $canOpen, $canClose);
                $i += $run;

                continue;
            }

            // GFM strikethrough (extension, not core CommonMark): exactly two tildes.
            if ($ch === '~' && $i + 1 < $len && $text[$i + 1] === '~' && ($i + 2 >= $len || $text[$i + 2] !== '~')) {
                $before = $i > 0 ? $this->charBefore($text, $i) : null;
                $after = $i + 2 < $len ? $this->charAt($text, $i + 2) : null;
                [$canOpen, $canClose] = $this->flanking('~', $before, $after);
                $this->appendDelim('~', 2, $canOpen, $canClose);
                $i += 2;

                continue;
            }

            if ($ch === '[') {
                $nodeId = $this->appendText('[');
                $this->pushBracket($nodeId, false, $i + 1);
                $i++;

                continue;
            }

            if ($ch === '!' && $i + 1 < $len && $text[$i + 1] === '[') {
                $nodeId = $this->appendText('![');
                $this->pushBracket($nodeId, true, $i + 2);
                $i += 2;

                continue;
            }

            if ($ch === ']') {
                $consumed = $this->closeBracket($text, $i);
                $i = $consumed ?? $i + 1;
                if ($consumed === null) {
                    $this->appendText(']');
                }

                continue;
            }

            if ($ch === '<') {
                $consumed = $this->scanAutolinkOrHtml($text, $i);
                if ($consumed !== null) {
                    $i = $consumed;

                    continue;
                }
                $this->appendText('&lt;');
                $i++;

                continue;
            }

            // Plain text run up to the next special character.
            $next = strcspn($text, "\\`\n*_~[]!<", $i);
            $chunk = substr($text, $i, max(1, $next));
            $this->appendText($this->escapeAndDecode($chunk));
            $i += max(1, $next);
        }
    }

    private function charAt(string $text, int $byteOffset): string
    {
        // Return the single UTF-8 character starting at $byteOffset.
        $len = 1;
        $b = ord($text[$byteOffset]);
        if (($b & 0xE0) === 0xC0) {
            $len = 2;
        } elseif (($b & 0xF0) === 0xE0) {
            $len = 3;
        } elseif (($b & 0xF8) === 0xF0) {
            $len = 4;
        }

        return substr($text, $byteOffset, $len);
    }

    private function charBefore(string $text, int $byteOffset): string
    {
        $start = $byteOffset - 1;
        while ($start > 0 && (ord($text[$start]) & 0xC0) === 0x80) {
            $start--;
        }

        return substr($text, $start, $byteOffset - $start);
    }

    private function countRun(string $text, int $i, string $char): int
    {
        $len = strlen($text);
        $n = 0;
        while ($i + $n < $len && $text[$i + $n] === $char) {
            $n++;
        }

        return $n;
    }

    /** @return array{0: bool, 1: bool} [canOpen, canClose] */
    private function flanking(string $char, ?string $before, ?string $after): array
    {
        $isWhitespace = static fn (?string $c): bool => $c === null || preg_match('/^\s$/u', $c) === 1;
        $isPunct = static fn (?string $c): bool => $c !== null && preg_match('/^[\p{P}\p{S}]$/u', $c) === 1;

        $followedByWhitespace = $isWhitespace($after);
        $followedByPunct = $isPunct($after);
        $precededByWhitespace = $isWhitespace($before);
        $precededByPunct = $isPunct($before);

        $leftFlanking = !$followedByWhitespace && (!$followedByPunct || $precededByWhitespace || $precededByPunct);
        $rightFlanking = !$precededByWhitespace && (!$precededByPunct || $followedByWhitespace || $followedByPunct);

        if ($char === '_') {
            $canOpen = $leftFlanking && (!$rightFlanking || $precededByPunct);
            $canClose = $rightFlanking && (!$leftFlanking || $followedByPunct);
        } else {
            $canOpen = $leftFlanking;
            $canClose = $rightFlanking;
        }

        return [$canOpen, $canClose];
    }

    private function escape(string $s): string
    {
        // CommonMark's own HTML escaping only touches &, <, >, and " — never
        // a bare apostrophe (ENT_COMPAT, not ENT_QUOTES).
        return htmlspecialchars($s, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function escapeAndDecode(string $s): string
    {
        return $this->escape(Entities::decode($s));
    }

    // ------------------------------------------------------------------
    // Code spans
    // ------------------------------------------------------------------

    private function scanCodeSpan(string $text, int $i): ?int
    {
        $openLen = strspn($text, '`', $i);
        $searchFrom = $i + $openLen;
        $closeAt = $this->nextBacktickRun($text, $openLen, $searchFrom);
        if ($closeAt === null) {
            return null;
        }

        $content = substr($text, $searchFrom, $closeAt - $searchFrom);
        $content = str_replace("\n", ' ', $content);
        if (strlen($content) >= 2 && $content[0] === ' ' && substr($content, -1) === ' ' && trim($content) !== '') {
            $content = substr($content, 1, -1);
        }
        $this->appendText('<code>' . $this->escape($content) . '</code>');

        return $closeAt + $openLen;
    }

    /**
     * Start of the first backtick run of exactly $length bytes at or after
     * $from, or null. The runs are indexed once per parse, so an opener
     * that never closes costs no rescan of the rest of the text.
     */
    private function nextBacktickRun(string $text, int $length, int $from): ?int
    {
        if ($this->backtickRuns === null) {
            $this->backtickRuns = [];
            $pos = 0;
            while (($pos = strpos($text, '`', $pos)) !== false) {
                $run = strspn($text, '`', $pos);
                $this->backtickRuns[$run][] = $pos;
                $pos += $run;
            }
        }

        $runs = $this->backtickRuns[$length] ?? [];
        $count = count($runs);
        $k = $this->backtickRunCursor[$length] ?? 0;
        if ($k > 0 && $runs[$k - 1] >= $from) {
            $k = 0;
        }
        while ($k < $count && $runs[$k] < $from) {
            $k++;
        }
        $this->backtickRunCursor[$length] = $k;

        return $k < $count ? $runs[$k] : null;
    }

    /**
     * Offset of the first $needle at or after $from, or null. Answers are
     * cached, so a left-to-right scan that asks again from a later offset
     * never searches the same stretch twice.
     */
    private function nextOccurrence(string $text, string $needle, int $from): ?int
    {
        [$searchedFrom, $foundAt] = $this->nextOccurrenceCache[$needle] ?? [PHP_INT_MAX, -1];
        if ($from > strlen($text)) {
            return null;
        }
        if ($searchedFrom > $from || ($foundAt !== -1 && $foundAt < $from)) {
            $pos = strpos($text, $needle, $from);
            $foundAt = $pos === false ? -1 : $pos;
            $this->nextOccurrenceCache[$needle] = [$from, $foundAt];
        }

        return $foundAt === -1 ? null : $foundAt;
    }

    /**
     * Percent-encodes a URL for safe embedding in an href/src attribute,
     * following cmark's own escaping table: bytes outside a small unsafe set
     * are left as-is (so a literal "(", "&", "+", … in a URL stays
     * readable), an existing valid "%XX" escape is preserved rather than
     * double-encoded, and every non-ASCII byte is percent-encoded.
     */
    private function encodeUrl(string $url): string
    {
        $unsafe = " \"'<>\\^`{|}[]";
        $out = '';
        $len = strlen($url);
        for ($i = 0; $i < $len; $i++) {
            $c = $url[$i];
            if ($c === '%' && $i + 2 < $len && ctype_xdigit($url[$i + 1]) && ctype_xdigit($url[$i + 2])) {
                $out .= '%' . strtoupper($url[$i + 1] . $url[$i + 2]);
                $i += 2;

                continue;
            }
            $b = ord($c);
            if ($b < 0x20 || $b >= 0x7F || str_contains($unsafe, $c)) {
                $out .= '%' . strtoupper(str_pad(dechex($b), 2, '0', STR_PAD_LEFT));

                continue;
            }
            $out .= $c;
        }

        return $out;
    }

    private function sanitizeUrl(string $url, bool $forImage): ?string
    {
        $url = trim($url);

        if ($forImage) {
            $prefix = substr($url, 0, 20);
            foreach (self::ALLOWED_DATA_IMAGE_PREFIXES as $p) {
                if (stripos($prefix, $p) === 0) {
                    return $url;
                }
            }
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if ($scheme === null || $scheme === false) {
            if (str_starts_with($url, '/') || str_starts_with($url, './') || str_starts_with($url, '../') || str_starts_with($url, '#')) {
                return $url;
            }
            // A scheme-less string still has to be checked for a denied
            // scheme smuggled in past a failed parse_url() detection.
            foreach (self::DENIED_SCHEMES as $denied) {
                if (stripos($url, $denied . ':') === 0) {
                    return null;
                }
            }

            return $url;
        }

        return in_array(strtolower($scheme), self::DENIED_SCHEMES, true) ? null : $url;
    }

    // ------------------------------------------------------------------
    // Autolinks and raw HTML (escaped)
    // ------------------------------------------------------------------

    private function scanAutolinkOrHtml(string $text, int $i): ?int
    {
        // Every pattern below is anchored at $i with \G on the whole text,
        // since copying the rest of the text for each "<" would be
        // quadratic. (*NO_START_OPT) stops PCRE from first searching the rest
        // of the text for a character the pattern requires (a ">" or ")"),
        // which would be quadratic in the same way; the same applies to every
        // \G pattern in this class.
        if ($this->nextOccurrence($text, '>', $i) === null) {
            return null;
        }

        if (preg_match('/(*NO_START_OPT)\G<([A-Za-z][A-Za-z0-9+.-]{1,31}:[^ \t\n<>]*)>/', $text, $m, 0, $i) === 1) {
            $dest = $m[1];
            $safe = $this->sanitizeUrl($dest, false);
            $this->appendText($safe !== null
                ? '<a href="' . $this->escape($this->encodeUrl($safe)) . '">' . $this->escape($dest) . '</a>'
                : $this->escape($dest));

            return $i + strlen($m[0]);
        }

        if (preg_match('/(*NO_START_OPT)\G<([A-Za-z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*)>/', $text, $m, 0, $i) === 1) {
            $email = $m[1];
            $this->appendText('<a href="mailto:' . $this->escape($email) . '">' . $this->escape($email) . '</a>');

            return $i + strlen($m[0]);
        }

        $tagAttrs = '(?:[ \t\n]+[A-Za-z_:][A-Za-z0-9_.:-]*(?:[ \t\n]*=[ \t\n]*(?:[^ \t\n"\'=<>`]+|\'[^\']*\'|"[^"]*"))?)*';
        // Each pattern with an open-ended body runs only when its terminator
        // exists further on, so a construct that never closes is not scanned
        // to the end of the text once per "<".
        $patterns = [
            ['/(*NO_START_OPT)\G<[A-Za-z][A-Za-z0-9-]*' . $tagAttrs . '[ \t\n]*\/?>/s', null, 0],
            ['/(*NO_START_OPT)\G<\/[A-Za-z][A-Za-z0-9-]*[ \t\n]*>/s', null, 0],
            ['/(*NO_START_OPT)\G<!--(?:(?!-->).)*-->/s', '-->', 4],
            ['/(*NO_START_OPT)\G<\?(?:(?!\?>).)*\?>/s', '?>', 2],
            ['/(*NO_START_OPT)\G<![A-Za-z]+[ \t\n][^>]*>/s', null, 0],
            ['/(*NO_START_OPT)\G<!\[CDATA\[.*?\]\]>/s', ']]>', 9],
        ];
        foreach ($patterns as [$pattern, $terminator, $skip]) {
            if ($terminator !== null && $this->nextOccurrence($text, $terminator, $i + $skip) === null) {
                continue;
            }
            if (preg_match($pattern, $text, $m, 0, $i) === 1) {
                // Documented deviation: escape rather than pass through raw HTML.
                $this->appendText($this->escape($m[0]));

                return $i + strlen($m[0]);
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Links and images
    // ------------------------------------------------------------------

    private function closeBracket(string $text, int $i): ?int
    {
        $bracketIndex = count($this->bracketNode) - 1;
        if ($bracketIndex < 0) {
            return null;
        }
        $openerNode = $this->bracketNode[$bracketIndex];
        $isImage = $this->bracketIsImage[$bracketIndex];
        $stackBottom = $this->bracketStackBottom[$bracketIndex];
        $rawStart = $this->bracketRawStart[$bracketIndex];

        if (!$isImage && $bracketIndex < $this->linkOpenerFloor) {
            // An inactive opener (a link already formed inside it) is
            // dropped, and this "]" stays literal text (spec §6.3 and the
            // "look for link or image" step of its parsing appendix).
            $this->popBracket();

            return null;
        }

        $after = $i + 1;
        $consumedAfter = 0;
        $dest = null;
        $title = null;

        if (($text[$after] ?? '') === '(') {
            $inline = $this->matchInlineLinkTail($text, $after);
            if ($inline !== null) {
                [$dest, $title, $end] = $inline;
                $consumedAfter = $end - $after;
            }
        }

        // Reference labels are matched on raw source text, never on the
        // inline-processed content — e.g. "[foo\!]" must NOT match a
        // "[foo!]: ..." definition, even though "\!" renders as a literal
        // "!"; label normalization only case-folds and collapses whitespace.
        // A label may hold at most 999 characters (spec §4.7); a longer one
        // is never looked up, which also keeps a long run of nested
        // brackets from normalizing ever-longer labels.
        if ($dest === null) {
            if (preg_match('/(*NO_START_OPT)\G\[((?:[^\[\]\\\\]|\\\\.){0,999}+)\]/su', $text, $m, 0, $after) === 1) {
                $label = $m[1] !== '' ? $m[1] : $this->rawLabel($text, $rawStart, $i);
                $ref = $label !== null ? ($this->references[$this->normalizeLabel($label)] ?? null) : null;
                if ($ref !== null) {
                    $dest = $ref['dest'];
                    $title = $ref['title'];
                    $consumedAfter = strlen($m[0]);
                }
            } else {
                $label = $this->rawLabel($text, $rawStart, $i);
                $ref = $label !== null ? ($this->references[$this->normalizeLabel($label)] ?? null) : null;
                if ($ref !== null) {
                    $dest = $ref['dest'];
                    $title = $ref['title'];
                    $consumedAfter = 0;
                }
            }
        }

        if ($dest === null) {
            // Not a valid link/image: pop this bracket so it can't match again, keep it as literal text.
            $this->popBracket();

            return null;
        }

        $this->processEmphasis($stackBottom);

        $innerHtml = $this->renderFrom($this->nodeNext[$openerNode]);
        $safeDest = $this->sanitizeUrl($dest, $isImage);

        if ($isImage) {
            $alt = $this->plainTextOf($innerHtml);
            $html = $safeDest !== null
                ? '<img src="' . $this->escape($this->encodeUrl($safeDest)) . '" alt="' . $this->escape($alt) . '"'
                    . ($title !== null && $title !== '' ? ' title="' . $this->escape($title) . '"' : '') . ' />'
                : $this->escape($alt);
        } else {
            $html = $safeDest !== null
                ? '<a href="' . $this->escape($this->encodeUrl($safeDest)) . '"'
                    . ($title !== null && $title !== '' ? ' title="' . $this->escape($title) . '"' : '') . '>' . $innerHtml . '</a>'
                : $innerHtml;
        }

        $this->replaceSuffixWithText($openerNode, $html);
        // Every delimiter from the bracket's own stackBottom onward belongs
        // to its now-fully-rendered inner text — truncate the stack back to
        // exactly where it stood when the bracket opened.
        if ($stackBottom !== null) {
            $this->delimNext[$stackBottom] = null;
            $this->delimTail = $stackBottom;
        } else {
            $this->delimHead = null;
            $this->delimTail = null;
        }

        if (!$isImage) {
            $this->linkOpenerFloor = $bracketIndex;
        }
        $this->popBracket();

        return $after + $consumedAfter;
    }

    private function pushBracket(int $nodeId, bool $isImage, int $rawStart): void
    {
        $this->bracketNode[] = $nodeId;
        $this->bracketIsImage[] = $isImage;
        $this->bracketStackBottom[] = $this->delimTail;
        $this->bracketRawStart[] = $rawStart;
    }

    private function popBracket(): void
    {
        array_pop($this->bracketNode);
        array_pop($this->bracketIsImage);
        array_pop($this->bracketStackBottom);
        array_pop($this->bracketRawStart);
        $this->linkOpenerFloor = min($this->linkOpenerFloor, count($this->bracketNode));
    }

    /** The raw text of a link label between $start and $end, or null when it exceeds the spec's 999 characters. */
    private function rawLabel(string $text, int $start, int $end): ?string
    {
        $length = $end - $start;
        if ($length > 999 * 4) {
            return null;
        }
        $label = substr($text, $start, $length);
        if ($length > 999 && mb_strlen($label, 'UTF-8') > 999) {
            return null;
        }

        return $label;
    }



    /** @return array{0: string, 1: ?string, 2: int}|null [dest, title, bytesConsumed including the leading "(" and trailing ")"] */
    /**
     * Matches "(destination "title")" starting at the "(" at byte $start.
     *
     * @return array{0: string, 1: ?string, 2: int}|null [dest, title, offset just past the closing ")"]
     */
    private function matchInlineLinkTail(string $text, int $start): ?array
    {
        $offset = $start + 1;
        $offset += strspn($text, " \t\n", $offset);

        $dest = '';
        if (($text[$offset] ?? '') === '<') {
            if (preg_match('/(*NO_START_OPT)\G<((?:[^<>\n\\\\]|\\\\.)*)>/', $text, $dm, 0, $offset) !== 1) {
                return null;
            }
            $dest = $this->unescape($dm[1]);
            $offset += strlen($dm[0]);
        } else {
            $end = $this->scanLinkDestination($text, $offset);
            $dest = $this->unescape(substr($text, $offset, $end - $offset));
            $offset = $end;
        }

        $beforeTitle = $offset;
        $offset += strspn($text, " \t\n", $offset);

        $title = null;
        if (preg_match('/(*NO_START_OPT)\G(["\'])((?:[^\\\\]|\\\\.)*?)\1/su', $text, $tm, 0, $offset) === 1) {
            $title = $this->unescape($tm[2]);
            $offset += strlen($tm[0]);
        } elseif (preg_match('/(*NO_START_OPT)\G\(((?:[^()\\\\]|\\\\.)*)\)/su', $text, $tm, 0, $offset) === 1) {
            $title = $this->unescape($tm[1]);
            $offset += strlen($tm[0]);
        } else {
            $offset = $beforeTitle;
        }

        $offset += strspn($text, " \t\n", $offset);
        if (($text[$offset] ?? '') !== ')') {
            return null;
        }

        return [Entities::decode($dest), $title !== null ? Entities::decode($title) : null, $offset + 1];
    }

    /**
     * End of the longest link destination starting at $pos: no whitespace,
     * backslash escapes allowed, parentheses balanced and nested at most
     * 32 deep (the limit cmark uses), so a run of unbalanced "(" is never
     * followed to the end of the text.
     */
    private function scanLinkDestination(string $text, int $pos): int
    {
        $length = strlen($text);
        $depth = 0;
        $balancedEnd = $pos;
        while ($pos < $length) {
            $pos += strcspn($text, "\\() \t\n\x0B\f\r", $pos);
            if ($depth === 0) {
                $balancedEnd = $pos;
            }
            if ($pos >= $length) {
                break;
            }
            $char = $text[$pos];
            if ($char === '\\') {
                if ($pos + 1 >= $length || $text[$pos + 1] === "\n") {
                    break;
                }
                $pos += 2;
            } elseif ($char === '(') {
                if ($depth >= 32) {
                    break;
                }
                $depth++;
                $pos++;
            } elseif ($char === ')') {
                if ($depth === 0) {
                    break;
                }
                $depth--;
                $pos++;
            } else {
                break;
            }
            if ($depth === 0) {
                $balancedEnd = $pos;
            }
        }

        return $balancedEnd;
    }

    private function unescape(string $s): string
    {
        return preg_replace('/\\\\([!-\/:-@\[-`{-~])/', '$1', $s) ?? $s;
    }

    private function normalizeLabel(string $label): string
    {
        $label = preg_replace('/\s+/u', ' ', trim($label)) ?? $label;

        return mb_strtolower($label, 'UTF-8');
    }

    private function plainTextOf(string $html): string
    {
        $text = preg_replace('/<[^>]*>/', '', $html) ?? $html;

        return html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    // ------------------------------------------------------------------
    // Emphasis (delimiter stack processing, spec Appendix)
    // ------------------------------------------------------------------

    /** @param ?int $stackBottomId Only delimiters *after* this one (or, if null, the whole stack) are in scope. */
    private function processEmphasis(?int $stackBottomId): void
    {
        /**
         * Per-class lower bound (a node id) below which scanning for an
         * opener is already known to be futile — the "openers_bottom"
         * optimization from the CommonMark spec appendix. Node ids increase
         * monotonically in document order and the stack is never reordered,
         * so once a class of closer has scanned down to stackBottomId
         * without finding a match, no later closer of that same class can
         * find one below that point either — new openers can only appear
         * further right (a higher id). Without this, input with many
         * delimiters that never pair (e.g. alternating "*_*_*_...") forces
         * every closer to rescan the whole stack: quadratic in input size.
         *
         * @var array<string, int>
         */
        $openersBottom = [];

        $closerId = $stackBottomId === null ? $this->delimHead : ($this->delimNext[$stackBottomId] ?? null);

        while ($closerId !== null) {
            if (!isset($this->delimCount[$closerId]) || !$this->delimCanClose[$closerId]) {
                $closerId = $this->delimNext[$closerId] ?? null;

                continue;
            }
            $closerChar = $this->nodeHtml[$closerId];
            $closerCount = $this->delimCount[$closerId];
            $closerCanOpen = $this->delimCanOpen[$closerId];

            $classKey = $closerChar . '|' . ($closerCanOpen ? 1 : 0) . '|' . ($closerCount % 3);
            $bottomId = $openersBottom[$classKey] ?? -1;

            $openerId = $this->delimPrev[$closerId] ?? null;
            $found = null;
            while ($openerId !== null && $openerId !== $stackBottomId) {
                // Strict "<": the earlier closer that set this bound was never
                // itself checked as an opener (that would be self-pairing),
                // so its own position must still be a valid candidate here.
                if ($openerId < $bottomId) {
                    break;
                }
                if (isset($this->delimCount[$openerId]) && $this->delimCanOpen[$openerId] && $this->nodeHtml[$openerId] === $closerChar) {
                    $openerCount = $this->delimCount[$openerId];
                    $sumMod3 = ($openerCount + $closerCount) % 3;
                    $bothMultiplesOf3 = ($openerCount % 3 === 0) && ($closerCount % 3 === 0);
                    $oddball = $this->delimCanClose[$openerId] || $closerCanOpen;
                    if (!$oddball || $sumMod3 !== 0 || $bothMultiplesOf3) {
                        $found = $openerId;

                        break;
                    }
                }
                $openerId = $this->delimPrev[$openerId] ?? null;
            }

            if ($found === null) {
                // Nothing between stackBottomId and here works for this class — never rescan that range for it again.
                $openersBottom[$classKey] = $closerId;
                $next = $this->delimNext[$closerId] ?? null;
                if (!$closerCanOpen) {
                    $this->unlinkDelim($closerId);
                }
                $closerId = $next;

                continue;
            }

            $openerId = $found;

            if ($closerChar === '~') {
                $use = 2;
                $openTag = '<del>';
                $closeTag = '</del>';
            } else {
                $strong = $this->delimCount[$openerId] >= 2 && $closerCount >= 2;
                $use = $strong ? 2 : 1;
                $openTag = $strong ? '<strong>' : '<em>';
                $closeTag = $strong ? '</strong>' : '</em>';
            }

            $this->delimCount[$openerId] -= $use;
            $this->delimCount[$closerId] -= $use;

            $this->insertAfter($openerId, $openTag);
            $this->insertBefore($closerId, $closeTag);

            // Every delimiter strictly between opener and closer can never
            // match anything else (spec) — drop them from the stack (they
            // stay in the main node list as literal text) before the two
            // ends themselves are unlinked, or their O(1) removal below
            // would leave this stretch of the stack pointing through them.
            $between = $this->delimNext[$openerId] ?? null;
            while ($between !== null && $between !== $closerId) {
                $next = $this->delimNext[$between] ?? null;
                $this->unlinkDelim($between);
                $between = $next;
            }

            $nextClosePosition = $this->delimNext[$closerId] ?? null;

            if ($this->delimCount[$openerId] === 0) {
                $this->removeNode($openerId);
                $this->unlinkDelim($openerId);
            }

            if ($this->delimCount[$closerId] === 0) {
                $this->removeNode($closerId);
                $this->unlinkDelim($closerId);
                $closerId = $nextClosePosition;
            }
            // else: re-examine the same closer next iteration — its count
            // dropped but it may still have enough left to pair again.
        }
    }

    /** Inserts a text node right after $afterId. */
    private function insertAfter(int $afterId, string $html): int
    {
        $id = $this->newNode(self::TEXT, $html);
        $next = $this->nodeNext[$afterId];
        $this->nodePrev[$id] = $afterId;
        $this->nodeNext[$id] = $next;
        $this->nodeNext[$afterId] = $id;
        if ($next !== null) {
            $this->nodePrev[$next] = $id;
        } else {
            $this->tail = $id;
        }

        return $id;
    }

    /** Inserts a text node right before $beforeId. */
    private function insertBefore(int $beforeId, string $html): int
    {
        $prev = $this->nodePrev[$beforeId];
        if ($prev !== null) {
            return $this->insertAfter($prev, $html);
        }
        $id = $this->newNode(self::TEXT, $html);
        $this->nodeNext[$id] = $beforeId;
        $this->nodePrev[$beforeId] = $id;
        $this->head = $id;

        return $id;
    }

    private function removeNode(int $id): void
    {
        $prev = $this->nodePrev[$id];
        $next = $this->nodeNext[$id];
        if ($prev !== null) {
            $this->nodeNext[$prev] = $next;
        } else {
            $this->head = $next;
        }
        if ($next !== null) {
            $this->nodePrev[$next] = $prev;
        } else {
            $this->tail = $prev;
        }
        unset(
            $this->nodeType[$id],
            $this->nodeHtml[$id],
            $this->nodePrev[$id],
            $this->nodeNext[$id],
            $this->delimCount[$id],
            $this->delimCanOpen[$id],
            $this->delimCanClose[$id],
        );
    }

    // ------------------------------------------------------------------
    // Rendering
    // ------------------------------------------------------------------

    private function renderFrom(?int $from): string
    {
        $html = '';
        $id = $from;
        while ($id !== null && isset($this->nodeType[$id])) {
            if ($this->nodeType[$id] === self::TEXT) {
                $html .= $this->nodeHtml[$id];
            } else {
                $html .= $this->escape(str_repeat($this->nodeHtml[$id], max(0, $this->delimCount[$id])));
            }
            $id = $this->nodeNext[$id];
        }

        return $html;
    }
}
