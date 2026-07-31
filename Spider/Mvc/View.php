<?php

namespace Spider\Mvc;

use Spider\Security\Csrf\TokenManager;

final class View
{
    private string $baseDir;

    public function __construct(string $baseDir)
    {
        $this->baseDir = rtrim($baseDir, "/\\");
    }

    public function render(string $template, array $data = []): string
    {
        $file = $this->resolve($template);
        if (!is_readable($file)) {
            throw new \RuntimeException("View not found: {$file}");
        }

        $e = static function ($v): string {
            return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        };
        $raw = static function ($html): string {
            return (string)$html;
        };
        $csrf_field = static function (): string {
            $token = TokenManager::getToken();
            return '<input type="hidden" name="_csrf" value="' .
                htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
        };

        extract($data, EXTR_SKIP);
        ob_start();
        /** @var callable $e  @var callable $raw  @var callable $csrf_field */
        include $file;
        return (string)ob_get_clean();
    }

    private function resolve(string $tpl): string
    {
        $tpl = str_replace(['\\', '..'], ['/', ''], $tpl);
        $tpl = ltrim($tpl, '/');
        return $this->baseDir . '/' . $tpl . '.php';
    }
}
