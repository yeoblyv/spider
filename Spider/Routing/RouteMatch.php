<?php

declare(strict_types=1);

namespace Spider\Routing;

/** A route and the parameters captured for one request.
 *
 * @since 1.0.0
 */
final readonly class RouteMatch
{
    /** @param array<string, string|null> $params */
    public function __construct(private Route $route, private array $params)
    {
    }

    /** @since 1.0.0 */
    public function getRoute(): Route
    {
        return $this->route;
    }

    /** @return array<string, string|null>
     *  @since 1.0.0
     */
    public function getParams(): array
    {
        return $this->params;
    }
}
