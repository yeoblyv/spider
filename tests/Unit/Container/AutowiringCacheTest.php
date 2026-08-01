<?php

declare(strict_types=1);

namespace Tests\Unit\Container;

use PHPUnit\Framework\TestCase;
use Spider\Cache\ArrayCache;
use Spider\Container\AutowiringCache;
use Spider\Container\Container;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Container\Car;
use Tests\Fixtures\Container\EngineInterface;
use Tests\Fixtures\Container\V8Engine;

final class AutowiringCacheTest extends TestCase
{
    private AutowiringCache $autowiringCache;

    protected function setUp(): void
    {
        $this->autowiringCache = new AutowiringCache(new ArrayCache(new FixedClock()));
    }

    public function test_has_is_false_before_anything_is_stored(): void
    {
        self::assertFalse($this->autowiringCache->has());
    }

    public function test_stored_recipes_round_trip_and_drive_a_new_container(): void
    {
        $recipes = (new Container())->warmRecipesFor([Car::class]);
        $this->autowiringCache->store($recipes);

        self::assertTrue($this->autowiringCache->has());

        $container = new Container($this->autowiringCache->load());
        $container->set(EngineInterface::class, fn () => new V8Engine());

        self::assertSame('V8', $container->get(Car::class)->engine->describe());
    }

    public function test_load_without_a_stored_cache_returns_an_empty_map(): void
    {
        self::assertSame([], $this->autowiringCache->load());
    }

    public function test_clear_removes_the_stored_cache(): void
    {
        $this->autowiringCache->store([Car::class => []]);

        $this->autowiringCache->clear();

        self::assertFalse($this->autowiringCache->has());
    }
}
