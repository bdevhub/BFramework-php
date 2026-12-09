@extends('layouts.app')

@section('title', '404 Not Found')

@section('content')
    <div style="text-align:center; padding: 5rem 1rem;">
        <h1 style="font-size: 5rem; margin: 0; color: #f43f5e;">404</h1>
        <p style="color: #94a3b8; font-size: 1.15rem; margin: 0.5rem 0 2rem;">
            {{ $message ?? 'The page you are looking for could not be found.' }}
        </p>
        <a href="{{ route('home') }}" class="btn">Back to Home</a>
    </div>
@endsection
