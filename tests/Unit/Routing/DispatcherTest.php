<?php

declare(strict_types=1);

namespace Tests\Unit\Routing;

use PHPUnit\Framework\TestCase;
use Spider\Http\HttpMethod;
use Spider\Http\Message\ServerRequest;
use Spider\Http\Message\Uri;
use Spider\Routing\Dispatcher;
use Spider\Routing\HandlerType;
use Spider\Routing\Route;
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
        self::assertTrue($route->matches('GET', '/hello/ada'));

        $response = (new Dispatcher($this->views))->dispatch($route, $request);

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
        self::assertTrue($route->matches('GET', '/hello/bob'));

        (new Dispatcher($this->views, $factory))->dispatch($route, new ServerRequest('GET', new Uri('/hello/bob')));

        self::assertSame([GreetingController::class], $built);
    }

    public function test_it_rejects_a_missing_controller_class(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Controller class not found');

        (new Dispatcher($this->views))->dispatch(
            $this->controllerRoute('/x', 'Tests\\Fixtures\\Routing\\MissingController@show'),
            new ServerRequest('GET', new Uri('/x')),
        );
    }

    public function test_it_rejects_a_missing_controller_method(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Controller method not found');

        (new Dispatcher($this->views))->dispatch(
            $this->controllerRoute('/x', GreetingController::class . '@missing'),
            new ServerRequest('GET', new Uri('/x')),
        );
    }

    public function test_it_rejects_an_action_that_does_not_return_a_response(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('must return a ResponseInterface');

        (new Dispatcher($this->views))->dispatch(
            $this->controllerRoute('/x', NonResponseController::class . '@show'),
            new ServerRequest('GET', new Uri('/x')),
        );
    }

    private function controllerRoute(string $path, string $target): Route
    {
        return new Route(HttpMethod::GET, $path, HandlerType::CONTROLLER, $target);
    }
}
