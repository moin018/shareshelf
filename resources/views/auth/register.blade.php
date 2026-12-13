@extends('layouts.app')

@section('title', 'Create account')

@section('content')
<div class="container auth-wrap">
    <div class="auth-card wide">
        <div class="panel">
            <h1 class="mb-1" style="font-size:1.9rem">Join ShareShelf</h1>
            <p class="text-muted mb-4">It takes a minute. Your email and phone are only shared with people whose requests you approve.</p>

            <form method="POST" action="{{ route('register') }}" novalidate>
                @csrf
                <div class="row g-3">
                    <div class="col-12">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" type="text" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="email">
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="neighbourhood" class="form-label">Neighbourhood or campus <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="neighbourhood" type="text" name="neighbourhood" value="{{ old('neighbourhood') }}" class="form-control @error('neighbourhood') is-invalid @enderror" placeholder="e.g. Gulshan, North Campus">
                        @error('neighbourhood')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone <span class="text-muted fw-normal">(optional)</span></label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone') }}" class="form-control @error('phone') is-invalid @enderror" placeholder="+92 300 1234567" autocomplete="tel">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password" class="form-label">Password</label>
                        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
                        @error('password')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">At least 8 characters with letters and numbers.</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation" class="form-label">Confirm password</label>
                        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary w-100 btn-lg mt-4">Create account</button>
            </form>

            <p class="text-center text-muted mt-4 mb-0">Already a member? <a href="{{ route('login') }}">Sign in</a></p>
        </div>
    </div>
</div>
@endsection
