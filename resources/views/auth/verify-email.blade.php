@extends('fastpanel::auth.layouts.auth')

@section('title', 'Verify Email')
@section('heading', 'Verify your email')
@section('subheading', 'A verification link has been sent to your email address')

@section('content')
<div class="alert alert-info">
    Before proceeding, please check your email for a verification link.
    If you did not receive the email, click the button below to request another.
</div>

<form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('verification.resend')) }}">
    @csrf
    <button type="submit" class="btn-primary">Resend Verification Email</button>
</form>

<div class="auth-footer" style="margin-top: 12px;">
    <form method="POST" action="{{ route(\Panelume\Panel\PanelAuthRouteRegistrar::currentRouteName('logout')) }}">
        @csrf
        <button type="submit" style="background:none;border:none;color:var(--fp-primary-color,#2563eb);cursor:pointer;font-size:0.85rem;font-weight:500;text-decoration:none;padding:0;">Logout</button>
    </form>
</div>
@endsection
