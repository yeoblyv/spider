<?php

declare(strict_types=1);

namespace Spider\Routing;

final class HandlerType
{
    public const SERVER     = 1 << 0; // include PHP file
    public const REDIRECT   = 1 << 1; // Location + status
    public const CALLBACK   = 1 << 2; // invoke callable
    public const CONTROLLER = 1 << 3; // MVC: "FQCN@method"
}
