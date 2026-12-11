@extends('fastpanel::auth.layouts.auth')

@section('title', 'Confirm Password')
@section('heading', 'Confirm your password')
@section('subheading', 'For your security, please confirm your password to continue')

@section('content')
<form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('password.confirm')) }}">
    @csrf

    <div class="form-group">
        <label for="password">Password</label>
        <input type="password" name="password" id="password" required autocomplete="current-password" placeholder="••••••••">
        @error('password')
            <div class="error">{{ $message }}</div>
        @enderror
    </div>

    <button type="submit" class="btn-primary">Confirm Password</button>
</form>

<div class="auth-footer">
    <a href="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('login')) }}">Back to sign in</a>
</div>
@endsection
