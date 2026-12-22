<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Spider\Http\HttpMethod;
use Spider\Http\Message\Response;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Stream;
use Spider\Http\Message\Uri;
use Spider\Routing\Dispatcher;
use Spider\Routing\HandlerType;
use Spider\Routing\Route;
use Spider\Routing\RouteMatch;
use Tests\Fixtures\Routing\GreetingController;
use Tests\Fixtures\Routing\NonResponseController;

final class DispatcherTest extends TestCase
{
    private string $views;

    protected function setUp(): void
    {
        $dir = sys_get_temp_dir() . '/spider-dispatcher-' . bin2hex(random_bytes(6));
        mkdir($dir);
        $resolved = realpath($dir);
        self::assertIsString($resolved);
        $this->views = $resolved;
        file_put_contents($this->views . '/greeting.php', 'Hello, <?= $e($name) ?>!');
    }

    protected function tearDown(): void
    {
        @unlink($this->views . '/greeting.php');
        @rmdir($this->views);
    }

    public function test_it_rejects_an_empty_views_path(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Dispatcher('');
    }

    public function test_it_renders_templates_from_the_supplied_views_directory(): void
    {
        $route = $this->controllerRoute('/hello/{name}', GreetingController::class . '@show');
        $request = new ServerRequest('GET', new Uri('/hello/ada'));
        $response = (new Dispatcher($this->views))->dispatch($this->match($route, '/hello/ada'), $request);

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('Hello, ada!', (string) $response->getBody());
    }

    public function test_it_uses_the_controller_factory_when_given(): void
    {
        $built = [];
        $factory = static function (string $class) use (&$built): object {
            $built[] = $class;

            return new $class();
        };
        $route = $this->controllerRoute('/hello/{name}', GreetingController::class . '@show');
        (new Dispatcher($this->views, $factory))->dispatch($this->match($route, '/hello/bob'), new ServerRequest('GET', new Uri('/hello/bob')));

        self::assertSame([GreetingController::class], $built);
    }

    public function test_it_rejects_a_missing_controller_class(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Controller class not found');

        (new Dispatcher($this->views))->dispatch(
            $this->match($this->controllerRoute('/x', 'Tests\\Fixtures\\Routing\\MissingController@show'), '/x'),
            new ServerRequest('GET', new Uri('/x')),
        );
    }

    public function test_it_rejects_a_missing_controller_method(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Controller method not found');

        (new Dispatcher($this->views))->dispatch(
            $this->match($this->controllerRoute('/x', GreetingController::class . '@missing'), '/x'),
            new ServerRequest('GET', new Uri('/x')),
        );
    }

    public function test_it_rejects_an_action_that_does_not_return_a_response(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must return a ResponseInterface');

        (new Dispatcher($this->views))->dispatch(
            $this->match($this->controllerRoute('/x', NonResponseController::class . '@show'), '/x'),
            new ServerRequest('GET', new Uri('/x')),
        );
    }

    public function test_callback_receives_the_request_and_independent_parameters(): void
    {
        $route = Route::callback(HttpMethod::GET, '/items/{id}', static fn (ServerRequest $request, array $params): Response =>
            new Response(202, Stream::fromString($request->getMethod() . ':' . $params['id'])));
        $dispatcher = new Dispatcher($this->views);

        $first = $dispatcher->dispatch($this->match($route, '/items/1'), new ServerRequest('GET', new Uri('/items/1')));
        $second = $dispatcher->dispatch($this->match($route, '/items/2'), new ServerRequest('GET', new Uri('/items/2')));

        self::assertSame('GET:1', (string) $first->getBody());
        self::assertSame('GET:2', (string) $second->getBody());
    }

    public function test_file_handler_receives_request_and_parameters_without_dispatcher_scope(): void
    {
        $file = $this->views . '/handler.php';
        file_put_contents($file, '<?php echo $request->getMethod(), ":", $params["id"], ":", array_key_exists("this", get_defined_vars()) ? "bound" : "static";');
        try {
            $route = Route::file(HttpMethod::GET, '/files/{id}', $file);
            $response = (new Dispatcher($this->views))->dispatch(
                $this->match($route, '/files/7'),
                new ServerRequest('GET', new Uri('/files/7')),
            );

            self::assertSame('GET:7:static', (string) $response->getBody());
            self::assertSame('text/html; charset=utf-8', $response->getHeaderLine('Content-Type'));
        } finally {
            unlink($file);
        }
    }

    public function test_redirect_keeps_its_status_and_location(): void
    {
        $route = Route::redirect('/old', '/new', 307);
        $response = (new Dispatcher($this->views))->dispatch(
            $this->match($route, '/old'),
            new ServerRequest('GET', new Uri('/old')),
        );

        self::assertSame(307, $response->getStatusCode());
        self::assertSame('/new', $response->getHeaderLine('Location'));
    }

    private function controllerRoute(string $path, string $target): Route
    {
        return new Route([HttpMethod::GET], $path, HandlerType::Controller, $target);
    }

    private function match(Route $route, string $path): RouteMatch
    {
        $params = $route->match('GET', $path);
        self::assertNotNull($params);

        return new RouteMatch($route, $params);
    }
}
