<?php

declare(strict_types=1);

namespace Spider\Http\Middleware;

use Spider\Http\RequestInterface;
use Spider\Http\ResponseInterface;
use Spider\Security\Csrf\TokenManager;

/**
 * Validates a CSRF token on state-changing requests.
 *
 * The token is read from the `_csrf` POST field or the `X-CSRF-Token` header.
 * Paths matching an `$except` prefix mask (e.g. '/api/public*') are skipped.
 */
final class CsrfMiddleware implements MiddlewareInterface
{
    /** @var string[] */
    private $protectedMethods = array('POST', 'PUT', 'PATCH', 'DELETE');

    /** @var string[] */
    private $except = array();

    /**
     * @param string[] $except Prefix masks to exempt, e.g. '/api/public*'.
     */
    public function __construct(array $except = array())
    {
        $this->except = $except;
    }

    private function startsWith(string $haystack, string $needle): bool
    {
        return $needle === '' || strpos($haystack, $needle) === 0;
    }

    public function handle(RequestInterface $request, ResponseInterface $response, callable $next): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        // Prime the token so downstream templates can render it into forms.
        TokenManager::getToken();

        if (in_array($method, $this->protectedMethods, true)) {
            $path = $request->getPath();
            foreach ($this->except as $mask) {
                $prefix = rtrim($mask, '*');
                if ($prefix !== '' && $this->startsWith($path, $prefix)) {
                    return $next($request, $response);
                }
            }

            $token = isset($_POST['_csrf']) ? $_POST['_csrf'] : (isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? $_SERVER['HTTP_X_CSRF_TOKEN'] : null);
            if (!TokenManager::validate(is_string($token) ? $token : null)) {
                return $response
                    ->setStatus(403)
                    ->setHeader('Content-Type', 'text/plain; charset=utf-8')
                    ->write('Forbidden: invalid CSRF token');
            }
        }

        return $next($request, $response);
    }
}
