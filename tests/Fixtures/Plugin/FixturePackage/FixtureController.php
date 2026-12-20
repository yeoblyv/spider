<?php

declare(strict_types=1);

namespace Tests\Fixtures\Plugin\FixturePackage;

use Psr\Http\Message\ResponseInterface;
use Spider\Mvc\AbstractController;

/** Answers GET /fixture-plugin with {"plugin":"ok"}, the status the plugin bound. */
final class FixtureController extends AbstractController
{
    public function __construct(private readonly FixtureStatus $status)
    {
    }

    public function index(): ResponseInterface
    {
        return $this->json(['plugin' => $this->status->value]);
    }
}
