<?php

declare(strict_types=1);

namespace Tests\Unit\Observability\Alerting;

use PHPUnit\Framework\TestCase;
use Spider\Observability\Alerting\AlertSeverity;
use Spider\Observability\Alerting\NullAlertNotifier;

final class NullAlertNotifierTest extends TestCase
{
    public function test_alert_does_not_throw_and_has_no_observable_effect(): void
    {
        (new NullAlertNotifier())->alert('test', AlertSeverity::Warning, ['a' => 1]);

        $this->expectNotToPerformAssertions();
    }
}
