<?php

declare(strict_types=1);

namespace Tests\Fixtures\Event;

/** A subclass event that also implements an interface. */
final class ChildEvent extends BaseEvent implements TaggedEvent
{
}
