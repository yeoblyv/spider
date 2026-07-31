<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

use Spider\Security\Auth\Identity;

/**
 * The single, deny-by-default authorization enforcement point
 * (docs/auth-toolkit-spec.md §6: "complete mediation" — every access
 * decision, web or API, flows through here). A resource type with no
 * registered policy is denied, not merely unchecked.
 */
final class Gate
{
    /** @var array<class-string, PolicyInterface> */
    private array $policies = [];

    /** @param class-string $resourceClass */
    public function register(string $resourceClass, PolicyInterface $policy): void
    {
        $this->policies[$resourceClass] = $policy;
    }

    public function allows(Identity $who, string $action, object|string $resource): bool
    {
        $policy = $this->policies[$this->resourceClass($resource)] ?? null;

        return $policy !== null && $policy->allows($who, $action, $resource);
    }

    public function denies(Identity $who, string $action, object|string $resource): bool
    {
        return !$this->allows($who, $action, $resource);
    }

    /** @throws AuthorizationException When $who is not permitted $action on $resource. */
    public function authorize(Identity $who, string $action, object|string $resource): void
    {
        if (!$this->allows($who, $action, $resource)) {
            throw new AuthorizationException("Not authorized to \"{$action}\" this resource.");
        }
    }

    /** @return class-string */
    private function resourceClass(object|string $resource): string
    {
        return is_string($resource) ? $resource : $resource::class;
    }
}
