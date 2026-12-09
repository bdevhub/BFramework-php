<?php

declare(strict_types=1);

namespace BFramework\Exceptions;

use BFramework\Foundation\Application;
use BFramework\Http\RedirectResponse;
use BFramework\Http\Request;
use BFramework\Http\Response;
use BFramework\View\ViewFactory;
use Throwable;

class Handler
{
    public function __construct(protected Application $app)
    {
    }

    public function render(Request $request, Throwable $e): Response
    {
        if ($e instanceof ValidationException) {
            return $this->handleValidationException($request, $e);
        }

        $status = $e instanceof HttpException ? $e->getStatusCode() : 500;

        if ($request->expectsJson()) {
            $payload = [
                'message' => $e->getMessage() ?: 'Server Error',
                'status' => $status,
            ];
            if ($this->app->isDebug()) {
                $payload['exception'] = get_class($e);
                $payload['file'] = $e->getFile();
                $payload['line'] = $e->getLine();
                $payload['trace'] = explode("\n", $e->getTraceAsString());
            }
            return Response::json($payload, $status);
        }

        // Render custom error view if it exists (e.g. resources/views/errors/404.blade.php)
        if ($status === 404 || !$this->app->isDebug()) {
            /** @var ViewFactory $view */
            $view = $this->app->make('view');
            if ($view->exists("errors.{$status}")) {
                return Response::html(
                    $view->make("errors.{$status}", ['message' => $e->getMessage(), 'status' => $status]),
                    $status
                );
            }
        }

        if ($this->app->isDebug()) {
            return Response::html($this->renderDebugHtml($e, $status), $status);
        }

        return Response::html($this->renderSimpleErrorHtml($status, $e->getMessage()), $status);
    }

    protected function handleValidationException(Request $request, ValidationException $e): Response
    {
        if ($request->expectsJson()) {
            return Response::json([
                'message' => $e->getMessage(),
                'errors' => $e->errors(),
            ], 422);
        }

        return (new RedirectResponse($request->referer('/')))
            ->withErrors($e->errors())
            ->withInput($e->oldInput());
    }

    protected function renderDebugHtml(Throwable $e, int $status): string
    {
        $class = htmlspecialchars(get_class($e), ENT_QUOTES, 'UTF-8');
        $message = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        $file = htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8');
        $line = $e->getLine();
        $trace = htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{$status} | {$class}</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 2rem; }
        .card { max-width: 960px; margin: 0 auto; background: #1e293b; border-radius: 12px; border: 1px solid #334155; overflow: hidden; }
        .header { background: #dc2626; padding: 1.5rem 2rem; color: #fff; }
        .badge { display: inline-block; background: rgba(0,0,0,0.25); padding: 0.2rem 0.6rem; border-radius: 999px; font-size: 0.8rem; margin-bottom: 0.5rem; }
        .header h1 { margin: 0.25rem 0 0; font-size: 1.4rem; }
        .body { padding: 1.5rem 2rem; }
        .meta { color: #94a3b8; font-family: monospace; margin-bottom: 1rem; }
        pre { background: #0f172a; padding: 1rem; border-radius: 8px; overflow-x: auto; font-size: 0.85rem; line-height: 1.6; color: #cbd5e1; }
    </style>
</head>
<body>
    <div class="card">
        <div class="header">
            <span class="badge">HTTP {$status} &middot; {$class}</span>
            <h1>{$message}</h1>
        </div>
        <div class="body">
            <div class="meta">{$file}:{$line}</div>
            <pre>{$trace}</pre>
        </div>
    </div>
</body>
</html>
HTML;
    }

    protected function renderSimpleErrorHtml(int $status, string $message): string
    {
        $safeMsg = htmlspecialchars($message ?: 'An error occurred.', ENT_QUOTES, 'UTF-8');
        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Error {$status}</title>
    <style>
        body { font-family: ui-sans-serif, system-ui, sans-serif; background: #0f172a; color: #f8fafc; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .box { text-align: center; }
        h1 { font-size: 4rem; margin: 0; color: #f43f5e; }
        p { color: #94a3b8; font-size: 1.1rem; }
    </style>
</head>
<body>
    <div class="box">
        <h1>{$status}</h1>
        <p>{$safeMsg}</p>
    </div>
</body>
</html>
HTML;
    }
}
