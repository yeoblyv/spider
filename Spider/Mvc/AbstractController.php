<?php

declare(strict_types=1);

namespace Spider\Mvc;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Http\Message\Response;
use Spider\Http\Message\Stream;

abstract class AbstractController implements ControllerInterface
{
    protected ServerRequestInterface $request;
    protected View $view;
    /** @var array<string, string|null> */
    protected array $params = [];

    /** @param array<string, string|null> $routeParams */
    public function __init(ServerRequestInterface $req, View $view, array $routeParams = []): void
    {
        $this->request  = $req;
        $this->view     = $view;
        $this->params   = $routeParams;
    }

    /**
     * Render a template, optionally wrapping it in a layout.
     *
     * View data reaches the template HTML-escaped (see {@see View}). The
     * layout receives the rendered page as 'content', together with $data,
     * and must print it with `$raw('content')`.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], ?string $layout = null): ResponseInterface
    {
        $html = $this->view->render($template, $data);
        if ($layout) {
            $html = $this->view->render($layout, ['content' => $html] + $data);
        }

        return (new Response())
            ->withHeader('Content-Type', 'text/html; charset=utf-8')
            ->withBody(Stream::fromString($html));
    }

    /** Write a JSON response. */
    protected function json(mixed $data, int $status = 200): ResponseInterface
    {
        $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null';

        return (new Response($status))
            ->withHeader('Content-Type', 'application/json; charset=utf-8')
            ->withBody(Stream::fromString($body));
    }

    /** Issue an HTTP redirect. */
    protected function redirect(string $to, int $status = 302): ResponseInterface
    {
        return (new Response($status))->withHeader('Location', $to);
    }
}
