# Contributing to Spider

Thank you for your interest in Spider. Contributions of all kinds are welcome — code, documentation, tests, and thoughtful issues. This guide explains how to get set up and what we expect from a change.

By participating, you agree to abide by our [Code of Conduct](CODE_OF_CONDUCT.md).

## Before you start

- Every change follows the project's engineering conventions: strict typing, PSR-12 style, PHPDoc on every public symbol, tests for new or changed behavior, and comments that explain *why*, not *how*.
- For anything non-trivial, open an issue first to discuss the approach.
- For major architectural changes or new core features, propose a Request for Comments (RFC). See the [RFC Process](docs/contributing/rfc-process.md) and [GOVERNANCE.md](GOVERNANCE.md) for how such changes get decided.
- For security problems, **do not** open a public issue — follow [SECURITY.md](SECURITY.md).

## Prerequisites

- PHP `>= 8.2` with `ext-pdo`, `ext-sodium`, `ext-mbstring`
- Composer 2.x
- Git

Spider supports **Linux, macOS, and Windows** equally. A containerized development environment is provided so behavior is identical regardless of your host OS.

## Setup

```bash
git clone https://github.com/yeoblyv/spider.git
cd spider
cp .env.example .env
composer install
```

## Development workflow

1. Create a branch from `main` (`feature/...`, `fix/...`).
2. Make your change following the project's conventions: `declare(strict_types=1)`, PSR-12, PHPDoc on every function, comments that explain *why*.
3. Add or update tests. A behavior change without tests will not be merged. See the [testing strategy](docs/testing.md).
4. Run the local checks before pushing:

```bash
composer test        # PHPUnit
composer analyse     # PHPStan / Psalm
composer cs-fix      # php-cs-fixer (PSR-12)
```

5. Open a pull request. CI runs the full suite on Linux, macOS, and Windows across supported PHP versions; all cells must be green.

## Commit and sign-off

- Write clear, imperative commit messages ("Add token revocation", not "added stuff").
- Sign off each commit to certify the [Developer Certificate of Origin](https://developercertificate.org/):

```bash
git commit -s -m "Your message"
```

## Documentation changes

Create new pages from [`docs/_TEMPLATE.md`](docs/_TEMPLATE.md), register them in [`docs/reference-index.md`](docs/reference-index.md), and link them from the [documentation home](docs/README.md). All documentation is written in English.

## Questions

Open a discussion or contact the maintainer: **Yehor Oblyvantsov** — xineraman8@gmail.com.
