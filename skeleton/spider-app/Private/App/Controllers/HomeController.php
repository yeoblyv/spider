<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Mvc\AbstractController;

/**
 * The landing page. It renders a static view and never touches the
 * database, so a fresh install answers / before any setup.
 */
final class HomeController extends AbstractController
{
    public function index(ServerRequestInterface $req): ResponseInterface
    {
        return $this->render('home', ['title' => 'Spider'], 'layouts/main');
    }
}
