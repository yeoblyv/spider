<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

use Spider\Security\Auth\Identity;

/**
 * One resource type's access rules (docs/auth-toolkit-spec.md §6, §9).
 * $resource is an object instance for an object-level check (anti-BOLA/IDOR
 * — ownership/permission verified against that specific instance) or a
 * class-string for a function-level check with no instance yet (anti-BFLA,
 * e.g. "can create a Post at all").
 *
 * An implementation should return false for any action it does not
 * explicitly recognize — {@see Gate} already denies unregistered resource
 * types, but a policy covering only some actions of its resource type must
 * keep that same deny-by-default posture for the rest.
 */
interface PolicyInterface
{
    public function allows(Identity $who, string $action, object|string $resource): bool;
}
