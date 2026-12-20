<?php

declare(strict_types=1);

namespace Spider\Console\Command;

use Spider\Console\CommandInterface;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Queue\QueuedJob;
use Spider\Queue\QueueInterface;

/**
 * Runs a worker loop against a {@see QueueInterface} queue: pop a job,
 * handle() it, delete() it on success or release() it (retry-with-backoff,
 * or dead-letter once attempts are exhausted) on failure.
 *
 * Bounded run modes exist for scripting/CI and for scheduler wiring
 * (`schedule.php` can run `queue:work --once` every minute instead of
 * keeping a long-lived worker process running): `--once` processes at most
 * one job then exits; `--max-jobs=N` exits after N jobs. With neither, this
 * loops until killed, sleeping `--sleep` seconds (default 1) between empty
 * polls.
 */
final class QueueWorkCommand implements CommandInterface
{
    public function __construct(private readonly QueueInterface $queue)
    {
    }

    public function name(): string
    {
        return 'queue:work';
    }

    public function description(): string
    {
        return 'Process jobs from a queue (--once or --max-jobs=N for a bounded run).';
    }

    public function handle(Input $input, Output $output): int
    {
        $queueName = $input->argument(0) ?? 'default';
        $once = $input->hasOption('once');
        $maxJobs = $this->intOption($input, 'max-jobs');
        $sleepSeconds = $this->intOption($input, 'sleep') ?? 1;

        $processed = 0;
        while (true) {
            try {
                $queuedJob = $this->queue->pop($queueName);
            } catch (\Throwable $e) {
                // A reservation error (database outage, bad data) must not
                // kill a long-running worker; report it and poll again.
                $output->error("Could not reserve a job on \"{$queueName}\": " . $e::class);
                if ($once) {
                    return 1;
                }
                sleep($sleepSeconds);
                continue;
            }

            if ($queuedJob === null) {
                if ($once) {
                    return 0;
                }
                sleep($sleepSeconds);
                continue;
            }

            $this->process($queuedJob, $output);
            $processed++;

            if ($once || ($maxJobs !== null && $processed >= $maxJobs)) {
                return 0;
            }
        }
    }

    private function process(QueuedJob $queuedJob, Output $output): void
    {
        try {
            $queuedJob->job->handle();
            $this->queue->delete($queuedJob);
            $output->info("Processed job {$queuedJob->id} on \"{$queuedJob->queue}\".");
        } catch (\Throwable $e) {
            $this->queue->release($queuedJob, $e);
            $output->error("Failed job {$queuedJob->id} on \"{$queuedJob->queue}\": {$e->getMessage()}");
        }
    }

    private function intOption(Input $input, string $name): ?int
    {
        $value = $input->option($name);

        return is_string($value) ? (int)$value : null;
    }
}
