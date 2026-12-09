<?php

declare(strict_types=1);

namespace App\Models;

use BFramework\Database\Model;

class User extends Model
{
    protected string $table = 'users';

    protected array $fillable = [
        'name',
        'email',
        'password',
    ];

    protected array $hidden = [
        'password',
    ];

    /**
     * @return Post[]
     */
    public function posts(): array
    {
        return $this->hasMany(Post::class, 'user_id', 'id');
    }
}
