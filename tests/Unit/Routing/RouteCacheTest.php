<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\MiddlewareInterface;
use Psr\SimpleCache\CacheInterface;
use Spider\Cache\ArrayCache;
use Spider\Container\Container;
use Spider\Http\HttpMethod;
use Spider\Routing\HandlerType;
use Spider\Routing\MiddlewareReference;
use Spider\Routing\Route;
use Spider\Routing\RouteCache;
use Spider\Routing\RouteCollection;
use Tests\Fixtures\Clock\FixedClock;

final class RouteCacheTest extends TestCase
{
    private ArrayCache $cache;
    private RouteCache $routeCache;

    protected function setUp(): void
    {
        $this->cache = new ArrayCache(new FixedClock());
        $this->routeCache = new RouteCache($this->cache);
    }

    public function test_has_is_false_before_anything_is_stored(): void
    {
        self::assertFalse($this->routeCache->has());
    }

    public function test_a_stored_collection_can_be_loaded_back(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));
        $routes->add(new Route([HttpMethod::GET, HttpMethod::POST], '/login', HandlerType::File, '/app/login.php'));

        $this->routeCache->store($routes);

        self::assertTrue($this->routeCache->has());
        $loaded = $this->routeCache->load();
        $snapshot = $this->cache->get('spider.routes.compiled.v3');

        self::assertCount(2, $loaded->all());
        self::assertIsArray($snapshot);
        self::assertSame(['GET', 'POST'], $snapshot[1]['methods']);
        self::assertSame('file', $snapshot[1]['handlerType']);
    }

    public function test_loaded_routes_match_the_same_way_the_originals_did(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));

        $this->routeCache->store($routes);
        $loaded = $this->routeCache->load();

        $route = $loaded->all()[0];
        self::assertSame([], $route->match('GET', '/search'));
        self::assertNull($route->match('POST', '/search'));
        self::assertSame('App\\Controllers\\SearchController@index', $route->getTarget());
    }

    public function test_head_and_options_flags_survive_a_round_trip(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::OPTIONS, '/feed', 'App\\Controllers\\FeedController', 'options'));
        $routes->add(Route::controller(HttpMethod::HEAD, '/feed', 'App\\Controllers\\FeedController', 'head'));

        $this->routeCache->store($routes);
        [$options, $head] = $this->routeCache->load()->all();

        self::assertSame(['OPTIONS'], $options->getHttpMethods());
        self::assertSame([], $options->match('OPTIONS', '/feed'));
        self::assertSame(['HEAD'], $head->getHttpMethods());
        self::assertSame([], $head->match('HEAD', '/feed'));
    }

    public function test_route_parameters_still_resolve_after_a_round_trip(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/posts/{id}', 'App\\Controllers\\PostController', 'show'));

        $this->routeCache->store($routes);
        $loaded = $this->routeCache->load();

        $route = $loaded->all()[0];
        self::assertSame(['id' => '42'], $route->match('GET', '/posts/42'));
    }

    public function test_quantifier_constraints_and_literal_dots_match_the_same_after_a_round_trip(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/archive/{year:\d{4}}/feed.xml', 'App\\Controllers\\FeedController', 'year'));

        $this->routeCache->store($routes);
        $route = $this->routeCache->load()->all()[0];

        self::assertSame(['year' => '2024'], $route->match('GET', '/archive/2024/feed.xml'));
        self::assertNull($route->match('GET', '/archive/2024/feedXxml'));
        self::assertNull($route->match('GET', '/archive/24/feed.xml'));
    }

    public function test_a_cached_pattern_that_is_now_rejected_makes_load_fail(): void
    {
        $this->cache->set('spider.routes.compiled.v3', [['path' => '/x/{x:*}', 'middleware' => []] + self::routeSpec()]);

        try {
            $this->routeCache->load();
            self::fail('Loading a rejected pattern must fail.');
        } catch (\RuntimeException $e) {
            self::assertSame('Invalid route cache. Run route:clear and rebuild it.', $e->getMessage());
            self::assertInstanceOf(\InvalidArgumentException::class, $e->getPrevious());
        }
    }

    public function test_a_group_prefixed_path_is_preserved(): void
    {
        $routes = new RouteCollection();
        $routes->group('/api/v1', function (RouteCollection $api) {
            $api->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'api'));
        });

        $this->routeCache->store($routes);
        $loaded = $this->routeCache->load();

        self::assertSame([], $loaded->all()[0]->match('GET', '/api/v1/search'));
    }

    public function test_storing_a_callback_route_is_rejected(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::callback(HttpMethod::GET, '/ping', fn () => null));

        $this->expectException(\RuntimeException::class);
        $this->routeCache->store($routes);
    }

    public function test_direct_middleware_is_rejected_before_a_snapshot_is_replaced(): void
    {
        $original = new RouteCollection();
        $original->add(Route::redirect('/original', '/home'));
        $this->routeCache->store($original);

        $replacement = new RouteCollection();
        $replacement->add(Route::redirect('/unrelated', '/home'));
        $replacement->group('/account', function (RouteCollection $group): void {
            $group->add(Route::redirect('/settings', '/home'));
        }, [$this->createStub(MiddlewareInterface::class)]);

        try {
            $this->routeCache->store($replacement);
            self::fail('Caching must reject directly attached middleware.');
        } catch (\RuntimeException $exception) {
            self::assertStringContainsString('/account/settings', $exception->getMessage());
        }

        $loaded = $this->routeCache->load()->all();
        self::assertCount(1, $loaded);
        self::assertSame('/original', $loaded[0]->getPath());
    }

    public function test_cached_middleware_requires_a_container(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::redirect('/next', '/home')->withMiddleware(new MiddlewareReference(new Container(), 'route.policy')));
        $this->routeCache->store($routes);

        $this->expectExceptionMessage('Loading cached middleware requires the application container.');
        $this->routeCache->load();
    }

    public function test_old_snapshots_are_ignored_and_can_be_cleared(): void
    {
        $oldKey = 'spider.routes.compiled';
        $v2Key = 'spider.routes.compiled.v2';
        $this->cache->set($oldKey, [self::routeSpec()]);
        $this->cache->set($v2Key, [self::routeSpec()]);

        self::assertFalse($this->routeCache->has());
        self::assertSame([], $this->routeCache->load()->all());

        $this->routeCache->clear();

        self::assertFalse($this->cache->has($oldKey));
        self::assertFalse($this->cache->has($v2Key));
    }

    #[DataProvider('invalidSnapshots')]
    public function test_an_invalid_current_snapshot_is_rejected(mixed $snapshot): void
    {
        $this->cache->set('spider.routes.compiled.v3', $snapshot);

        $this->expectExceptionMessage('Invalid route cache.');
        $this->routeCache->load();
    }

    /** @return iterable<string, array{mixed}> */
    public static function invalidSnapshots(): iterable
    {
        $valid = self::routeSpec() + ['middleware' => []];
        yield 'non-list' => [self::routeSpec()];
        yield 'missing middleware field' => [[self::routeSpec()]];
        yield 'invalid middleware id' => [[self::routeSpec() + ['middleware' => [123]]]];
        yield 'unknown method' => [[['methods' => ['TRACE']] + $valid]];
        yield 'empty method list' => [[['methods' => []] + $valid]];
        yield 'unknown handler type' => [[['handlerType' => 'unknown'] + $valid]];
    }

    public function test_failed_snapshot_write_is_reported(): void
    {
        $cache = $this->createStub(CacheInterface::class);
        $cache->method('set')->willReturn(false);

        $this->expectExceptionMessage('Could not write the route cache.');
        (new RouteCache($cache))->store(new RouteCollection());
    }

    /** @return array{methods: list<string>, path: string, handlerType: string, target: string, status: int} */
    private static function routeSpec(): array
    {
        return [
            'methods' => ['GET'],
            'path' => '/next',
            'handlerType' => HandlerType::Redirect->value,
            'target' => '/home',
            'status' => 302,
        ];
    }

    public function test_load_without_a_stored_cache_returns_an_empty_collection(): void
    {
        self::assertSame([], $this->routeCache->load()->all());
    }

    public function test_clear_removes_the_stored_cache(): void
    {
        $routes = new RouteCollection();
        $routes->add(Route::controller(HttpMethod::GET, '/search', 'App\\Controllers\\SearchController', 'index'));
        $this->routeCache->store($routes);

        $this->routeCache->clear();

        self::assertFalse($this->routeCache->has());
    }
}
