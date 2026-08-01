<?php

declare(strict_types=1);

namespace Tests\Unit\Compliance\Erasure;

use PHPUnit\Framework\TestCase;
use Spider\Compliance\Erasure\ErasureRegistry;

final class ErasureRegistryTest extends TestCase
{
    public function test_erase_invokes_every_registered_handler_with_the_subject_id(): void
    {
        $registry = new ErasureRegistry();
        $seen = [];

        $registry->register('marketing_emails', function (string $subjectId) use (&$seen): void {
            $seen[] = "marketing:{$subjectId}";
        });
        $registry->register('support_tickets', function (string $subjectId) use (&$seen): void {
            $seen[] = "support:{$subjectId}";
        });

        $registry->erase('user-42');

        self::assertSame(['marketing:user-42', 'support:user-42'], $seen);
    }

    public function test_erasing_with_no_registered_handlers_does_not_throw(): void
    {
        (new ErasureRegistry())->erase('user-42');

        $this->expectNotToPerformAssertions();
    }

    public function test_registering_the_same_domain_twice_replaces_the_handler(): void
    {
        $registry = new ErasureRegistry();
        $calls = [];

        $registry->register('marketing_emails', function () use (&$calls): void {
            $calls[] = 'first';
        });
        $registry->register('marketing_emails', function () use (&$calls): void {
            $calls[] = 'second';
        });

        $registry->erase('user-42');

        self::assertSame(['second'], $calls);
    }
}
