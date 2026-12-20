<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Spider\Http\HttpMethod;
use Spider\Routing\HandlerType;
use Spider\Routing\Route;
use Spider\Routing\RouteCollection;

final class RouteTest extends TestCase
{
    /**
     * @param array<string, string|null>|null $params The expected parameters, or null for no match.
     */
    #[DataProvider('patterns')]
    public function test_a_pattern_matches_exactly_what_it_declares(string $pattern, string $path, ?array $params): void
    {
        $route = self::route($pattern);

        if ($params === null) {
            self::assertNull($route->match('GET', $path), "{$pattern} must not match {$path}");
            self::assertFalse($route->matchesPath($path));

            return;
        }

        self::assertSame($params, $route->match('GET', $path), "{$pattern} must match {$path}");
        self::assertTrue($route->matchesPath($path));
    }

    /** @return iterable<string, array{string, string, array<string, string|null>|null}> */
    public static function patterns(): iterable
    {
        yield 'literal dot' => ['/feed.xml', '/feed.xml', []];
        yield 'literal dot is not a wildcard' => ['/feed.xml', '/feedXxml', null];
        yield 'literal plus' => ['/c++/{page}', '/c++/intro', ['page' => 'intro']];
        yield 'literal plus is not a quantifier' => ['/c++/{page}', '/cc/intro', null];
        yield 'literal parentheses' => ['/docs/(draft)', '/docs/(draft)', []];
        yield 'literal brace that starts no placeholder' => ['/x/{1}', '/x/{1}', []];
        yield 'nested quantifier' => ['/year/{y:\d{4}}', '/year/2024', ['y' => '2024']];
        yield 'nested quantifier keeps its bound' => ['/year/{y:\d{4}}', '/year/20245', null];
        yield 'range quantifier' => ['/code/{c:[A-Z]{2,3}}', '/code/ABC', ['c' => 'ABC']];
        yield 'hash in a constraint' => ['/tag/{t:[#a-z]+}', '/tag/#php', ['t' => '#php']];
        yield 'escaped hash in a constraint' => ['/tag/{t:\#[a-z]+}', '/tag/#php', ['t' => '#php']];
        yield 'closing brace in a character class' => ['/c/{x:[^}]+}', '/c/abc', ['x' => 'abc']];
        yield 'escaped closing brace' => ['/c/{x:a\}}', '/c/a}', ['x' => 'a}']];
        yield 'capturing group in a constraint' => ['/a/{id:(\d+)}/{slug}', '/a/5/hello', ['id' => '5', 'slug' => 'hello']];
        yield 'alternation in a constraint' => ['/v/{fmt:(json|xml)}', '/v/xml', ['fmt' => 'xml']];
        yield 'default constraint is one segment' => ['/u/{name}', '/u/a/b', null];
        yield 'catch-all constraint crosses segments' => ['/files/{path:.+}', '/files/a/b/c.txt', ['path' => 'a/b/c.txt']];
        yield 'percent-decoded parameter' => ['/u/{name}', '/u/J%C3%BCrgen%20M', ['name' => "J\u{fc}rgen M"]];
        yield 'empty match for a star constraint' => ['/q/{rest:.*}', '/q/', ['rest' => '']];
        yield 'no implicit trailing slash' => ['/users', '/users/', null];
        yield 'no implicit trailing slash after a parameter' => ['/users/{id}', '/users/7/', null];
        yield 'anchored at the start' => ['/users', '/api/users', null];
    }

    public function test_invalid_utf8_in_the_path_is_no_match(): void
    {
        $route = self::route('/u/{name}');

        self::assertNull($route->match('GET', "/u/\xff"));
        self::assertFalse($route->matchesPath("/u/\xff"));
    }

    public function test_a_method_outside_the_route_methods_does_not_match(): void
    {
        $route = Route::callback(HttpMethod::POST, '/users', fn () => null);

        self::assertNull($route->match('GET', '/users'));
        self::assertTrue($route->matchesPath('/users'));
    }

    #[DataProvider('invalidPatterns')]
    public function test_an_invalid_pattern_is_rejected_at_registration(string $pattern, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        self::route($pattern);
    }

    /** @return iterable<string, array{string, string}> */
    public static function invalidPatterns(): iterable
    {
        yield 'invalid regex' => [
            '/x/{x:*}',
            'Route path "/x/{x:*}" is not a valid pattern: Compilation failed: quantifier does not follow a repeatable item',
        ];
        yield 'unbalanced group' => ['/x/{x:(a}', 'Route path "/x/{x:(a}" is not a valid pattern: Compilation failed'];
        yield 'duplicate parameter' => ['/x/{a}/{a:\d+}', 'Route path "/x/{a}/{a:\d+}" uses the parameter "a" more than once.'];
        yield 'unterminated placeholder' => ['/x/{x:\d+', 'Route path "/x/{x:\d+" has an unterminated placeholder "{x:".'];
        yield 'unterminated nested brace' => ['/x/{x:\d{4}', 'has an unterminated placeholder "{x:".'];
        yield 'empty constraint' => ['/x/{x:}', 'Route path "/x/{x:}" has an empty constraint for "x".'];
        yield 'group name clash inside a constraint' => ['/x/{x:(?P<x>a)}', 'Route path "/x/{x:(?P<x>a)}" is not a valid pattern'];
    }

    public function test_an_invalid_pattern_emits_no_php_warning(): void
    {
        $warnings = [];
        set_error_handler(static function (int $severity, string $message) use (&$warnings): bool {
            $warnings[] = $message;

            return true;
        });
        try {
            self::route('/x/{x:[a-z}');
            self::fail('The pattern must be rejected.');
        } catch (\InvalidArgumentException) {
            // Expected.
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $warnings);
    }

    public function test_a_group_prefix_with_literal_characters_matches_literally(): void
    {
        $routes = new RouteCollection();
        $routes->group('/v1.0', function (RouteCollection $group): void {
            $group->add(self::route('/items/{id:\d+}'));
        });
        $route = $routes->all()[0];

        self::assertSame('/v1.0/items/{id:\d+}', $route->getPath());
        self::assertSame(['id' => '12'], $route->match('GET', '/v1.0/items/12'));
        self::assertNull($route->match('GET', '/v1x0/items/12'));
    }

    public function test_a_prefix_that_makes_the_pattern_invalid_is_rejected_and_leaves_the_route_unchanged(): void
    {
        $route = self::route('/items/{id}');

        try {
            $route->withPrefix('/{id}');
            self::fail('The prefixed pattern must be rejected.');
        } catch (\InvalidArgumentException $e) {
            self::assertStringContainsString('uses the parameter "id" more than once', $e->getMessage());
        }

        self::assertSame('/items/{id}', $route->getPath());
        self::assertSame(['id' => '3'], $route->match('GET', '/items/3'));
    }

    public function test_matches_do_not_store_request_parameters_on_the_route(): void
    {
        $route = self::route('/u/{name}');

        $alice = $route->match('GET', '/u/alice');
        $bob = $route->match('GET', '/u/bob');

        self::assertSame(['name' => 'alice'], $alice);
        self::assertSame(['name' => 'bob'], $bob);
        self::assertSame('/u/{name}', $route->getPath());
    }

    public function test_prefix_and_middleware_return_clones(): void
    {
        $route = self::route('/items');
        $middleware = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                return $handler->handle($request);
            }
        };

        $prefixed = $route->withPrefix('/api');
        $decorated = $prefixed->withMiddleware($middleware);

        self::assertNotSame($route, $prefixed);
        self::assertNotSame($prefixed, $decorated);
        self::assertSame('/items', $route->getPath());
        self::assertSame('/api/items', $prefixed->getPath());
        self::assertSame([], $route->getMiddleware());
        self::assertSame([], $prefixed->getMiddleware());
        self::assertSame([$middleware], $decorated->getMiddleware());
    }

    public function test_method_list_is_nonempty_and_deduplicated(): void
    {
        $route = new Route([HttpMethod::GET, HttpMethod::GET, HttpMethod::POST], '/', HandlerType::Callback);
        self::assertSame([HttpMethod::GET, HttpMethod::POST], $route->getMethods());

        $this->expectException(\InvalidArgumentException::class);
        new Route([], '/', HandlerType::Callback);
    }

    public function test_redirect_handles_every_method_case(): void
    {
        self::assertSame(HttpMethod::cases(), Route::redirect('/old', '/new')->getMethods());
    }

    private static function route(string $pattern): Route
    {
        return Route::callback(HttpMethod::GET, $pattern, fn () => null);
    }
}
