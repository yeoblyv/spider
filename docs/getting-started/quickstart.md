---
id: getting-started.quickstart
title: Quickstart
slug: /getting-started/quickstart
category: Getting Started
since: 1.0.0
status: draft
---

[Docs](../README.md) / [Getting Started](./README.md) / **Quickstart**

# Quickstart

![status](https://img.shields.io/badge/status-draft-9e9e9e)
![since](https://img.shields.io/badge/since-1.0.0-5b4fe0)
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)

This page provides the shortest path to a running Spider project. Follow these steps to clone the repository, install dependencies, and start the development server.

## On this page

- [Overview](#overview)
- [Usage](#usage)
- [See also](#see-also)
- [References](#references)

---

## Overview

Spider is a small framework built on standard PSR components. You can run it on any supported runtime (like PHP-FPM, RoadRunner, or the built-in PHP development server) without complex setup.

## Usage

```bash
composer create-project yeoblyv/spider-skeleton my-app
cd my-app
php -S localhost:8000 -t Public Public/index.php
```

Until the first release is on Packagist, follow [Installation](./installation.md#creating-a-project) to create the project from a clone.

Visit `http://localhost:8000` in your browser. The welcome page links to a sign-in form, the sample search page and the API health check (`/api/v1/health`); none of them needs a database.

The sample search page reads an `articles` table. To try it, set the `DB_*` values in `.env`, create the MySQL database, then load the schema and the sample rows:

```bash
php bin/spider migrate
php bin/spider db:seed
```

Then open `http://localhost:8000/search?q=Spider`.

## See also

- [Installation](./installation.md)
- [Kernel Architecture](../architecture/kernel.md)

## References

- [R1]: ../architecture/kernel.md#overview "Kernel — Overview"

## Changelog

- `1.0.0` — Initial version.

[Changelog]: ../../CHANGELOG.md
