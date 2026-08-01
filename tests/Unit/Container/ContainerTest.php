<?php

declare(strict_types=1);

namespace Tests\Unit\Container;

use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerExceptionInterface;
use Psr\Container\NotFoundExceptionInterface;
use Spider\Container\Container;
use Tests\Fixtures\Container\Car;
use Tests\Fixtures\Container\CircularA;
use Tests\Fixtures\Container\ElectricEngine;
use Tests\Fixtures\Container\EngineInterface;
use Tests\Fixtures\Container\Unresolvable;
use Tests\Fixtures\Container\V8Engine;
use Tests\Fixtures\Container\WithDefaultValue;
use Tests\Fixtures\Container\WithNullableDependency;

final class ContainerTest extends TestCase
{
    public function test_it_resolves_a_registered_service_lazily(): void
    {
        $container = new Container();
        $calls = 0;
        $container->set('service', function () use (&$calls) {
            $calls++;
            return new \stdClass();
        });

        self::assertSame(0, $calls);
        $container->get('service');
        self::assertSame(1, $calls);
    }

    public function test_it_shares_the_same_instance_by_default(): void
    {
        $container = new Container();
        $container->set('service', fn () => new \stdClass());

        self::assertSame($container->get('service'), $container->get('service'));
    }

    public function test_it_builds_a_new_instance_each_time_when_not_shared(): void
    {
        $container = new Container();
        $container->set('service', fn () => new \stdClass(), false);

        self::assertNotSame($container->get('service'), $container->get('service'));
    }

    public function test_it_throws_not_found_when_resolving_an_unregistered_service(): void
    {
        $container = new Container();

        $this->expectException(NotFoundExceptionInterface::class);

        $container->get('missing');
    }

    public function test_has_reports_registered_services(): void
    {
        $container = new Container();

        self::assertFalse($container->has('service'));
        $container->set('service', fn () => new \stdClass());
        self::assertTrue($container->has('service'));
    }

    public function test_it_autowires_a_class_with_no_constructor_dependencies(): void
    {
        $container = new Container();

        self::assertInstanceOf(V8Engine::class, $container->get(V8Engine::class));
    }

    public function test_it_autowires_a_constructor_dependency_bound_by_interface(): void
    {
        $container = new Container();
        $container->set(EngineInterface::class, fn () => new V8Engine());

        $car = $container->get(Car::class);

        self::assertInstanceOf(Car::class, $car);
        self::assertSame('V8', $car->engine->describe());
    }

    public function test_it_falls_back_to_a_default_value_when_a_parameter_cannot_be_type_resolved(): void
    {
        $container = new Container();

        $result = $container->get(WithDefaultValue::class);

        self::assertSame('default', $result->label);
    }

    public function test_it_resolves_an_unbound_nullable_dependency_to_null(): void
    {
        $container = new Container();

        $result = $container->get(WithNullableDependency::class);

        self::assertNull($result->dependency);
    }

    public function test_it_throws_a_container_exception_for_an_unresolvable_parameter(): void
    {
        $container = new Container();

        $this->expectException(ContainerExceptionInterface::class);

        $container->get(Unresolvable::class);
    }

    public function test_it_detects_a_circular_dependency(): void
    {
        $container = new Container();

        $this->expectException(ContainerExceptionInterface::class);

        $container->get(CircularA::class);
    }

    public function test_it_resolves_a_group_of_tagged_services_in_registration_order(): void
    {
        $container = new Container();
        $container->set('engine.v8', fn () => new V8Engine());
        $container->set('engine.electric', fn () => new ElectricEngine());
        $container->tag('engines', 'engine.v8');
        $container->tag('engines', 'engine.electric');

        $engines = $container->tagged('engines');

        self::assertCount(2, $engines);
        self::assertSame('V8', $engines[0]->describe());
        self::assertSame('Electric', $engines[1]->describe());
    }

    public function test_tagged_returns_an_empty_array_for_an_unknown_tag(): void
    {
        $container = new Container();

        self::assertSame([], $container->tagged('nothing-registered'));
    }

    public function test_contextual_binding_applies_only_to_the_named_consumer(): void
    {
        $container = new Container();
        $container->set(EngineInterface::class, fn () => new V8Engine());
        $container->whenFor(Car::class, EngineInterface::class, fn () => new ElectricEngine());

        $car = $container->get(Car::class);
        $global = $container->get(EngineInterface::class);

        self::assertSame('Electric', $car->engine->describe());
        self::assertSame('V8', $global->describe());
    }

    public function test_warm_recipes_for_includes_the_seed_class(): void
    {
        $container = new Container();

        $recipes = $container->warmRecipesFor([V8Engine::class]);

        self::assertArrayHasKey(V8Engine::class, $recipes);
        self::assertSame([], $recipes[V8Engine::class]);
    }

    public function test_warm_recipes_for_follows_a_transitive_class_typed_dependency(): void
    {
        $container = new Container();

        $recipes = $container->warmRecipesFor([Car::class]);

        self::assertArrayHasKey(Car::class, $recipes);
        self::assertSame('engine', $recipes[Car::class][0]['name']);
        self::assertSame(EngineInterface::class, $recipes[Car::class][0]['typeName']);
        // EngineInterface is an interface, not a concrete class — class_exists()
        // is false for it, so the queue naturally stops there.
        self::assertArrayNotHasKey(EngineInterface::class, $recipes);
    }

    public function test_warm_recipes_for_skips_a_class_bound_to_an_explicit_factory(): void
    {
        $container = new Container();
        $container->set(V8Engine::class, fn () => new V8Engine());

        $recipes = $container->warmRecipesFor([V8Engine::class]);

        self::assertArrayNotHasKey(V8Engine::class, $recipes);
    }

    public function test_a_container_built_with_precompiled_recipes_never_reflects_a_covered_class(): void
    {
        $recipes = [V8Engine::class => []];
        $container = new Container($recipes);

        self::assertInstanceOf(V8Engine::class, $container->get(V8Engine::class));
    }

    public function test_a_precompiled_recipe_resolves_dependencies_the_same_way_live_reflection_would(): void
    {
        $warmer = new Container();
        $recipes = $warmer->warmRecipesFor([Car::class]);

        $container = new Container($recipes);
        $container->set(EngineInterface::class, fn () => new V8Engine());

        $car = $container->get(Car::class);

        self::assertSame('V8', $car->engine->describe());
    }
}
