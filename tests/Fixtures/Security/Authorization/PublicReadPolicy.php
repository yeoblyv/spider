<?php

declare(strict_types=1);

namespace Tests\Fixtures\Security\Authorization;

use Spider\Security\Auth\Identity;
use Spider\Security\Authorization\PolicyInterface;

/** Anyone, guests included, may "view"; every other action is denied. */
final class PublicReadPolicy implements PolicyInterface
{
    /** @var list<Identity|null> */
    public array $askedFor = [];

    public function allows(?Identity $who, string $action, object|string $resource): bool
    {
        $this->askedFor[] = $who;

        return $action === 'view';
    }
}
