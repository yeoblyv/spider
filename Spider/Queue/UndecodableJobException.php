<?php

declare(strict_types=1);

namespace Spider\Queue;

/**
 * A queued payload could not be turned back into a job: its class no longer
 * exists, or the stored bytes are corrupt. The message names the problem and
 * never contains the payload, which may hold personal data.
 *
 * @since 1.0.0
 */
final class UndecodableJobException extends \RuntimeException
{
}
