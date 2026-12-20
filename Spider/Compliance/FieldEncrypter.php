<?php

declare(strict_types=1);

namespace Spider\Compliance;

use Spider\Security\Crypto\CryptoInterface;

/**
 * Automates field-level encryption for object properties classified as PII.
 *
 * Uses PHP 8 Reflection to locate #[Pii] attributes on an object, encrypting
 * those properties via CryptoInterface before persistence, or decrypting them
 * after hydration. Operates in-place on the object.
 *
 * @experimental Outside the SemVer promise; may change in a 1.x minor
 *     release. See docs/architecture/stability.md.
 * @since 1.0.0
 */
final class FieldEncrypter
{
    /**
     * Constructs a new FieldEncrypter.
     *
     * @param CryptoInterface $crypto The cryptographic engine used to encrypt/decrypt strings.
     */
    public function __construct(
        private readonly CryptoInterface $crypto
    ) {
    }

    /**
     * Finds #[Pii] attributes on $entity and encrypts their current values in-place.
     *
     * @param object $entity The domain object or DTO containing data.
     */
    public function encrypt(object $entity): void
    {
        $this->process($entity, fn (string $value): string => $this->crypto->encrypt($value));
    }

    /**
     * Finds #[Pii] attributes on $entity and decrypts their current values in-place.
     *
     * @param object $entity The domain object or DTO containing data.
     */
    public function decrypt(object $entity): void
    {
        $this->process($entity, fn (string $value): string => $this->crypto->decrypt($value));
    }

    /**
     * Applies the given transformation callable to every string property marked with #[Pii].
     *
     * A #[Pii]-tagged property that is uninitialized, null, or holds a
     * non-string value (int, bool, an object, …) is left untouched — the
     * transformer only knows how to handle strings. Tag PII fields as
     * `string`/`?string` for this guarantee to actually apply to them.
     *
     * @param object $entity The domain object or DTO containing data.
     * @param callable(string):string $transformer The transformation function to apply to the property value.
     */
    private function process(object $entity, callable $transformer): void
    {
        $reflection = new \ReflectionObject($entity);

        foreach ($reflection->getProperties() as $property) {
            $attributes = $property->getAttributes(Pii::class);

            if ($attributes === []) {
                continue;
            }

            if (!$property->isInitialized($entity)) {
                continue;
            }

            $value = $property->getValue($entity);

            if (is_string($value)) {
                $property->setValue($entity, $transformer($value));
            }
        }
    }
}
