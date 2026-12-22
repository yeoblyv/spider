<?php

declare(strict_types=1);

namespace Spider\Routing;

interface RouterInterface
{
    /** The matching route and request parameters, or null if none matches.
     *
     * @since 1.0.0
     */
    public function match(string $method, string $path): ?RouteMatch;

    /** @return list<string> Allowed method names for a routed path.
     *
     * @since 1.0.0
     */
    public function getAllowedMethods(string $path): array;
}
