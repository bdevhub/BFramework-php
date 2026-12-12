<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use BFramework\Foundation\Application;
use BFramework\Http\Response;

class HomeController extends Controller
{
    public function index(Application $app): Response
    {
        return $this->view('welcome', [
            'version' => $app->version(),
            'phpVersion' => PHP_VERSION,
            'env' => $app->environment(),
        ]);
    }
}
