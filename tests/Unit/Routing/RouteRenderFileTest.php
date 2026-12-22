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
use Spider\Routing\RouteMatch;

final class RouteRenderFileTest extends TestCase
{
    public function test_a_server_file_that_throws_leaves_no_buffer_and_no_output(): void
    {
        $route = new Route([HttpMethod::GET], '/page', HandlerType::File, dirname(__DIR__, 2) . '/Fixtures/Routing/throwing_server_handler.php');
        $level = ob_get_level();

        ob_start();
        try {
            (new Dispatcher(__DIR__))->dispatch(new RouteMatch($route, []), new ServerRequest('GET', new Uri('http://example.com/page')));
            self::fail('The handler file should have thrown.');
        } catch (\RuntimeException $e) {
            self::assertSame('server boom', $e->getMessage());
        }
        $leaked = (string) ob_get_clean();

        self::assertSame($level, ob_get_level());
        self::assertSame('', $leaked);
    }
}
