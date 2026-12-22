<?php

declare(strict_types=1);

namespace Spider\Routing;

use Psr\Http\Server\MiddlewareInterface;
use Spider\Http\HttpMethod;

/**
 * A single route: HTTP methods, path pattern, handler type and target.
 *
 * A path pattern is literal text with placeholders: "{name}" matches one
 * path segment and "{name:regex}" matches the regex, which may contain
 * braces such as \d{4}. Literal text, including ".", "+" and "(", matches
 * only itself. Captured parameters are rawurldecode()d before being exposed.
 */
class Route
{
    /** @var non-empty-list<HttpMethod> */
    private array $methods;
    private string $path;
    private string $regex;
    /** @var list<string> */
    private array $paramNames;
    private HandlerType $handlerType;
    /** File path, URL, or "FQCN@method" depending on handler type. */
    private string $target;
    private int $status;
    /** @var callable|null */
    private $callback;
    /** @var list<MiddlewareInterface> */
    private array $middleware = [];

    /**
     * @param list<HttpMethod> $methods
     * @param list<MiddlewareInterface> $middleware
     * @throws \InvalidArgumentException When the methods or path are invalid.
     * @since 1.0.0
     */
    public function __construct(
        array $methods,
        string $path,
        HandlerType $handlerType,
        string $target = '',
        int $status = 0,
        ?callable $callback = null,
        array $middleware = [],
    ) {
        if ($methods === [] || !array_is_list($methods)) {
            throw new \InvalidArgumentException('A route requires a non-empty list of HTTP methods.');
        }
        $unique = [];
        foreach ($methods as $method) {
            if (!$method instanceof HttpMethod) {
                throw new \InvalidArgumentException('Every route method must be an HttpMethod.');
            }
            $unique[$method->value] = $method;
        }
        foreach ($middleware as $item) {
            if (!$item instanceof MiddlewareInterface) {
                throw new \InvalidArgumentException('Every route middleware must implement MiddlewareInterface.');
            }
        }

        $this->methods     = array_values($unique);
        $this->path        = $path;
        $this->handlerType = $handlerType;
        $this->target      = $target;
        $this->status      = $status;
        $this->callback    = $callback;
        $this->middleware  = $middleware;
        [$this->regex, $this->paramNames] = self::compile($path);
    }

    /** @param HttpMethod|list<HttpMethod> $methods
     *  @since 1.0.0
     */
    public static function file(HttpMethod|array $methods, string $path, string $file): self
    {
        return new self(is_array($methods) ? $methods : [$methods], $path, HandlerType::File, $file);
    }

    /** @since 1.0.0 */
    public static function redirect(string $path, string $to, int $status = 302): self
    {
        return new self(HttpMethod::cases(), $path, HandlerType::Redirect, $to, $status);
    }

    /** @param HttpMethod|list<HttpMethod> $methods
     *  @since 1.0.0
     */
    public static function callback(HttpMethod|array $methods, string $path, callable $cb): self
    {
        return new self(is_array($methods) ? $methods : [$methods], $path, HandlerType::Callback, '', 0, $cb);
    }

    /** @param HttpMethod|list<HttpMethod> $methods
     *  @since 1.0.0
     */
    public static function controller(HttpMethod|array $methods, string $path, string $class, string $method): self
    {
        return new self(is_array($methods) ? $methods : [$methods], $path, HandlerType::Controller, $class . '@' . $method);
    }

    /** Attach middleware around this route's handler without changing the route.
     *
     * @since 1.0.0
     */
    public function withMiddleware(MiddlewareInterface ...$middleware): self
    {
        $clone = clone $this;
        array_push($clone->middleware, ...$middleware);

        return $clone;
    }

    /** @return list<MiddlewareInterface> */
    public function getMiddleware(): array
    {
        return $this->middleware;
    }

    /**
     * Rebase the route onto a group prefix without changing the original.
     *
     * @throws \InvalidArgumentException When the prefixed path is not a valid pattern.
     * @since 1.0.0
     */
    public function withPrefix(string $prefix): self
    {
        $path = rtrim($prefix, '/') . '/' . ltrim($this->path, '/');
        [$regex, $paramNames] = self::compile($path);
        $clone = clone $this;
        $clone->regex = $regex;
        $clone->paramNames = $paramNames;
        $clone->path = $path;

        return $clone;
    }

    /**
     * Compile a path pattern into an anchored regex with one named group per
     * placeholder. A "{" that does not start "{name}" or "{name:" is literal.
     *
     * @return array{string, list<string>} The regex and the parameter names in order.
     *
     * @throws \InvalidArgumentException When the pattern is invalid.
     */
    private static function compile(string $path): array
    {
        $regex = '';
        $names = [];
        $literalStart = 0;
        $offset = 0;
        while (($open = strpos($path, '{', $offset)) !== false) {
            if (preg_match('/\{([a-zA-Z_][a-zA-Z0-9_]*)([:}])/A', $path, $m, 0, $open) !== 1) {
                $offset = $open + 1;
                continue;
            }

            $name = $m[1];
            if (in_array($name, $names, true)) {
                throw new \InvalidArgumentException(sprintf('Route path "%s" uses the parameter "%s" more than once.', $path, $name));
            }

            $end = $open + strlen($m[0]);
            $constraint = '[^/]+';
            if ($m[2] === ':') {
                $close = self::closingBrace($path, $end);
                if ($close === null) {
                    throw new \InvalidArgumentException(sprintf('Route path "%s" has an unterminated placeholder "{%s:".', $path, $name));
                }
                if ($close === $end) {
                    throw new \InvalidArgumentException(sprintf('Route path "%s" has an empty constraint for "%s".', $path, $name));
                }
                $constraint = self::escapeDelimiter(substr($path, $end, $close - $end));
                $end = $close + 1;
            }

            $regex .= preg_quote(substr($path, $literalStart, $open - $literalStart), '#')
                . '(?P<' . $name . '>' . $constraint . ')';
            $names[] = $name;
            $literalStart = $offset = $end;
        }

        $regex = '#^' . $regex . preg_quote(substr($path, $literalStart), '#') . '$#u';
        self::assertCompiles($regex, $path);

        return [$regex, $names];
    }

    /**
     * The offset of the "}" that closes a placeholder whose constraint starts
     * at $start, or null. Nested braces count; an escaped character and a
     * brace inside a character class do not.
     */
    private static function closingBrace(string $path, int $start): ?int
    {
        $depth = 0;
        $inClass = false;
        $length = strlen($path);
        for ($i = $start; $i < $length; $i++) {
            $char = $path[$i];
            if ($char === '\\') {
                $i++;
            } elseif ($inClass) {
                $inClass = $char !== ']';
            } elseif ($char === '[') {
                $inClass = true;
                // A "]" right after "[" or "[^" is a member, not the end.
                if (($path[$i + 1] ?? '') === '^') {
                    $i++;
                }
                if (($path[$i + 1] ?? '') === ']') {
                    $i++;
                }
            } elseif ($char === '{') {
                $depth++;
            } elseif ($char === '}') {
                if ($depth === 0) {
                    return $i;
                }
                $depth--;
            }
        }

        return null;
    }

    /** Escape every unescaped "#", the delimiter of the compiled regex. */
    private static function escapeDelimiter(string $constraint): string
    {
        $escaped = '';
        $length = strlen($constraint);
        for ($i = 0; $i < $length; $i++) {
            if ($constraint[$i] === '\\') {
                $escaped .= substr($constraint, $i, 2);
                $i++;
            } else {
                $escaped .= $constraint[$i] === '#' ? '\\#' : $constraint[$i];
            }
        }

        return $escaped;
    }

    /** @throws \InvalidArgumentException When PCRE cannot compile the regex. */
    private static function assertCompiles(string $regex, string $path): void
    {
        $warning = '';
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });
        try {
            $result = preg_match($regex, '');
        } finally {
            restore_error_handler();
        }

        if ($result === false) {
            $reason = $warning !== '' ? preg_replace('/^preg_match\(\): /', '', $warning) : preg_last_error_msg();
            throw new \InvalidArgumentException(sprintf('Route path "%s" is not a valid pattern: %s', $path, $reason));
        }
    }

    /**
     * Return decoded path parameters when the route matches, without storing request state.
     * GET routes also handle HEAD requests.
     *
     * @return array<string, string|null>|null
     * @since 1.0.0
     */
    public function match(string $method, string $uri): ?array
    {
        $requested = HttpMethod::fromRequestMethod($method);
        if ($requested === null
            || (!in_array($requested, $this->methods, true)
                && !($requested === HttpMethod::HEAD && in_array(HttpMethod::GET, $this->methods, true)))
        ) {
            return null;
        }

        // Invalid UTF-8 in $uri makes preg_match() return false: no match.
        if (preg_match($this->regex, $uri, $matches, PREG_UNMATCHED_AS_NULL) !== 1) {
            return null;
        }

        $params = [];
        foreach ($this->paramNames as $name) {
            $value = $matches[$name] ?? null;
            $params[$name] = $value === null ? null : rawurldecode($value);
        }

        return $params;
    }

    /** The fully resolved path pattern, including any group prefix. */
    public function getPath(): string
    {
        return $this->path;
    }

    /** @return non-empty-list<HttpMethod>
     *  @since 1.0.0
     */
    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getHandlerType(): HandlerType
    {
        return $this->handlerType;
    }
    public function getTarget(): string
    {
        return $this->target;
    }
    public function getStatus(): int
    {
        return $this->status;
    }
    /** @return callable|null */
    public function getCallback()
    {
        return $this->callback;
    }

    public function matchesPath(string $uri): bool
    {
        return preg_match($this->regex, $uri) === 1;
    }

    /** @return list<string> Method names, with HEAD whenever GET is allowed. */
    public function getHttpMethods(): array
    {
        $names = [];
        foreach ($this->methods as $method) {
            $names[$method->value] = true;
            if ($method === HttpMethod::GET) {
                $names[HttpMethod::HEAD->value] = true;
            }
        }

        return array_keys($names);
    }
}
