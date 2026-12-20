<?php

declare(strict_types=1);

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Spider\Mvc\AbstractController;
use Spider\Validation\ValidationException;
use Spider\Validation\Validator;

/**
 * A CSRF-protected sign-in form with no user store behind it yet.
 *
 * The skeleton ships no users table and no authentication guard, so every
 * submission is refused with 422 and the same generic message, whether or
 * not the input is well formed. Replace submit() once the application has
 * users. The password is never echoed back.
 */
final class LoginController extends AbstractController
{
    private const FAILED = 'These credentials do not match our records.';

    public function show(ServerRequestInterface $req): ResponseInterface
    {
        return $this->form('', null);
    }

    public function submit(ServerRequestInterface $req): ResponseInterface
    {
        $body = $req->getParsedBody();
        $input = is_array($body) ? $body : [];
        $email = is_string($input['email'] ?? null) ? mb_substr($input['email'], 0, 254) : '';

        try {
            (new Validator())->validate($input, [
                'email' => 'required|email|max:254',
                'password' => 'required|string|max:1024',
            ]);
        } catch (ValidationException) {
            // The web pipeline has no handler for ValidationException, so it
            // is answered here; otherwise invalid input would become a 500.
        }

        return $this->form($email, self::FAILED)->withStatus(422);
    }

    private function form(string $email, ?string $error): ResponseInterface
    {
        return $this->render('login', [
            'title' => 'Sign in',
            'email' => $email,
            'error' => $error,
        ], 'layouts/main');
    }
}
