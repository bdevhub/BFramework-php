<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use BFramework\Auth\Auth;
use BFramework\Http\RedirectResponse;
use BFramework\Http\Request;
use BFramework\Http\Response;

class AuthController extends Controller
{
    public function showLogin(): Response
    {
        return $this->view('auth.login');
    }

    public function login(Request $request, Auth $auth): Response
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|min:6',
        ]);

        if ($auth->attempt($credentials)) {
            return RedirectResponse::toRoute('home')->with('status', 'Welcome back!');
        }

        return back()
            ->withErrors(['email' => ['Invalid email or password.']])
            ->withInput(['email' => $credentials['email']]);
    }

    public function showRegister(): Response
    {
        return $this->view('auth.register');
    }

    public function register(Request $request, Auth $auth): Response
    {
        $data = $request->validate([
            'name' => 'required|string|min:2|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => password_hash((string) $data['password'], PASSWORD_BCRYPT),
        ]);

        $auth->login($user);

        return RedirectResponse::toRoute('home')->with('status', 'Account created successfully!');
    }

    public function logout(Auth $auth): Response
    {
        $auth->logout();
        return RedirectResponse::toRoute('home')->with('status', 'You have been logged out.');
    }
}
