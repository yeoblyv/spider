<?php

declare(strict_types=1);

namespace Spider\Queue;

/**
 * Turns stored queue payloads back into objects without letting a bad
 * payload crash the worker. unserialize() reports malformed input through
 * warnings and returns false or an incomplete object for unknown classes;
 * each of those becomes an {@see UndecodableJobException}.
 *
 * @internal
 */
final class JobPayload
{
    /** @throws UndecodableJobException When the payload is not a serialized job. */
    public static function decodeJob(string $payload): JobInterface
    {
        $value = self::unserialize($payload);
        if (!$value instanceof JobInterface) {
            throw new UndecodableJobException('Undecodable job payload: ' . self::describe($value) . ' is not a job.');
        }

        return $value;
    }

    /** @throws UndecodableJobException When the payload is not a serialized queue envelope. */
    public static function decodeEnvelope(string $payload): QueueEnvelope
    {
        $value = self::unserialize($payload);
        if (!$value instanceof QueueEnvelope) {
            throw new UndecodableJobException('Undecodable job payload: ' . self::describe($value) . ' is not a queue envelope.');
        }

        return $value;
    }

    /** @throws UndecodableJobException */
    private static function unserialize(string $payload): mixed
    {
        set_error_handler(static function (int $severity, string $message): bool {
            throw new UndecodableJobException('Undecodable job payload: the stored data is malformed.');
        });

        try {
            $value = unserialize($payload);
        } catch (UndecodableJobException $e) {
            throw $e;
        } catch (\Throwable $e) {
            // Typed properties reject mismatched data with a TypeError, and
            // __unserialize() or __wakeup() may throw anything.
            throw new UndecodableJobException('Undecodable job payload: ' . $e::class . ' while decoding.', 0, $e);
        } finally {
            restore_error_handler();
        }

        if ($value === false && $payload !== serialize(false)) {
            throw new UndecodableJobException('Undecodable job payload: the stored data is malformed.');
        }

        return $value;
    }

    private static function describe(mixed $value): string
    {
        if ($value instanceof \__PHP_Incomplete_Class) {
            $class = get_object_vars($value)['__PHP_Incomplete_Class_Name'] ?? null;

            return 'class ' . (is_string($class) ? $class : 'an unknown class') . ' (not loadable)';
        }

        return is_object($value) ? 'class ' . $value::class : get_debug_type($value);
    }
}
