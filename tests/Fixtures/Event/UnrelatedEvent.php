<?php

declare(strict_types=1);

namespace Tests\Fixtures\Event;

/** An event no BaseEvent or TaggedEvent listener may receive. */
final class UnrelatedEvent
{
}
