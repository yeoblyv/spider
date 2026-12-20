---
id: api.passkeyproviderinterface
title: PasskeyProviderInterface
slug: /api/passkeyproviderinterface
category: API Reference
since: 1.0.0
status: experimental
---

[Docs](../README.md) / [API Reference](./README.md) / **PasskeyProviderInterface**

# PasskeyProviderInterface

**Experimental.** Outside the SemVer promise. See [Stability](../architecture/stability.md).

*Interface* · `Spider\Security\Auth\Mfa\PasskeyProviderInterface`

Specialized provider for WebAuthn/Passkey registration and assertion.
Prepares the framework for modern, phishing-resistant, passwordless authentication
flows, handling the generation of challenges and verification of cryptograms.

## Methods

### `generateAssertionOptions(Spider\Security\Auth\Identity $identity): array` {#passkeyproviderinterface-generateassertionoptions}

Generates a cryptographic challenge for the client to sign.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` | The user attempting authentication. |

**Returns** `array<string, mixed>` — The challenge payload to be sent to the browser.
**Since** 1.0.0

### `verifyAssertion(Spider\Security\Auth\Identity $identity, array $clientResponse): bool` {#passkeyproviderinterface-verifyassertion}

Verifies the cryptographic signature returned by the client authenticator.

| Parameter | Type | Description |
|---|---|---|
| `$identity` | `Spider\Security\Auth\Identity` | The user. |
| `$clientResponse` | `array` | The raw response from the WebAuthn API. |

**Returns** `bool` — True if the signature is valid and the challenge matches.
**Since** 1.0.0

