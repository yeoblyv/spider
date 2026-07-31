<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authorization;

use PHPUnit\Framework\TestCase;
use Spider\Security\Authorization\AuthorizationException;
use Spider\Security\Authorization\Gate;
use Spider\Security\Authorization\OwnerPolicy;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Authorization\FakePost;

final class GateTest extends TestCase
{
    public function test_a_resource_type_with_no_registered_policy_is_denied(): void
    {
        $gate = new Gate();

        self::assertFalse($gate->allows(new TestIdentity('1'), 'update', new FakePost('1')));
    }

    public function test_a_registered_policy_is_consulted(): void
    {
        $gate = new Gate();
        $gate->register(FakePost::class, new OwnerPolicy(['update']));

        self::assertTrue($gate->allows(new TestIdentity('1'), 'update', new FakePost('1')));
        self::assertFalse($gate->allows(new TestIdentity('2'), 'update', new FakePost('1')));
    }

    public function test_denies_is_the_inverse_of_allows(): void
    {
        $gate = new Gate();
        $gate->register(FakePost::class, new OwnerPolicy(['update']));

        self::assertFalse($gate->denies(new TestIdentity('1'), 'update', new FakePost('1')));
        self::assertTrue($gate->denies(new TestIdentity('2'), 'update', new FakePost('1')));
    }

    public function test_authorize_throws_when_denied(): void
    {
        $gate = new Gate();
        $gate->register(FakePost::class, new OwnerPolicy(['update']));

        $this->expectException(AuthorizationException::class);
        $gate->authorize(new TestIdentity('2'), 'update', new FakePost('1'));
    }

    public function test_authorize_does_not_throw_when_allowed(): void
    {
        $gate = new Gate();
        $gate->register(FakePost::class, new OwnerPolicy(['update']));

        $gate->authorize(new TestIdentity('1'), 'update', new FakePost('1'));

        $this->addToAssertionCount(1);
    }

    public function test_a_function_level_class_string_resource_is_routed_to_the_same_policy(): void
    {
        $gate = new Gate();
        $gate->register(FakePost::class, new OwnerPolicy(['update']));

        // Not owned by anyone yet (no instance) — OwnerPolicy denies function-level checks.
        self::assertFalse($gate->allows(new TestIdentity('1'), 'update', FakePost::class));
    }
}
