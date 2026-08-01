<?php

declare(strict_types=1);

namespace Tests\Unit\Console\Command;

use PHPUnit\Framework\TestCase;
use Spider\Console\Command\ScheduleRunCommand;
use Spider\Console\Input;
use Spider\Console\Output;
use Spider\Path\PathProvider;
use Tests\Fixtures\Clock\FixedClock;
use Tests\Fixtures\Console\Scheduling\SpyProcessRunner;

final class ScheduleRunCommandTest extends TestCase
{
    private string $privateDir;

    protected function setUp(): void
    {
        $this->privateDir = sys_get_temp_dir() . '/spider-schedule-run-test-' . bin2hex(random_bytes(8));
        mkdir($this->privateDir . '/App', 0755, true);
    }

    protected function tearDown(): void
    {
        @unlink($this->privateDir . '/App/schedule.php');
        @rmdir($this->privateDir . '/App');
        @rmdir($this->privateDir);
    }

    private function paths(): PathProvider
    {
        $paths = new PathProvider();
        $paths->setBasePath('private', $this->privateDir);

        return $paths;
    }

    private function consoleOutput(): Output
    {
        return new Output(fopen('php://memory', 'r+'), fopen('php://memory', 'r+'));
    }

    private function writeSchedule(string $body): void
    {
        file_put_contents($this->privateDir . '/App/schedule.php', "<?php\n\n{$body}\n");
    }

    public function test_no_schedule_file_runs_nothing(): void
    {
        $runner = new SpyProcessRunner();

        $exit = (new ScheduleRunCommand($this->paths(), new FixedClock(), $runner))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertSame([], $runner->ran());
    }

    public function test_a_due_command_is_run(): void
    {
        $this->writeSchedule(<<<'PHP'
        return function (\Spider\Console\Scheduling\Schedule $schedule): void {
            $schedule->command('php bin/spider route:cache')->everyMinute();
        };
        PHP);
        $runner = new SpyProcessRunner();

        $exit = (new ScheduleRunCommand($this->paths(), new FixedClock(), $runner))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(0, $exit);
        self::assertSame(['php bin/spider route:cache'], $runner->ran());
    }

    public function test_a_command_not_due_is_not_run(): void
    {
        $this->writeSchedule(<<<'PHP'
        return function (\Spider\Console\Scheduling\Schedule $schedule): void {
            $schedule->command('php bin/spider route:cache')->dailyAt('03:00');
        };
        PHP);
        $runner = new SpyProcessRunner();
        $clock = new FixedClock(new \DateTimeImmutable('2026-03-05 09:00:00'));

        (new ScheduleRunCommand($this->paths(), $clock, $runner))->handle(new Input([]), $this->consoleOutput());

        self::assertSame([], $runner->ran());
    }

    public function test_a_nonzero_exit_status_is_reported_as_a_failure(): void
    {
        $this->writeSchedule(<<<'PHP'
        return function (\Spider\Console\Scheduling\Schedule $schedule): void {
            $schedule->command('failing-command')->everyMinute();
        };
        PHP);
        $runner = new SpyProcessRunner(exitStatus: 1);

        $exit = (new ScheduleRunCommand($this->paths(), new FixedClock(), $runner))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(1, $exit);
    }

    public function test_a_schedule_file_not_returning_a_callable_fails(): void
    {
        $this->writeSchedule('return 42;');
        $runner = new SpyProcessRunner();

        $exit = (new ScheduleRunCommand($this->paths(), new FixedClock(), $runner))->handle(new Input([]), $this->consoleOutput());

        self::assertSame(1, $exit);
    }
}
