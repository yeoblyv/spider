<?php

declare(strict_types=1);

namespace Spider\Database\Seeding;

/** Ordered collection of seeders to run. */
final class SeederRegistry
{
    /** @var SeederInterface[] */
    private array $seeders = [];

    public function add(SeederInterface $seeder): void
    {
        $this->seeders[] = $seeder;
    }

    /** @return SeederInterface[] */
    public function all(): array
    {
        return $this->seeders;
    }
}
