@extends('layouts.app')

@section('title', 'Profile')

@section('content')
<div class="container">
    <div class="page-head">
        <h1>Profile</h1>
        <p>Keep your details current so borrowers and lenders can reach you after a request is approved.</p>
    </div>

    @include('partials.account-nav')

    <div class="row g-4">
        <div class="col-lg-7">
            <form method="POST" action="{{ route('profile.update') }}" class="panel" novalidate>
                @csrf @method('PUT')
                <h2 class="panel-title">Your details</h2>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror" required>
                        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="neighbourhood" class="form-label">Neighbourhood or campus</label>
                        <input id="neighbourhood" type="text" name="neighbourhood" value="{{ old('neighbourhood', $user->neighbourhood) }}" class="form-control @error('neighbourhood') is-invalid @enderror">
                        @error('neighbourhood')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label for="phone" class="form-label">Phone</label>
                        <input id="phone" type="tel" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                        @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label for="bio" class="form-label">About you</label>
                        <textarea id="bio" name="bio" maxlength="500" class="form-control @error('bio') is-invalid @enderror" placeholder="A line or two for people who may lend to you or borrow from you">{{ old('bio', $user->bio) }}</textarea>
                        @error('bio')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
                <button type="submit" class="btn btn-primary mt-4">Save changes</button>
            </form>
        </div>

        <div class="col-lg-5">
            <form method="POST" action="{{ route('profile.password') }}" class="panel" novalidate>
                @csrf @method('PUT')
                <h2 class="panel-title">Change password</h2>
                <div class="mb-3">
                    <label for="current_password" class="form-label">Current password</label>
                    <input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" autocomplete="current-password" required>
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="new_password" class="form-label">New password</label>
                    <input id="new_password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" autocomplete="new-password" required>
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@else<div class="form-text">At least 8 characters with letters and numbers.</div>@enderror
                </div>
                <div class="mb-3">
                    <label for="new_password_confirmation" class="form-label">Confirm new password</label>
                    <input id="new_password_confirmation" type="password" name="password_confirmation" class="form-control" autocomplete="new-password" required>
                </div>
                <button type="submit" class="btn btn-primary">Update password</button>
            </form>
        </div>
    </div>
</div>
@endsection
