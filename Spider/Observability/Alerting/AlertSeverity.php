<?php

declare(strict_types=1);

namespace Spider\Observability\Alerting;

enum AlertSeverity
{
    /** Likely compromise or active abuse — page someone now. */
    case Critical;
    /** Worth a human's attention, not necessarily urgent. */
    case Warning;
}
