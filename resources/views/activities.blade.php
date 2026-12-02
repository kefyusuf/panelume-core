@extends('fastpanel::layouts.panel')

@section('title', 'Activity Log')
@section('pageTitle', 'Activity Log')

@section('content')
    @php $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin'); @endphp
    <fp-activity-log
        activities-url="/{{ $prefix }}/api/activities"
        id="activity-log"
    ></fp-activity-log>
@endsection
