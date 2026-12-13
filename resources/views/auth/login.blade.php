@extends('layouts.app')

@section('title', 'Sign in')

@section('content')
<div class="container auth-wrap">
    <div class="auth-card">
        <div class="panel">
            <h1 class="mb-1" style="font-size:1.9rem">Welcome back</h1>
            <p class="text-muted mb-4">Sign in to manage your items and requests.</p>

            <form method="POST" action="{{ route('login') }}" novalidate>
                @csrf
                <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus autocomplete="email">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="current-password">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                    <label class="form-check-label" for="remember">Keep me signed in on this device</label>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg">Sign in</button>
            </form>

            <p class="text-center text-muted mt-4 mb-0">New here? <a href="{{ route('register') }}">Create an account</a></p>
        </div>

        @if(app()->environment('local'))
            <div class="panel mt-3 small">
                <strong>Demo accounts</strong> <span class="text-muted">(local environment only)</span>
                <div class="mt-2 text-muted">
                    Admin: <code>admin@shareshelf.test</code><br>
                    Member: <code>maryam@shareshelf.test</code><br>
                    Password for all: <code>password</code>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
