@extends('fastpanel::auth.layouts.auth')

@section('title', 'Reset Password')
@section('heading', 'Reset your password')
@section('subheading', 'Choose a new password for your account')

@section('content')
<form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('password.update')) }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email', $email ?? '') }}" required autofocus autocomplete="email" placeholder="you@example.com" @readonly(isset($email))>
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password">New Password</label>
        <input type="password" name="password" id="password" required autocomplete="new-password" placeholder="••••••••">
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password_confirmation">Confirm New Password</label>
        <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
    </div>

    <button type="submit" class="btn-primary">Reset Password</button>
</form>

<div class="auth-footer">
    <a href="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('login')) }}">Back to sign in</a>
</div>
@endsection
