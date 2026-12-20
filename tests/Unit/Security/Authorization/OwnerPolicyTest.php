<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authorization;

use PHPUnit\Framework\TestCase;
use Spider\Security\Authorization\OwnerPolicy;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Authorization\FakePost;

final class OwnerPolicyTest extends TestCase
{
    public function test_the_owner_is_granted_a_configured_action(): void
    {
        $policy = new OwnerPolicy(['update']);

        self::assertTrue($policy->allows(new TestIdentity('1'), 'update', new FakePost('1')));
    }

    public function test_a_non_owner_is_denied(): void
    {
        $policy = new OwnerPolicy(['update']);

        self::assertFalse($policy->allows(new TestIdentity('2'), 'update', new FakePost('1')));
    }

    public function test_an_unconfigured_action_is_denied_even_for_the_owner(): void
    {
        $policy = new OwnerPolicy(['update']);

        self::assertFalse($policy->allows(new TestIdentity('1'), 'delete', new FakePost('1')));
    }

    public function test_ownership_is_never_inferred_from_a_client_supplied_id_only_the_resource_instance(): void
    {
        // Same "id" as the owner, but not the resource itself — must not authorize.
        $policy = new OwnerPolicy(['update']);

        self::assertFalse($policy->allows(new TestIdentity('1'), 'update', FakePost::class));
    }

    public function test_owner_ids_of_different_scalar_types_still_match(): void
    {
        $policy = new OwnerPolicy(['update']);

        self::assertTrue($policy->allows(new TestIdentity(1), 'update', new FakePost('1')));
    }

    public function test_a_guest_is_denied_every_action(): void
    {
        $policy = new OwnerPolicy(['view', 'update', 'delete']);

        foreach (['view', 'update', 'delete', 'unknown'] as $action) {
            self::assertFalse($policy->allows(null, $action, new FakePost('1')), $action);
            self::assertFalse($policy->allows(null, $action, FakePost::class), $action);
        }
    }
}
