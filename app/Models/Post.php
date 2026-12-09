<?php

declare(strict_types=1);

namespace App\Models;

use BFramework\Database\Model;

class Post extends Model
{
    protected string $table = 'posts';

    protected array $fillable = [
        'user_id',
        'title',
        'slug',
        'body',
        'published',
    ];

    public function author(): ?User
    {
        /** @var User|null */
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
