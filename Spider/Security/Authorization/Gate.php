<?php

declare(strict_types=1);

namespace Spider\Security\Authorization;

use Spider\Security\Audit\AuditLoggerInterface;
use Spider\Security\Audit\NullAuditLogger;
use Spider\Security\Auth\Identity;

/**
 * The single, deny-by-default authorization enforcement point
 * (docs/auth-toolkit-spec.md §6: "complete mediation" — every access
 * decision, web or API, flows through here). A resource type with no
 * registered policy is denied, not merely unchecked.
 *
 * A null identity is a guest. The Gate passes guests to the registered
 * policy like anyone else, so a policy can allow public reads; it does not
 * decide for them itself.
 */
final class Gate
{
    /** @var array<class-string, PolicyInterface> */
    private array $policies = [];

    private readonly AuditLoggerInterface $audit;

    /** @param AuditLoggerInterface|null $audit Receives an 'authz.denied' event for every denied authorize(). */
    public function __construct(?AuditLoggerInterface $audit = null)
    {
        $this->audit = $audit ?? new NullAuditLogger();
    }

    /** @param class-string $resourceClass */
    public function register(string $resourceClass, PolicyInterface $policy): void
    {
        $this->policies[$resourceClass] = $policy;
    }

    public function allows(?Identity $who, string $action, object|string $resource): bool
    {
        $policy = $this->policies[$this->resourceClass($resource)] ?? null;

        return $policy !== null && $policy->allows($who, $action, $resource);
    }

    public function denies(?Identity $who, string $action, object|string $resource): bool
    {
        return !$this->allows($who, $action, $resource);
    }

    /** @throws AuthorizationException When $who, or a guest for null, is not permitted $action on $resource. */
    public function authorize(?Identity $who, string $action, object|string $resource): void
    {
        if (!$this->allows($who, $action, $resource)) {
            $this->audit->log('authz.denied', $who, $this->resourceClass($resource), ['action' => $action]);
            throw new AuthorizationException("Not authorized to \"{$action}\" this resource.");
        }
    }

    /** @return class-string */
    private function resourceClass(object|string $resource): string
    {
        return is_string($resource) ? $resource : $resource::class;
    }
}
