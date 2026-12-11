@extends('fastpanel::layouts.panel')

@section('title', __('fastpanel.dashboard.title'))
@section('pageTitle', __('fastpanel.dashboard.title'))

@section('content')
    @php $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin'); @endphp
    <fp-dashboard dashboard-url="/{{ $prefix }}/api/dashboard" initial-widgets='{{ json_encode($initialWidgets ?? []) }}'></fp-dashboard>
@endsection
