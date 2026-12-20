# Upgrading Spider

**Owner:** Yehor Oblyvantsov
**Status:** normative

This document outlines our release process, our support and LTS policy, how we handle deprecations, and guides for upgrading between major versions.

## 1. Release Process

Spider follows [Semantic Versioning 2.0.0](https://semver.org/).

- **MAJOR (`X.y.z`)**: Incompatible API changes.
- **MINOR (`x.Y.z`)**: Backwards-compatible new features.
- **PATCH (`x.y.Z`)**: Backwards-compatible bug fixes.

Releases are cut from the `main` branch. CI automatically builds native binaries, embeds the correct version string, and verifies checksums before a release is published.

## 2. LTS & Support Window

Spider provides long-term support (LTS) to ensure predictability for enterprise users.

- **Active Support (Minor Releases):** The current major version receives all new features, bug fixes, and security patches.
- **Security Support (LTS):** The previous major version receives critical security patches and high-priority bug fixes for **2 years** after the release of the new major version.
- **End of Life (EOL):** Once security support ends, the version will receive no further updates.

### Current Supported Versions

| Version | Status | Active Support Ends | Security Support Ends |
|---|---|---|---|
| `1.x` | Active | Until `2.0.0` ships | 2 years after `2.0.0` ships |

## 3. Deprecation Policy

We take backwards compatibility seriously. To remove or change a public API:

1. **Deprecate in a Minor Release:** The feature must be marked with the `@deprecated` doc-block tag and a warning must be documented in the release notes. The replacement API must be available in this release.
2. **Remove in a Major Release:** The deprecated feature can only be removed in the next major version (`MAJOR.0.0`).

This ensures that developers can safely upgrade minor versions without their code breaking, and they have at least one minor release cycle to migrate away from deprecated features.

**Experimental APIs are the exception.** Classes and interfaces tagged `@experimental` (the Redis and S3 adapters, tracing and metrics, MFA and passkeys, and the compliance helpers) are outside this policy: they may change or be removed in a `1.x` minor release without first being deprecated, and such changes are listed in the changelog. Security fixes still apply to them. [Stability](docs/architecture/stability.md) lists every experimental class and the rules that apply.

## 4. Upgrade Guides

*(Versioned upgrade guides will be added here as we release major versions.)*

### Upgrading to 1.0

`1.0.0` is Spider's first stable release — there is no prior public API to migrate from. Starting here, a breaking change is a major-version bump, per the deprecation policy above.

## Changelog

- `1.0.0` — Initial version.
