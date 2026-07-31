<?php

declare(strict_types=1);

namespace Spider\Mvc;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;

abstract class AbstractController implements ControllerInterface
{
    protected RequestInterface $request;
    protected ResponseInterface $response;
    protected View $view;
    /** @var array<string, string|null> */
    protected array $params = [];

    /** @param array<string, string|null> $routeParams */
    public function __init(RequestInterface $req, ResponseInterface $res, View $view, array $routeParams = []): void
    {
        $this->request  = $req;
        $this->response = $res;
        $this->view     = $view;
        $this->params   = $routeParams;
    }

    /**
     * Render a template, optionally wrapping it in a layout via the $content variable.
     *
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], ?string $layout = null): ResponseInterface
    {
        $html = $this->view->render($template, $data);
        if ($layout) {
            $html = $this->view->render($layout, ['content' => $html] + $data);
        }
        $this->response->setHeader('Content-Type', 'text/html; charset=utf-8')->write($html);
        return $this->response;
    }

    /** Write a JSON response. */
    protected function json(mixed $data, int $status = 200): ResponseInterface
    {
        $this->response
            ->setStatus($status)
            ->setHeader('Content-Type', 'application/json; charset=utf-8')
            ->write(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: 'null');
        return $this->response;
    }

    /** Issue an HTTP redirect. */
    protected function redirect(string $to, int $status = 302): ResponseInterface
    {
        $this->response->redirect($to, $status);
        return $this->response;
    }
}
