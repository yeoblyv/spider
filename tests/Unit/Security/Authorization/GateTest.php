<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authorization;

use PHPUnit\Framework\TestCase;
use Spider\Security\Authorization\AuthorizationException;
use Spider\Security\Authorization\Gate;
use Spider\Security\Authorization\OwnerPolicy;
use Tests\Fixtures\Security\Audit\InMemoryAuditLogger;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Authorization\FakePost;
use Tests\Fixtures\Security\Authorization\PublicReadPolicy;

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

    public function test_a_denied_authorization_is_audited_and_allowed_checks_are_not(): void
    {
        $audit = new InMemoryAuditLogger();
        $gate = new Gate($audit);
        $gate->register(FakePost::class, new OwnerPolicy(['update']));

        $gate->allows(new TestIdentity('2'), 'update', new FakePost('1'));
        $gate->authorize(new TestIdentity('1'), 'update', new FakePost('1'));
        try {
            $gate->authorize(new TestIdentity('2'), 'update', new FakePost('1'));
            self::fail('The second identity does not own the post.');
        } catch (AuthorizationException) {
        }

        self::assertSame(['authz.denied'], $audit->actions());
        $event = $audit->events()[0];
        self::assertSame('2', $event['actor']?->id());
        self::assertSame(FakePost::class, $event['resource']);
        self::assertSame(['action' => 'update'], $event['context']);
    }

    public function test_a_guest_is_denied_a_resource_with_no_registered_policy(): void
    {
        $gate = new Gate();

        self::assertFalse($gate->allows(null, 'view', FakePost::class));
        self::assertFalse($gate->allows(null, 'view', new FakePost('1')));
    }

    public function test_a_guest_reaches_the_registered_policy(): void
    {
        $gate = new Gate();
        $policy = new PublicReadPolicy();
        $gate->register(FakePost::class, $policy);

        self::assertTrue($gate->allows(null, 'view', FakePost::class));
        self::assertFalse($gate->allows(null, 'edit', FakePost::class));
        self::assertTrue($gate->denies(null, 'edit', new FakePost('1')));
        self::assertSame([null, null, null], $policy->askedFor);
    }

    public function test_authorize_throws_for_a_denied_guest_and_audits_it_without_an_actor(): void
    {
        $audit = new InMemoryAuditLogger();
        $gate = new Gate($audit);
        $gate->register(FakePost::class, new PublicReadPolicy());

        $gate->authorize(null, 'view', new FakePost('1'));
        try {
            $gate->authorize(null, 'edit', new FakePost('secret-owner'));
            self::fail('A guest may not edit.');
        } catch (AuthorizationException $e) {
            self::assertSame('Not authorized to "edit" this resource.', $e->getMessage());
        }

        self::assertSame(['authz.denied'], $audit->actions());
        self::assertNull($audit->events()[0]['actor']);
    }
}
