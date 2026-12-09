<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use BFramework\Auth\Auth;
use BFramework\Http\MiddlewareInterface;
use BFramework\Http\RedirectResponse;
use BFramework\Http\Request;
use BFramework\Http\Response;
use Closure;

class GuestMiddleware implements MiddlewareInterface
{
    public function __construct(protected Auth $auth)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->auth->check()) {
            return RedirectResponse::toRoute('home');
        }

        return $next($request);
    }
}
