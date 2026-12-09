<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use BFramework\Http\Response;

abstract class Controller
{
    /**
     * @param array<string, mixed> $data
     */
    protected function view(string $name, array $data = []): Response
    {
        return view($name, $data);
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }
}
