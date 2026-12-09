<?php

declare(strict_types=1);

namespace BFramework\Auth;

use App\Models\User;
use BFramework\Database\Model;
use BFramework\Session\Session;

class Auth
{
    protected ?Model $cachedUser = null;

    protected string $userModel = User::class;

    public function __construct(protected Session $session)
    {
    }

    public function setUserModel(string $modelClass): void
    {
        $this->userModel = $modelClass;
    }

    /**
     * Attempt to authenticate a user using credentials (e.g. ['email' => ..., 'password' => ...]).
     *
     * @param array<string, mixed> $credentials
     */
    public function attempt(array $credentials): bool
    {
        $password = (string) ($credentials['password'] ?? '');
        unset($credentials['password']);

        if (empty($credentials) || $password === '') {
            return false;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->userModel;
        $query = $modelClass::query();
        foreach ($credentials as $column => $value) {
            $query->where($column, '=', $value);
        }

        $row = $query->first();
        if ($row === null) {
            return false;
        }

        $hashed = (string) ($row['password'] ?? '');
        if (!password_verify($password, $hashed)) {
            return false;
        }

        $user = new $modelClass($row, true);
        $this->login($user);

        return true;
    }

    public function login(Model $user): void
    {
        $this->session->regenerate();
        $this->session->put('_auth_id', $user->{$user->getPrimaryKey()});
        $this->cachedUser = $user;
    }

    public function logout(): void
    {
        $this->session->forget('_auth_id');
        $this->session->regenerateToken();
        $this->cachedUser = null;
    }

    public function id(): int|string|null
    {
        $id = $this->session->get('_auth_id');
        return is_int($id) || is_string($id) ? $id : null;
    }

    public function check(): bool
    {
        return $this->id() !== null;
    }

    public function guest(): bool
    {
        return !$this->check();
    }

    public function user(): ?Model
    {
        if ($this->cachedUser !== null) {
            return $this->cachedUser;
        }

        $id = $this->id();
        if ($id === null) {
            return null;
        }

        /** @var class-string<Model> $modelClass */
        $modelClass = $this->userModel;
        $this->cachedUser = $modelClass::find($id);
        return $this->cachedUser;
    }
}
