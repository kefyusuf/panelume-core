@extends('fastpanel::layouts.panel')

@section('title', $page->getNavigationLabel())
@section('pageTitle', $page->getNavigationLabel())

@section('afterShell')@endsection

@section('content')
    <section data-page-slug="{{ $page->getSlug() }}">
        @if (!empty($headerActions))
            <header data-page-header>
                @foreach ($headerActions as $action)
                    <button type="button" data-page-action="{{ $action }}">{{ $action }}</button>
                @endforeach
            </header>
        @endif

        <div data-page-body>
            {!! $slot ?? '' !!}
        </div>

        @if (!empty($footerActions))
            <footer data-page-footer>
                @foreach ($footerActions as $action)
                    <button type="button" data-page-action="{{ $action }}">{{ $action }}</button>
                @endforeach
            </footer>
        @endif
    </section>
@endsection
