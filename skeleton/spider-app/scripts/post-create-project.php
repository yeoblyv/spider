<?php

declare(strict_types=1);

/*
 * Runs once after `composer create-project`: creates .env from .env.example
 * and fills an empty APP_KEY and APP_PEPPER with 32 random bytes each,
 * base64-encoded. An existing .env is never touched.
 */

$root = dirname(__DIR__);
$env = $root . DIRECTORY_SEPARATOR . '.env';
$example = $root . DIRECTORY_SEPARATOR . '.env.example';

if (is_file($env)) {
    fwrite(STDOUT, ".env already exists; left unchanged.\n");
    exit(0);
}
if (!is_file($example)) {
    fwrite(STDERR, ".env.example is missing; cannot create .env.\n");
    exit(1);
}

$contents = (string) file_get_contents($example);
$key = base64_encode(random_bytes(32));
$contents = (string) preg_replace('/^APP_KEY=[ \t]*$/m', 'APP_KEY=' . $key, $contents, 1, $replaced);
$pepper = base64_encode(random_bytes(32));
$contents = (string) preg_replace('/^APP_PEPPER=[ \t]*$/m', 'APP_PEPPER=' . $pepper, $contents, 1);

if (file_put_contents($env, $contents) === false) {
    fwrite(STDERR, "Could not write .env.\n");
    exit(1);
}
@chmod($env, 0600);

fwrite(STDOUT, $replaced === 1 ? "Created .env with a new APP_KEY and APP_PEPPER.\n" : "Created .env; set APP_KEY yourself.\n");
