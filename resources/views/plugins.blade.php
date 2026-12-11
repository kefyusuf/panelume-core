@extends('fastpanel::layouts.panel')

@section('title', __('fastpanel.plugin.title'))
@section('pageTitle', __('fastpanel.plugin.title'))

@section('content')
    @php $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin'); @endphp
    <fp-plugins-manager plugins-url="/{{ $prefix }}/api/plugins"></fp-plugins-manager>
@endsection
