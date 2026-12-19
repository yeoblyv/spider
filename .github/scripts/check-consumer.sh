#!/usr/bin/env bash

set -euo pipefail

export COMPOSER_ROOT_VERSION=dev-main

work_dir=$(mktemp -d)
trap 'rm -rf -- "$work_dir"' EXIT
package_dir="$work_dir/package"
mkdir "$package_dir"
git archive HEAD | tar -xf - -C "$package_dir"

package_name=$(composer --working-dir="$package_dir" config name)
for resolution in lowest latest; do
    consumer_dir="$work_dir/$resolution"
    mkdir "$consumer_dir"
    cat > "$consumer_dir/composer.json" <<JSON
{
    "name": "spider/consumer-smoke-test",
    "repositories": [
        {
            "type": "path",
            "url": "../package",
            "options": {"symlink": false, "versions": {"$package_name": "dev-main"}}
        }
    ],
    "require": {"$package_name": "dev-main"}
}
JSON

    update_args=(update --no-dev --no-interaction --prefer-dist)
    if [[ "$resolution" == lowest ]]; then
        update_args+=(--prefer-lowest --prefer-stable)
    fi

    printf 'Checking consumer installation with %s dependency versions.\n' "$resolution"
    (
        cd "$consumer_dir"
        composer "${update_args[@]}"
        composer check-platform-reqs --no-dev
        composer audit --locked
        php <<'PHP'
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

if (Composer\InstalledVersions::isInstalled('predis/predis')) {
    throw new RuntimeException('Predis must stay optional in a production install.');
}

$factory = new Spider\Http\Factory\ServerRequestFactory();
$request = $factory->createServerRequest('GET', 'https://example.test/health');
$routes = new Spider\Routing\RouteCollection();
$route = Spider\Routing\Route::controller(Spider\Http\HttpMethod::GET, '/health', Spider\Http\Health\HealthController::class, 'health');
$routes->add($route);
$router = new Spider\Routing\Router($routes);
if ($router->match($request->getMethod(), $request->getUri()->getPath()) !== $route) {
    throw new RuntimeException('The installed framework could not match the health route.');
}
PHP
    )
done
