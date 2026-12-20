# Spider

![status](https://img.shields.io/badge/status-1.0.0-2ea44f)
![php](https://img.shields.io/badge/php-%3E%3D8.3-777bb4)
![platforms](https://img.shields.io/badge/platforms-Linux%20%C2%B7%20macOS%20%C2%B7%20Windows-2ea44f)
![license](https://img.shields.io/badge/license-MIT-blue)

A small, security-first PHP framework: a PSR-oriented kernel, a middleware pipeline, a dependency container, and a native security toolkit — with secure defaults built in rather than bolted on.

> **Project status.** `1.0.0` is Spider's first stable release — the public API now follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html); see `UPGRADING.md` for the deprecation policy and support window. See the [execution plan](docs/execution-plan.md) for how it was built.

## Why Spider

- **Security by default.** Escaping on output, allow-listing on input, and safe defaults are part of the core, not an add-on. Design and threat model: [security specification](docs/security-and-api-spec.md).
- **Small, PSR-aligned core.** PSR-4/7/11/15 contracts, PSR-14 event dispatching, a middleware pipeline, and a dependency container, without a large framework to carry.
- **Runs everywhere.** First-class support for Linux, macOS, and Windows, verified in CI on all three.
- **Extensible.** Plugins are Composer packages of type `spider-plugin`: the application discovers the installed ones through Composer and runs their `register()` and `boot()` hooks. See the [plugin tutorial](docs/extending/plugin-tutorial.md).

For an honest account of what exists, what is missing, and what it will become, read the [capability register](docs/roadmap.md).

## Requirements

- PHP `>= 8.3`
- Extensions: `ext-pdo`, `ext-sodium`, `ext-mbstring`
- Composer 2.x

## Quickstart

```bash
composer create-project yeoblyv/spider-skeleton my-app
cd my-app                 # .env and APP_KEY are created for you
php -S localhost:8000 -t Public Public/index.php
```

Open <http://localhost:8000> for the welcome page. The sample search page
needs MySQL: set the `DB_*` values in `.env`, create the database, then load
the schema and the sample articles:

```bash
php bin/spider migrate
php bin/spider db:seed
```

The framework itself is the library `yeoblyv/spider`; your application starts
from the `yeoblyv/spider-skeleton` project. Until the first release is on
Packagist, see [Installation](docs/getting-started/installation.md#creating-a-project)
for creating a project from a clone of this repository.

To work on the framework itself, clone this repository and run
`composer install`; the sample application lives in `skeleton/spider-app/`.

## Documentation

Full documentation lives in [`docs/`](docs/README.md). Start with:

- [Documentation home](docs/README.md)
- [Execution plan — from here to 1.0](docs/execution-plan.md)
- [Development plan & capability register](docs/roadmap.md)

## Contributing

Contributions are welcome. Please read [CONTRIBUTING.md](CONTRIBUTING.md) and the [Code of Conduct](CODE_OF_CONDUCT.md) first. Substantial changes go through an [RFC](docs/contributing/rfc-process.md); see [GOVERNANCE.md](GOVERNANCE.md) for how the project makes decisions and [UPGRADING.md](UPGRADING.md) for the release, deprecation, and support-window policy.

## Security

Please report vulnerabilities privately — see [SECURITY.md](SECURITY.md). Do not open public issues for security problems.

## License

Released under the [MIT License](LICENSE).

## Author

**Yehor Oblyvantsov**
Email: xineraman8@gmail.com · GitHub: [@yeoblyv](https://github.com/yeoblyv) · Web: [oblyvantsov.net](https://oblyvantsov.net/)
