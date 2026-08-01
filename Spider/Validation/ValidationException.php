<?php

declare(strict_types=1);

namespace Spider\Validation;

/** Thrown by {@see ValidatorInterface::validate()} on the first invalid schema; the API pipeline renders this as a 422 problem+json body. */
final class ValidationException extends \RuntimeException
{
    /** @param array<string, list<string>> $errors Field => failure messages. */
    public function __construct(public readonly array $errors, string $message = 'The given data was invalid.')
    {
        parent::__construct($message);
    }
}
