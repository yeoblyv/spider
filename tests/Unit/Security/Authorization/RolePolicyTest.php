<?php

declare(strict_types=1);

namespace Tests\Unit\Security\Authorization;

use PHPUnit\Framework\TestCase;
use Spider\Security\Authorization\RolePolicy;
use Tests\Fixtures\Security\Auth\TestIdentity;
use Tests\Fixtures\Security\Auth\TestRoleAwareIdentity;
use Tests\Fixtures\Security\Authorization\FakePost;

final class RolePolicyTest extends TestCase
{
    public function test_an_identity_with_a_permitted_role_is_granted(): void
    {
        $policy = new RolePolicy(['publish' => ['editor', 'admin']]);

        self::assertTrue($policy->allows(new TestRoleAwareIdentity(roles: ['editor']), 'publish', FakePost::class));
    }

    public function test_an_identity_without_a_permitted_role_is_denied(): void
    {
        $policy = new RolePolicy(['publish' => ['editor', 'admin']]);

        self::assertFalse($policy->allows(new TestRoleAwareIdentity(roles: ['viewer']), 'publish', FakePost::class));
    }

    public function test_an_action_with_no_configured_roles_is_denied(): void
    {
        $policy = new RolePolicy(['publish' => ['editor']]);

        self::assertFalse($policy->allows(new TestRoleAwareIdentity(roles: ['admin']), 'archive', FakePost::class));
    }

    public function test_a_non_role_aware_identity_is_denied(): void
    {
        $policy = new RolePolicy(['publish' => ['editor']]);

        self::assertFalse($policy->allows(new TestIdentity('1'), 'publish', FakePost::class));
    }

    public function test_a_guest_is_denied_every_action(): void
    {
        $policy = new RolePolicy(['publish' => ['editor', 'admin'], 'view' => ['guest', 'viewer']]);

        foreach (['publish', 'view', 'unknown'] as $action) {
            self::assertFalse($policy->allows(null, $action, new FakePost('1')), $action);
        }
    }
}
