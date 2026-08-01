<?php

declare(strict_types=1);

namespace Spider\Http\Health;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Database\DatabaseInterface;
use Spider\Mvc\AbstractController;

/**
 * Liveness and readiness endpoints (roadmap §6), the standard split an
 * orchestrator expects: liveness answers "is the process up", readiness
 * answers "is it up *and* able to serve traffic".
 */
final class HealthController extends AbstractController
{
    public function __construct(private readonly DatabaseInterface $db)
    {
    }

    /**
     * Liveness: the process is up and the pipeline runs. Deliberately checks
     * nothing external — a database outage must not make this fail, or an
     * orchestrator would kill an otherwise-healthy process over a problem
     * restarting it cannot fix.
     */
    public function health(ServerRequestInterface $req): ResponseInterface
    {
        return $this->json(['status' => 'ok']);
    }

    /** Readiness: the process is up and its critical dependencies answer. */
    public function ready(ServerRequestInterface $req): ResponseInterface
    {
        $checks = ['database' => $this->checkDatabase()];
        $healthy = !in_array(false, $checks, true);

        return $this->json([
            'status' => $healthy ? 'ok' : 'unavailable',
            'checks' => array_map(static fn (bool $ok): string => $ok ? 'ok' : 'unavailable', $checks),
        ], $healthy ? 200 : 503);
    }

    private function checkDatabase(): bool
    {
        try {
            $this->db->query('SELECT 1');

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
}
