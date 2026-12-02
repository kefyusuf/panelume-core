@extends('fastpanel::layouts.panel')

@section('title', 'Theme Editor')
@section('pageTitle', 'Theme Editor')

@section('content')
    @php $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin'); @endphp
    <fp-theme-editor theme-id="0"></fp-theme-editor>
@endsection
