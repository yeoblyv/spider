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
![php](https://img.shields.io/badge/php-%3E%3D8.2-777bb4)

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

- **PHP**: `>= 8.2`
- **Extensions**: `ext-pdo`, `ext-sodium`, `ext-mbstring`
- **Composer**: `2.x`

Because Spider has no hidden OS dependencies, it will behave identically on any supported platform provided these requirements are met.

## Creating a project

Spider does not yet publish a separate application-skeleton package — a project starts as a clone of this repository, which is itself both the framework source and a runnable application shell. For the shortest path to a running instance, see Quickstart [R1]; this page covers the fuller installation and configuration detail.

```bash
git clone https://github.com/yeoblyv/spider.git my-app
cd my-app
composer install
```

## Directory structure

```text
my-app/
├── Spider/          # Framework source (Spider\ namespace)
├── Private/
│   ├── App/         # Application code (App\ namespace): controllers, views
│   ├── Configs/      # config.ini / conf.json
│   ├── Lang/         # Translation message files, one directory per locale
│   ├── Plugins/      # Plugin registrations
│   ├── Storage/      # Local filesystem uploads (Spider\Filesystem\LocalFilesystem)
│   ├── Cache/        # Route/config/container cache, gitignored
│   └── Logs/         # Application logs, gitignored
├── Public/           # Web root — point your server here
│   ├── index.php     # HTTP front controller
│   └── static/       # Static assets
├── deploy/           # Portable nginx/Apache config templates (see scripts/)
├── scripts/          # setup-nginx.sh / setup-apache.sh render deploy/ templates
│                      #   into the local web server's own config directory
├── tests/            # PHPUnit suite, mirrors Spider/
├── bin/spider        # Console entry point
├── bootstrap.php     # Shared container wiring for Public/index.php and bin/spider
├── .env              # Environment variables (git-ignored)
└── composer.json
```

## Configuration

Spider uses environment variables for environment-specific configuration, keeping secrets out of version control.

1. Copy `.env.example` to `.env`.
2. Generate an application key and set `APP_KEY`: `php -r "echo base64_encode(random_bytes(32));"`.
3. Fill in your database credentials.

```ini title=".env"
APP_ENV=dev          # dev | prod
APP_DEBUG=true       # false in production
LOG_LEVEL=debug      # production should use warning or above
APP_KEY=

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=spider
DB_USER=root
DB_PASS=
```

## See also

- [Quickstart](./quickstart.md)
- [Kernel Architecture](../architecture/kernel.md)

## References

- [R1]: ./quickstart.md#overview "Quickstart — Overview"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
