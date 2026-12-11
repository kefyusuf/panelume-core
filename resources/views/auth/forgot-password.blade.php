@extends('fastpanel::auth.layouts.auth')

@section('title', 'Forgot Password')
@section('heading', 'Forgot your password?')
@section('subheading', 'Enter your email and we\'ll send you a reset link')

@section('content')
<form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('password.email')) }}">
    @csrf

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autofocus autocomplete="email" placeholder="you@example.com">
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn-primary">Email Password Reset Link</button>
</form>

<div class="auth-footer">
    <a href="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('login')) }}">Back to sign in</a>
</div>
@endsection
