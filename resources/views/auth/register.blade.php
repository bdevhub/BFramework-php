@extends('layouts.app')

@section('title', 'Create Account - BFramework')

@section('content')
    <div style="max-width: 440px; margin: 2rem auto;">
        <div class="card">
            <h2 style="margin: 0 0 0.4rem;">Create Account</h2>
            <p style="margin: 0 0 1.5rem; color: #94a3b8; font-size: 0.92rem;">Register a new user (requires running <code>php bframe migrate</code> first).</p>

            <form method="POST" action="{{ route('register') }}">
                @csrf
                <div class="form-group">
                    <label for="name">Name</label>
                    <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                    @error('name')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email">Email Address</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                    @error('email')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" class="form-control" required>
                    @error('password')
                        <div class="error-text">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Confirm Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required>
                </div>

                <button type="submit" class="btn" style="width:100%; margin-top:0.5rem;">Register</button>
            </form>
        </div>
    </div>
@endsection
