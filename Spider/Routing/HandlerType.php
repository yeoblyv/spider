<?php

declare(strict_types=1);

namespace Spider\Routing;

/** The kind of handler attached to a route.
 *
 * @since 1.0.0
 */
enum HandlerType: string
{
    case File = 'file';
    case Redirect = 'redirect';
    case Callback = 'callback';
    case Controller = 'controller';
}
