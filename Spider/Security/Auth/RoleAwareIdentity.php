<?php

declare(strict_types=1);

namespace Spider\Security\Auth;

/** An Identity that can also report its RBAC roles, for policies built on {@see \Spider\Security\Authorization\RolePolicy}. Optional — most of the toolkit works with plain Identity. */
interface RoleAwareIdentity extends Identity
{
    /** @return list<string> */
    public function roles(): array;
}
