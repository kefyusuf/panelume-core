@extends('fastpanel::auth.layouts.auth')

@section('title', 'Register')
@section('heading', 'Create an account')
@section('subheading', 'Set up your admin panel account')

@section('content')
<form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('register')) }}">
    @csrf

    <div class="form-group">
        <label for="name">Name</label>
        <input type="text" name="name" id="name" value="{{ old('name') }}" required autofocus autocomplete="name" placeholder="John Doe">
        @error('name')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="email">Email</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="email" placeholder="you@example.com">
        @error('email')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required autocomplete="new-password" placeholder="••••••••">
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <div class="form-group">
        <label for="password_confirmation">Confirm Password</label>
        <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password" placeholder="••••••••">
    </div>

    <button type="submit" class="btn-primary">Register</button>
</form>

<div class="auth-footer">
    Already have an account? <a href="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('login')) }}">Sign in</a>
</div>
@endsection
