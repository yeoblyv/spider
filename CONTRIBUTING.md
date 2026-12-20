# Contributing to Spider

Thank you for your interest in Spider. Contributions of all kinds are welcome — code, documentation, tests, and thoughtful issues. This guide explains how to get set up and what we expect from a change.

By participating, you agree to abide by our [Code of Conduct](CODE_OF_CONDUCT.md).

## Before you start

- Every change follows the project's engineering conventions: strict typing, PSR-12 style, PHPDoc on every public symbol, tests for new or changed behavior, and comments that explain *why*, not *how*.
- For anything non-trivial, open an issue first to discuss the approach.
- For major architectural changes or new core features, propose a Request for Comments (RFC). See the [RFC Process](docs/contributing/rfc-process.md) and [GOVERNANCE.md](GOVERNANCE.md) for how such changes get decided.
- For security problems, **do not** open a public issue — follow [SECURITY.md](SECURITY.md).

## Prerequisites

- PHP `>= 8.3` with `ext-pdo`, `ext-sodium`, `ext-mbstring`, and `ext-pdo_sqlite` for tests
- Composer 2.x
- Git

CI tests Spider on Linux, macOS, and Windows.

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
composer validate --strict
composer audit --locked
composer test
composer analyse -- --memory-limit=1G
composer cs-check
```

5. Open a pull request targeting `main`. Describe the change and how you tested it.

## Pull request checks

All changes reach `main` through a pull request. The [Main CI ruleset](https://github.com/yeoblyv/spider/rules/29989374) requires the branch to be up to date with `main` and all 13 GitHub Actions checks to pass:

- PHP 8.3, 8.4, and 8.5 on Ubuntu, macOS, and Windows. Each job runs Composer validation and audit, style checks, PHPStan, and PHPUnit with the security suite. The Ubuntu PHP 8.3 job also enforces 80% line coverage, checks clean consumer installation, and creates a project from the application skeleton.
- MySQL 8.0 and MySQL 8.4 with PHP 8.3 on Ubuntu: the whole suite, including the security suite, against a MySQL service.
- Secret scanning with gitleaks and static analysis with Semgrep.

Write clear, imperative commit messages such as "Add token revocation".

## Release tags

The project owner creates version tags. Choose a commit on `main` and verify that the CI run for that exact commit is green before creating a `v*` tag. The [Version tag CI ruleset](https://github.com/yeoblyv/spider/rules/29990335) requires the same 13 GitHub Actions checks and blocks force-pushed changes to matching tags. If the commit needs a CI run, open the repository's **CI** workflow, select **Run workflow** on `main`, and verify the resulting commit SHA before using the result.

## Documentation changes

Create new pages from [`docs/_TEMPLATE.md`](docs/_TEMPLATE.md), register them in [`docs/reference-index.md`](docs/reference-index.md), and link them from the [documentation home](docs/README.md). All documentation is written in English.

## Questions

Open a discussion or contact the maintainer: **Yehor Oblyvantsov** — xineraman8@gmail.com.
