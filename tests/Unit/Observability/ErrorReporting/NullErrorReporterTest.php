<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\ErrorReporting;

use PHPUnit\Framework\TestCase;
use Spider\Observability\ErrorReporting\NullErrorReporter;

final class NullErrorReporterTest extends TestCase
{
    public function test_report_does_nothing_and_never_throws(): void
    {
        (new NullErrorReporter())->report(new \RuntimeException('boom'), ['a' => 1]);

        $this->addToAssertionCount(1);
    }
}
