---
id: getting-started.installation
title: Installation
slug: /getting-started/installation
category: Getting Started
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Getting Started](./README.md) / **Installation**

# Installation

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)

This page covers the requirements and steps to install Spider and set up a local development environment. Spider is designed to run everywhere, providing first-class support for Linux, macOS, and Windows.

## On this page

- [Prerequisites](#prerequisites)
- [Creating a project](#creating-a-project)
- [Directory structure](#directory-structure)
- [Configuration](#configuration)
- [See also](#see-also)
- [References](#references)

---

## Prerequisites

Before installing Spider, ensure your environment meets the following requirements:

- **PHP**: `>= 8.3`
- **Extensions**: `ext-pdo`, `ext-sodium`, `ext-mbstring`
- **Composer**: `2.x`

Because Spider has no hidden OS dependencies, it will behave identically on any supported platform provided these requirements are met.

## Creating a project

The framework is the Composer library `yeoblyv/spider`. An application starts from the `yeoblyv/spider-skeleton` project, which requires the library and holds everything that belongs to your application. For the shortest path to a running instance, see Quickstart [R1]; this page covers the fuller installation and configuration detail.

```bash
composer create-project yeoblyv/spider-skeleton my-app
cd my-app
```

`create-project` copies `.env.example` to `.env` and fills `APP_KEY` and `APP_PEPPER` with fresh random values. Framework updates come through `composer update yeoblyv/spider` and never touch your application files.

Until the first release is published on Packagist, create the project from a clone of the framework repository:

```bash
git clone https://github.com/yeoblyv/spider.git
cp -R spider/skeleton/spider-app my-app
cd my-app
composer config repositories.spider '{"type": "path", "url": "../spider", "options": {"versions": {"yeoblyv/spider": "1.0.0"}}}'
composer update
composer run-script post-create-project-cmd
```

## Directory structure

```text
my-app/
├── Private/
│   ├── App/          # Application code (App\ namespace): controllers, views
│   │   └── Database/
│   │       ├── Migrations/ # Application migration files
│   │       └── Seeders/    # Application seeder files
│   ├── Configs/      # config.ini / conf.json
│   ├── Lang/         # Translation message files, one directory per locale
│   ├── Storage/      # Local filesystem uploads, created on demand, git-ignored
│   ├── Cache/        # Route/config/container cache, created on demand, git-ignored
│   └── Logs/         # Application logs, created on demand, git-ignored
├── Public/           # Web root: point your server here
│   ├── assets/       # Stylesheets and other static files
│   └── index.php     # HTTP front controller
├── deploy/           # Portable nginx/Apache config templates (see scripts/)
├── scripts/          # setup-nginx.sh / setup-apache.sh render deploy/ templates
│                     #   into the local web server's own config directory;
│                     #   post-create-project.php writes .env on create-project
├── bin/spider        # Console entry point
├── bootstrap.php     # Returns the container shared by Public/index.php and bin/spider
├── vendor/           # Composer dependencies, including yeoblyv/spider (read-only at runtime)
├── .env              # Environment variables (git-ignored)
└── composer.json
```

## Configuration

Spider uses environment variables for environment-specific configuration, keeping secrets out of version control.

1. `create-project` creates `.env` from `.env.example` with a fresh `APP_KEY` and `APP_PEPPER`. Without it, copy the file yourself and set each of them to the output of `php -r "echo base64_encode(random_bytes(32));"`.
2. Fill in your database credentials.
3. Create the database before the first migration:

```sql
CREATE DATABASE spider CHARACTER SET utf8mb4;
```

4. Apply the framework and application schema:

```bash
php bin/spider migrate
```

5. If the application defines seeders, load them with:

```bash
php bin/spider db:seed
```

Run `php bin/spider migrate` during deployment before switching traffic to the
new application version. Migrations are tracked in the database and a second
run is safe when no new migration files are pending.

```ini title=".env"
APP_ENV=dev          # required: dev | prod
APP_DEBUG=true       # true | false; must be false when APP_ENV=prod
LOG_LEVEL=debug      # PSR-3 level; defaults to warning in prod, debug in dev
APP_KEY=             # required: base64, at least 32 bytes
APP_PREVIOUS_KEYS=   # optional: old keys after a rotation, comma-separated
APP_PEPPER=          # base64, at least 32 bytes; needed to hash passwords
TRUSTED_PROXIES=     # optional: your load balancers, e.g. 10.0.0.0/8

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=spider
DB_USER=root
DB_PASS=
DB_SOCKET=           # optional: Unix socket, replaces DB_HOST and DB_PORT
DB_SSL_CA=           # optional: CA file of the server certificate; turns on TLS
DB_SSL_VERIFY=true   # verify the server certificate against DB_SSL_CA
DB_PERSISTENT=false  # keep connections open between requests

MAIL_HOST=           # optional: without it, mail is logged instead of sent
MAIL_PORT=587
MAIL_ENCRYPTION=starttls  # starttls | tls | ssl | none
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_HELO_DOMAIN=localhost
```

The application refuses to start without a valid runtime environment. The
console prints `Configuration error:` with the variable and its accepted values
and exits 1; the web front controller answers a plain `500 Internal Server
Error`.

- `APP_ENV` is required and must be exactly `dev` or `prod`.
- `APP_DEBUG` accepts `true`/`false`, `1`/`0`, `yes`/`no` or `on`/`off`. Unset means
  `false`. When true, error pages show the exception; it is rejected in `prod`.
- `LOG_LEVEL` accepts the PSR-3 names (`debug` through `emergency`) and the
  aliases `warn`, `err`, `crit` and `emerg`, in any case. Unset means `warning`
  in `prod` and `debug` in `dev`.

- `APP_KEY` is required: base64 (an optional `base64:` prefix is allowed) of at
  least 32 bytes. It protects tokens, recovery codes, signatures and encrypted
  data. To rotate it, see [Rotating the application key](../architecture/auth.md#rotating-the-application-key).
- `APP_PREVIOUS_KEYS` lists earlier keys, comma-separated, that must stay
  readable after a rotation.
- `APP_PEPPER` (base64, at least 32 bytes) is read only when passwords are
  hashed. Never change it: a new pepper invalidates every stored password hash.

- `TRUSTED_PROXIES` lists the load balancers or reverse proxies in front of the
  application, as IP addresses and CIDR ranges separated by commas. Only when
  the direct peer is one of them are `X-Forwarded-For` (the client address used
  by rate limits and login throttles) and `X-Forwarded-Proto` (the request
  scheme) believed; from anyone else these headers are ignored. Empty, the
  default, trusts no proxy. List only your own proxies and never `0.0.0.0/0`,
  which is rejected. The RFC 7239 `Forwarded` header and `X-Forwarded-Host` are
  not used.

`.env` must be saved as UTF-8; a byte order mark is ignored.

In production, also set `display_errors = Off` and `expose_php = Off` in
`php.ini`. The front controller turns error display off at runtime, but
`expose_php` can only be changed in `php.ini`.

### Database connection

- `DB_SOCKET` connects through the Unix socket of a server on the same
  machine instead of TCP; `DB_HOST` and `DB_PORT` are then not used. Unix
  sockets are available on Linux and macOS.
- `DB_SSL_CA` is the path of the CA certificate file that signed the MySQL
  server's certificate. Setting it turns on TLS. With `DB_SSL_VERIFY` true,
  the default, the connection fails unless the server certificate is signed
  by that CA and is valid for `DB_HOST`. `DB_SSL_VERIFY=false` still encrypts
  but accepts any certificate, so use it only for testing. Without `DB_SSL_CA`
  the connection is not encrypted and `DB_SSL_VERIFY` has no effect.
- `DB_PERSISTENT` (default `false`) keeps a connection open for the next
  request served by the same PHP process. With PHP-FPM every worker then
  holds one connection, so MySQL's `max_connections` must exceed the number
  of workers on all application servers. A persistent connection carries its
  session state (user variables, temporary tables, named locks) into the next
  request; see [Persistence](../architecture/persistence.md#connection-options).

`DB_SSL_VERIFY` and `DB_PERSISTENT` accept `true`/`false`, `1`/`0`, `yes`/`no`
or `on`/`off`.

### Mail

Without `MAIL_HOST`, sent mail is written to the application log. With it,
mail goes to that SMTP server:

- `MAIL_PORT` defaults to `587`.
- `MAIL_ENCRYPTION` is `starttls` (the default, usually port 587), `tls` or
  `ssl` (implicit TLS from the first byte, usually port 465), or `none`, in
  any case; any other value is rejected. In Spider `tls` means implicit TLS on
  port 465. Some other frameworks and mail providers use `tls` for STARTTLS on
  port 587; for that, set `starttls`. A server that does not accept STARTTLS
  fails the send; the mailer never falls back to plaintext.
- `MAIL_USERNAME` and `MAIL_PASSWORD` log in with `AUTH LOGIN`. Credentials
  are sent only over TLS. With `MAIL_ENCRYPTION=none` they are refused unless
  `MAIL_HOST` is `localhost`, `127.0.0.1` or `::1`, a relay on the same
  machine.
- `MAIL_HELO_DOMAIN` (default `localhost`) is the host name announced in
  `EHLO` and used in `Message-ID` headers. Set it to the public host name of
  the server; some relays reject `localhost`.

## Behind a load balancer

A TLS-terminating load balancer or reverse proxy talks to the application over
plain HTTP, so without `TRUSTED_PROXIES` every request looks like it comes from
the proxy, over `http`. Set `TRUSTED_PROXIES` to the proxy addresses to restore
the real client address and scheme.

`TRUSTED_PROXIES` also decides whose `X-Request-Id` and `traceparent` the
application keeps. From a trusted proxy they are kept, so logs and traces line
up across services; from anyone else they are replaced with fresh values. A
service that calls the application directly and should keep its request id
needs its address in `TRUSTED_PROXIES` too.

With nginx in front of PHP-FPM you can instead let nginx resolve the client
address itself and pass it on as `REMOTE_ADDR`; then `TRUSTED_PROXIES` stays
empty:

```nginx
set_real_ip_from 10.0.0.0/8;   # your load balancers
real_ip_header X-Forwarded-For;
real_ip_recursive on;
```

## Apache with PHP-FPM

For Apache with PHP-FPM, enable `mod_rewrite`, `mod_proxy` and
`mod_proxy_fcgi` and configure the PHP-FPM handler. The shipped `Public/.htaccess`
forwards the `Authorization` header and works with `AllowOverride FileInfo`.
The virtual-host template additionally sets `CGIPassAuth On` (Apache 2.4.13+).
Keep `CGIPassAuth` in the virtual host, because using it in `.htaccess` requires
`AllowOverride AuthConfig`.

## See also

- [Quickstart](./quickstart.md)
- [Kernel Architecture](../architecture/kernel.md)

## References

- [R1]: ./quickstart.md#overview "Quickstart — Overview"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
