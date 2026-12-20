<?php

declare(strict_types=1);

namespace Spider\Compliance;

use Attribute;

/**
 * Marks a property as Personally Identifiable Information (PII) for compliance and governance tooling.
 *
 * Tagging properties with this attribute allows generic helpers, like FieldEncrypter,
 * to automatically identify and secure data that is subject to GDPR/CCPA before it reaches
 * standard persistence layers or logs.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Pii
{
}
