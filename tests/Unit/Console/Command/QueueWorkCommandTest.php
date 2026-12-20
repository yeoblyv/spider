<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\QueueWorkCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Queue\QueuedJob;
use Spider\Queue\QueueInterface;
use Tests\Fixtures\Queue\SpyJob;
use Tests\Fixtures\Queue\SpyQueue;

final class QueueWorkCommandTest extends TestCase
{
    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    public function test_once_processes_a_single_job_and_deletes_it_on_success(): void
    {
        $job = new SpyJob('a');
        $queuedJob = new QueuedJob('job-1', $job, 1, 'default');
        $queue = new SpyQueue([$queuedJob]);

        $exit = (new QueueWorkCommand($queue))->handle(new Input(['--once']), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertTrue($job->wasHandled());
        self::assertSame(['job-1'], $queue->deletedIds());
        self::assertSame([], $queue->releasedIds());
    }

    public function test_once_with_an_empty_queue_exits_immediately(): void
    {
        $queue = new SpyQueue([]);

        $exit = (new QueueWorkCommand($queue))->handle(new Input(['--once']), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertSame([], $queue->deletedIds());
        self::assertSame([], $queue->releasedIds());
    }

    public function test_a_failing_job_is_released_instead_of_deleted(): void
    {
        $job = new SpyJob('a', shouldFail: true);
        $queuedJob = new QueuedJob('job-1', $job, 1, 'default');
        $queue = new SpyQueue([$queuedJob]);

        $exit = (new QueueWorkCommand($queue))->handle(new Input(['--once']), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertSame([], $queue->deletedIds());
        self::assertSame(['job-1'], $queue->releasedIds());
    }

    public function test_max_jobs_stops_after_the_given_number_of_jobs(): void
    {
        $queuedJobs = [
            new QueuedJob('job-1', new SpyJob('a'), 1, 'default'),
            new QueuedJob('job-2', new SpyJob('b'), 1, 'default'),
        ];
        $queue = new SpyQueue($queuedJobs);

        $exit = (new QueueWorkCommand($queue))->handle(new Input(['--max-jobs=2']), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertSame(['job-1', 'job-2'], $queue->deletedIds());
    }

    public function test_the_queue_name_argument_is_passed_through_to_pop(): void
    {
        $queue = new SpyQueue([]);

        (new QueueWorkCommand($queue))->handle(new Input(['emails', '--once']), $this->consoleOutput());

        self::assertSame(['emails'], $queue->poppedQueues());
    }

    public function test_a_reservation_error_does_not_escape_the_worker(): void
    {
        $queue = new class () implements QueueInterface {
            public function push(\Spider\Queue\JobInterface $job, string $queue = 'default'): string
            {
                return 'id';
            }

            public function later(\Spider\Queue\JobInterface $job, \DateTimeImmutable $availableAt, string $queue = 'default'): string
            {
                return 'id';
            }

            public function pop(string $queue = 'default'): ?QueuedJob
            {
                throw new \RuntimeException('Database Connection Failed.');
            }

            public function delete(QueuedJob $queuedJob): void
            {
            }

            public function release(QueuedJob $queuedJob, \Throwable $failure): void
            {
            }
        };

        $exit = (new QueueWorkCommand($queue))->handle(new Input(['--once']), $this->consoleOutput());

        self::assertSame(1, $exit);
    }
}
