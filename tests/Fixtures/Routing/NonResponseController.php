<?php

declare(strict_types=1);

namespace Tests\Fixtures\Routing;

/** An action that breaks the contract by returning something other than a response. */
final class NonResponseController
{
    public function show(): string
    {
        return 'not a response';
    }
}
