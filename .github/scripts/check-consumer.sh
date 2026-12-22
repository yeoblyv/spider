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
        PACKAGE_NAME="$package_name" php <<'PHP'
<?php

declare(strict_types=1);

require 'vendor/autoload.php';

$psr4 = require 'vendor/composer/autoload_psr4.php';
if (array_key_exists('App\\', $psr4)) {
    throw new RuntimeException('The framework package must not register the App namespace in consumers.');
}
if (class_exists('App\\Controllers\\SearchController')) {
    throw new RuntimeException('Sample application classes must not be loadable from the framework package.');
}
$installed = 'vendor/' . getenv('PACKAGE_NAME');
foreach (['Private', 'Public', 'bootstrap.php', 'deploy', 'skeleton', 'bin'] as $entry) {
    if (file_exists($installed . '/' . $entry)) {
        throw new RuntimeException("The installed framework package must not contain {$entry}.");
    }
}

if (Composer\InstalledVersions::isInstalled('predis/predis')) {
    throw new RuntimeException('Predis must stay optional in a production install.');
}

$factory = new Spider\Http\Factory\ServerRequestFactory();
$request = $factory->createServerRequest('GET', 'https://example.test/health');
$routes = new Spider\Routing\RouteCollection();
$route = Spider\Routing\Route::controller(Spider\Http\HttpMethod::GET, '/health', Spider\Http\Health\HealthController::class, 'health');
$routes->add($route);
$router = new Spider\Routing\Router($routes);
if ($router->match($request->getMethod(), $request->getUri()->getPath())?->getRoute() !== $route) {
    throw new RuntimeException('The installed framework could not match the health route.');
}
PHP
    )
done
