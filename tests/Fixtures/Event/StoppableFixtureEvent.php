<?php

declare(strict_types=1);

namespace Tests\Fixtures\Event;

use Psr\EventDispatcher\StoppableEventInterface;

/** A stoppable event that counts how often the dispatcher asked whether it is stopped. */
final class StoppableFixtureEvent implements StoppableEventInterface
{
    /** @var list<string> */
    public array $calls = [];
    public int $stopChecks = 0;
    private bool $stopped = false;

    public function stop(): void
    {
        $this->stopped = true;
    }

    public function isPropagationStopped(): bool
    {
        $this->stopChecks++;

        return $this->stopped;
    }
}
