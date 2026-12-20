<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

use Spider\Security\Auth\Identity;
use Spider\Security\Auth\RoleAwareIdentity;

/**
 * RBAC baseline (docs/auth-toolkit-spec.md §6): grants an action when $who
 * holds at least one of the roles configured for it. Function-level
 * (anti-BFLA) by nature — it gates the action itself, not a specific
 * resource instance. Deny-by-default: an action with no configured roles,
 * or an Identity that isn't role-aware, is denied.
 */
class RolePolicy implements PolicyInterface
{
    /** @param array<string, list<string>> $rolesByAction Action => roles permitted to perform it. */
    public function __construct(private readonly array $rolesByAction)
    {
    }

    /** A guest has no roles, so null is always denied. */
    public function allows(?Identity $who, string $action, object|string $resource): bool
    {
        if (!$who instanceof RoleAwareIdentity) {
            return false;
        }

        $allowedRoles = $this->rolesByAction[$action] ?? [];

        return array_intersect($allowedRoles, $who->roles()) !== [];
    }
}
