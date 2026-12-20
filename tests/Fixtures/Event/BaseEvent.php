<?php

declare(strict_types=1);

namespace Tests\Fixtures\Event;

/** An event whose listeners append their names to $calls. */
class BaseEvent
{
    /** @var list<string> */
    public array $calls = [];
}
