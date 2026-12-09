<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use BFramework\Exceptions\HttpException;
use BFramework\Http\MiddlewareInterface;
use BFramework\Http\Request;
use BFramework\Http\Response;
use BFramework\Session\Session;
use Closure;

class VerifyCsrfToken implements MiddlewareInterface
{
    public function __construct(protected Session $session)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $token = $request->input('_token') ?? $request->header('x-csrf-token');

        if (!is_string($token) || !$this->session->verifyToken($token)) {
            throw new HttpException(419, 'CSRF token mismatch.');
        }

        return $next($request);
    }
}
