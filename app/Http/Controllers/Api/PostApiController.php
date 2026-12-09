<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Post;
use BFramework\Http\Request;
use BFramework\Http\Response;

class PostApiController extends Controller
{
    public function index(): Response
    {
        return $this->json([
            'data' => Post::all(),
        ]);
    }

    public function show(string $id): Response
    {
        $post = Post::findOrFail($id);
        return $this->json(['data' => $post]);
    }

    public function store(Request $request): Response
    {
        $data = $request->validate([
            'user_id' => 'required|integer',
            'title' => 'required|string|min:3|max:255',
            'body' => 'required|string',
        ]);

        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', (string) $data['title']), '-'));
        $post = Post::create([
            'user_id' => (int) $data['user_id'],
            'title' => $data['title'],
            'slug' => $slug . '-' . time(),
            'body' => $data['body'],
            'published' => 1,
        ]);

        return $this->json(['data' => $post], 201);
    }
}
