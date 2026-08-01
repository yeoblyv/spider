<?php

declare(strict_types=1);

namespace Spider\Compliance\Erasure;

/**
 * A registry of operations that must be executed when a user exercises their right to be forgotten.
 *
 * Instead of hard-coding cascading deletes, modules register handlers here.
 * When erasure is requested, the registry executes all handlers to anonymize or delete
 * the data associated with a specific subject identifier, guaranteeing GDPR compliance.
 *
 * @since 1.0.0
 */
interface ErasureRegistryInterface
{
    /**
     * Registers a callback that handles data erasure/anonymization for a specific domain.
     *
     * @param string $domain The domain or module name (e.g., 'marketing_emails').
     * @param callable(string):void $handler A function receiving the subject ID to erase.
     */
    public function register(string $domain, callable $handler): void;

    /**
     * Executes all registered erasure handlers for the given subject.
     *
     * @param string $subjectId The identifier of the data subject (e.g., User ID).
     */
    public function erase(string $subjectId): void;
}
