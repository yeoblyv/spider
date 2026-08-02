<?php

declare(strict_types=1);

namespace Spider\Markdown\Inline;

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

    /** @var array<int, array{prev: ?int, next: ?int, type: string, html?: string, char?: string, count?: int, canOpen?: bool, canClose?: bool, active?: bool}> */
    private array $nodes = [];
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

    /** @var list<array{nodeId: int, isImage: bool, active: bool, stackBottom: ?int, rawStart: int}> */
    private array $brackets = [];

    /** @param array<string, array{dest: string, title: ?string}> $references */
    public function __construct(array $references = [])
    {
        $this->references = $references;
    }

    public function parse(string $text): string
    {
        $this->nodes = [];
        $this->nextId = 0;
        $this->head = null;
        $this->tail = null;
        $this->delimPrev = [];
        $this->delimNext = [];
        $this->delimHead = null;
        $this->delimTail = null;
        $this->brackets = [];

        $this->scan($text);
        $this->processEmphasis(null);
        $this->trimTrailingSpaces($this->tail);

        return $this->renderFrom($this->head);
    }

    /** Trailing spaces at the very end of a block carry no meaning (only a trailing newline turns them into a break) — strip them. */
    private function trimTrailingSpaces(?int $nodeId): void
    {
        if ($nodeId !== null && $this->nodes[$nodeId]['type'] === 'text') {
            $this->nodes[$nodeId]['html'] = rtrim($this->nodes[$nodeId]['html'], ' ');
        }
    }

    // ------------------------------------------------------------------
    // Linked-list plumbing
    // ------------------------------------------------------------------

    /** @param array{type: string, html?: string, char?: string, count?: int, canOpen?: bool, canClose?: bool, active?: bool} $node */
    private function append(array $node): int
    {
        $id = $this->nextId++;
        $node['prev'] = $this->tail;
        $node['next'] = null;
        $this->nodes[$id] = $node;
        if ($this->tail !== null) {
            $this->nodes[$this->tail]['next'] = $id;
        }
        $this->tail = $id;
        if ($this->head === null) {
            $this->head = $id;
        }

        return $id;
    }

    private function appendText(string $html): int
    {
        return $this->append(['type' => 'text', 'html' => $html]);
    }

    private function appendDelim(string $char, int $count, bool $canOpen, bool $canClose): int
    {
        $id = $this->append(['type' => 'delim', 'char' => $char, 'count' => $count, 'canOpen' => $canOpen, 'canClose' => $canClose, 'active' => true]);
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
        $prev = $this->nodes[$fromId]['prev'];
        $this->tail = $prev;
        if ($prev !== null) {
            $this->nodes[$prev]['next'] = null;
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
                if ($this->tail !== null && $this->nodes[$this->tail]['type'] === 'text' && preg_match('/  +$/', $this->nodes[$this->tail]['html']) === 1) {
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
                $this->brackets[] = ['nodeId' => $nodeId, 'isImage' => false, 'active' => true, 'stackBottom' => $this->delimTail, 'rawStart' => $i + 1];
                $i++;

                continue;
            }

            if ($ch === '!' && $i + 1 < $len && $text[$i + 1] === '[') {
                $nodeId = $this->appendText('![');
                $this->brackets[] = ['nodeId' => $nodeId, 'isImage' => true, 'active' => true, 'stackBottom' => $this->delimTail, 'rawStart' => $i + 2];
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
        $len = strlen($text);
        $openLen = $this->countRun($text, $i, '`');
        $searchFrom = $i + $openLen;
        $pos = $searchFrom;
        while ($pos < $len) {
            if ($text[$pos] !== '`') {
                $pos++;

                continue;
            }
            $runLen = $this->countRun($text, $pos, '`');
            if ($runLen === $openLen) {
                $content = substr($text, $searchFrom, $pos - $searchFrom);
                $content = str_replace("\n", ' ', $content);
                if (strlen($content) >= 2 && $content[0] === ' ' && substr($content, -1) === ' ' && trim($content) !== '') {
                    $content = substr($content, 1, -1);
                }
                $this->appendText('<code>' . $this->escape($content) . '</code>');

                return $pos + $runLen;
            }
            $pos += $runLen;
        }

        return null;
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
        $rest = substr($text, $i);

        if (preg_match('/^<([A-Za-z][A-Za-z0-9+.-]{1,31}:[^ \t\n<>]*)>/', $rest, $m) === 1) {
            $dest = $m[1];
            $safe = $this->sanitizeUrl($dest, false);
            $this->appendText($safe !== null
                ? '<a href="' . $this->escape($this->encodeUrl($safe)) . '">' . $this->escape($dest) . '</a>'
                : $this->escape($dest));

            return $i + strlen($m[0]);
        }

        if (preg_match('/^<([A-Za-z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]{0,61}[A-Za-z0-9])?)*)>/', $rest, $m) === 1) {
            $email = $m[1];
            $this->appendText('<a href="mailto:' . $this->escape($email) . '">' . $this->escape($email) . '</a>');

            return $i + strlen($m[0]);
        }

        $tagAttrs = '(?:[ \t\n]+[A-Za-z_:][A-Za-z0-9_.:-]*(?:[ \t\n]*=[ \t\n]*(?:[^ \t\n"\'=<>`]+|\'[^\']*\'|"[^"]*"))?)*';
        $patterns = [
            '/^<[A-Za-z][A-Za-z0-9-]*' . $tagAttrs . '[ \t\n]*\/?>/s',
            '/^<\/[A-Za-z][A-Za-z0-9-]*[ \t\n]*>/s',
            '/^<!--(?:(?!-->).)*-->/s',
            '/^<\?(?:(?!\?>).)*\?>/s',
            '/^<![A-Za-z]+[ \t\n][^>]*>/s',
            '/^<!\[CDATA\[.*?\]\]>/s',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $rest, $m) === 1) {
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
        $bracketIndex = $this->findActiveBracket();
        if ($bracketIndex === null) {
            return null;
        }
        $bracket = $this->brackets[$bracketIndex];

        $rest = substr($text, $i + 1);
        $consumedAfter = 0;
        $dest = null;
        $title = null;

        if ($rest !== '' && $rest[0] === '(') {
            $inline = $this->matchInlineLinkTail($rest);
            if ($inline !== null) {
                [$dest, $title, $consumedAfter] = $inline;
            }
        }

        // Reference labels are matched on raw source text, never on the
        // inline-processed content — e.g. "[foo\!]" must NOT match a
        // "[foo!]: ..." definition, even though "\!" renders as a literal
        // "!"; label normalization only case-folds and collapses whitespace.
        $rawLabel = substr($text, $bracket['rawStart'], $i - $bracket['rawStart']);

        if ($dest === null) {
            if (preg_match('/^\[((?:[^\[\]\\\\]|\\\\.)*)\]/su', $rest, $m) === 1) {
                $label = $m[1] !== '' ? $m[1] : $rawLabel;
                $ref = $this->references[$this->normalizeLabel($label)] ?? null;
                if ($ref !== null) {
                    $dest = $ref['dest'];
                    $title = $ref['title'];
                    $consumedAfter = strlen($m[0]);
                }
            } else {
                $ref = $this->references[$this->normalizeLabel($rawLabel)] ?? null;
                if ($ref !== null) {
                    $dest = $ref['dest'];
                    $title = $ref['title'];
                    $consumedAfter = 0;
                }
            }
        }

        if ($dest === null) {
            // Not a valid link/image: pop this bracket so it can't match again, keep it as literal text.
            array_splice($this->brackets, $bracketIndex);

            return null;
        }

        $this->processEmphasis($bracket['stackBottom']);

        $innerHtml = $this->renderFrom($this->nodes[$bracket['nodeId']]['next']);
        $isImage = $bracket['isImage'];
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

        $this->replaceSuffixWithText($bracket['nodeId'], $html);
        // Every delimiter from the bracket's own stackBottom onward belongs
        // to its now-fully-rendered inner text — truncate the stack back to
        // exactly where it stood when the bracket opened.
        if ($bracket['stackBottom'] !== null) {
            $this->delimNext[$bracket['stackBottom']] = null;
            $this->delimTail = $bracket['stackBottom'];
        } else {
            $this->delimHead = null;
            $this->delimTail = null;
        }

        if (!$isImage) {
            for ($k = 0; $k < $bracketIndex; $k++) {
                if (!$this->brackets[$k]['isImage']) {
                    $this->brackets[$k]['active'] = false;
                }
            }
        }
        array_splice($this->brackets, $bracketIndex);

        return $i + 1 + $consumedAfter;
    }

    private function findActiveBracket(): ?int
    {
        for ($k = count($this->brackets) - 1; $k >= 0; $k--) {
            if ($this->brackets[$k]['active']) {
                return $k;
            }
        }

        return null;
    }

    /** @return array{0: string, 1: ?string, 2: int}|null [dest, title, bytesConsumed including the leading "(" and trailing ")"] */
    private function matchInlineLinkTail(string $rest): ?array
    {
        if (preg_match('/^\([ \t\n]*/', $rest, $m) !== 1) {
            return null;
        }
        $offset = strlen($m[0]);

        $dest = '';
        if (($rest[$offset] ?? '') === '<') {
            if (preg_match('/^<((?:[^<>\n\\\\]|\\\\.)*)>/', substr($rest, $offset), $dm) !== 1) {
                return null;
            }
            $dest = $this->unescape($dm[1]);
            $offset += strlen($dm[0]);
        } else {
            if (preg_match('/^(?<dest>(?:[^\s()\\\\]|\\\\.|\((?&dest)*\))*)/', substr($rest, $offset), $dm) === 1) {
                $dest = $this->unescape($dm[0]);
                $offset += strlen($dm[0]);
            }
        }

        $beforeTitle = $offset;
        if (preg_match('/^[ \t\n]+/', substr($rest, $offset), $wm) === 1) {
            $offset += strlen($wm[0]);
        }

        $title = null;
        if (preg_match('/^(["\'])((?:[^\\\\]|\\\\.)*?)\1/su', substr($rest, $offset), $tm) === 1) {
            $title = $this->unescape($tm[2]);
            $offset += strlen($tm[0]);
        } elseif (preg_match('/^\(((?:[^()\\\\]|\\\\.)*)\)/su', substr($rest, $offset), $tm) === 1) {
            $title = $this->unescape($tm[1]);
            $offset += strlen($tm[0]);
        } else {
            $offset = $beforeTitle;
        }

        if (preg_match('/^[ \t\n]*\)/', substr($rest, $offset), $em) !== 1) {
            return null;
        }
        $offset += strlen($em[0]);

        return [Entities::decode($dest), $title !== null ? Entities::decode($title) : null, $offset];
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
            $closer = $this->nodes[$closerId] ?? null;
            if ($closer === null || !$closer['canClose']) {
                $closerId = $this->delimNext[$closerId] ?? null;

                continue;
            }

            // $closer['canClose'] is already guaranteed true above.
            $classKey = $closer['char'] . '|' . ($closer['canOpen'] ? 1 : 0) . '|' . ($closer['count'] % 3);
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
                $opener = $this->nodes[$openerId] ?? null;
                if ($opener !== null && $opener['canOpen'] && $opener['char'] === $closer['char']) {
                    // $opener['canOpen'] and $closer['canClose'] are already guaranteed true above.
                    $sumMod3 = ($opener['count'] + $closer['count']) % 3;
                    $bothMultiplesOf3 = ($opener['count'] % 3 === 0) && ($closer['count'] % 3 === 0);
                    $oddball = $opener['canClose'] || $closer['canOpen'];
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
                if (!$closer['canOpen']) {
                    $this->unlinkDelim($closerId);
                }
                $closerId = $next;

                continue;
            }

            $openerId = $found;
            $opener = $this->nodes[$openerId];

            if ($opener['char'] === '~') {
                $use = 2;
                $openTag = '<del>';
                $closeTag = '</del>';
            } else {
                $strong = $opener['count'] >= 2 && $closer['count'] >= 2;
                $use = $strong ? 2 : 1;
                $openTag = $strong ? '<strong>' : '<em>';
                $closeTag = $strong ? '</strong>' : '</em>';
            }

            $this->nodes[$openerId]['count'] -= $use;
            $this->nodes[$closerId]['count'] -= $use;

            $this->insertAfter($openerId, ['type' => 'text', 'html' => $openTag]);
            $this->insertBefore($closerId, ['type' => 'text', 'html' => $closeTag]);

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

            if ($this->nodes[$openerId]['count'] === 0) {
                $this->removeNode($openerId);
                $this->unlinkDelim($openerId);
            }

            if ($this->nodes[$closerId]['count'] === 0) {
                $this->removeNode($closerId);
                $this->unlinkDelim($closerId);
                $closerId = $nextClosePosition;
            }
            // else: re-examine the same closer next iteration — its count
            // dropped but it may still have enough left to pair again.
        }
    }

    /** @param array{type: string, html: string} $node */
    private function insertAfter(int $afterId, array $node): int
    {
        $id = $this->nextId++;
        $next = $this->nodes[$afterId]['next'];
        $node['prev'] = $afterId;
        $node['next'] = $next;
        $this->nodes[$id] = $node;
        $this->nodes[$afterId]['next'] = $id;
        if ($next !== null) {
            $this->nodes[$next]['prev'] = $id;
        } else {
            $this->tail = $id;
        }

        return $id;
    }

    /** @param array{type: string, html: string} $node */
    private function insertBefore(int $beforeId, array $node): int
    {
        $prev = $this->nodes[$beforeId]['prev'];
        if ($prev !== null) {
            return $this->insertAfter($prev, $node);
        }
        $id = $this->nextId++;
        $node['prev'] = null;
        $node['next'] = $beforeId;
        $this->nodes[$id] = $node;
        $this->nodes[$beforeId]['prev'] = $id;
        $this->head = $id;

        return $id;
    }

    private function removeNode(int $id): void
    {
        $prev = $this->nodes[$id]['prev'];
        $next = $this->nodes[$id]['next'];
        if ($prev !== null) {
            $this->nodes[$prev]['next'] = $next;
        } else {
            $this->head = $next;
        }
        if ($next !== null) {
            $this->nodes[$next]['prev'] = $prev;
        } else {
            $this->tail = $prev;
        }
        unset($this->nodes[$id]);
    }

    // ------------------------------------------------------------------
    // Rendering
    // ------------------------------------------------------------------

    private function renderFrom(?int $from): string
    {
        $html = '';
        $id = $from;
        while ($id !== null && array_key_exists($id, $this->nodes)) {
            $node = $this->nodes[$id];
            if ($node['type'] === 'text') {
                $html .= $node['html'];
            } else {
                $html .= $this->escape(str_repeat($node['char'], max(0, $node['count'])));
            }
            $id = $node['next'];
        }

        return $html;
    }
}
