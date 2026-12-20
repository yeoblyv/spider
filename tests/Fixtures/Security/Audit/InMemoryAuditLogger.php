<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Audit;

use Spider\Security\Audit\AuditLoggerInterface;
use Spider\Security\Auth\Identity;

/** Records every audit event for assertions. */
final class InMemoryAuditLogger implements AuditLoggerInterface
{
    /** @var list<array{action: string, actor: ?Identity, resource: string, context: array<string, mixed>}> */
    private array $events = [];

    public function log(string $action, ?Identity $actor, string $resource, array $context = []): void
    {
        $this->events[] = ['action' => $action, 'actor' => $actor, 'resource' => $resource, 'context' => $context];
    }

    /** @return list<array{action: string, actor: ?Identity, resource: string, context: array<string, mixed>}> */
    public function events(): array
    {
        return $this->events;
    }

    /** @return list<string> */
    public function actions(): array
    {
        return array_map(static fn (array $event): string => $event['action'], $this->events);
    }

    /** Everything recorded, as one string, for "never contains" assertions. */
    public function dump(): string
    {
        return (string) json_encode(array_map(static fn (array $event): array => [
            'action' => $event['action'],
            'actor' => $event['actor']?->id(),
            'resource' => $event['resource'],
            'context' => $event['context'],
        ], $this->events));
    }
}
