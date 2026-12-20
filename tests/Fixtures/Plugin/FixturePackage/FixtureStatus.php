<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin\FixturePackage;

/** The service FixturePlugin binds in register(). */
final class FixtureStatus
{
    public function __construct(public readonly string $value)
    {
    }
}
