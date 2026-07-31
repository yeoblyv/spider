<?php

declare(strict_types=1);

namespace Spider\Database\Migration;

enum MigrationStatus
{
    case Applied;
    case Pending;
}
