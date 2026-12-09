@extends('layouts.app')

@section('title', 'Sign In - BFramework')

@section('content')
    <div style="max-width: 440px; margin: 2.5rem auto;">
        <div class="card">
            <h2 style="margin: 0 0 0.4rem;">Sign In</h2>
            <p style="margin: 0 0 1.5rem; color: #94a3b8; font-size: 0.92rem;">Welcome back! Enter your credentials below.</p>

            <form method="POST" action="{{ route('login') }}">
                @csrf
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

                <button type="submit" class="btn" style="width:100%; margin-top:0.5rem;">Sign In</button>
            </form>
        </div>
    </div>
@endsection
