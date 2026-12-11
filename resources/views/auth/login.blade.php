@extends('fastpanel::auth.layouts.auth')

@section('title', 'Login')
@section('heading', 'Sign in to your account')
@section('subheading', 'Enter your credentials to access the admin panel')

@section('content')
<form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('login')) }}">
    @csrf

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@example.com">
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required autocomplete="current-password" placeholder="••••••••">
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-row">
        <label>
            <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
            Remember me
        </label>
        @if (Route::has(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('password.request')))
            <a href="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('password.request')) }}">Forgot password?</a>
        @endif
    </div>

    <button type="submit" class="btn-primary">Sign in</button>
</form>

<div class="auth-footer">
    @if (Route::has(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('register')))
        Don't have an account? <a href="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('register')) }}">Register</a>
    @endif
</div>
@endsection
