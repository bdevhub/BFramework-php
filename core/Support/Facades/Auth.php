<?php

declare(strict_types=1);

namespace BFramework\Support\Facades;

/**
 * @method static bool attempt(array $credentials)
 * @method static void login(\BFramework\Database\Model $user)
 * @method static void logout()
 * @method static bool check()
 * @method static bool guest()
 * @method static \BFramework\Database\Model|null user()
 * @method static int|string|null id()
 */
class Auth extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'auth';
    }
}
