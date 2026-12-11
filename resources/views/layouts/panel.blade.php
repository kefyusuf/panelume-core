<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="fastpanel-prefix" content="/{{ trim($panelPrefix ?? config('fastpanel.prefix', 'admin'), '/') }}">
    <title>@yield('title', $panelTitle ?? 'Panelume') — Panelume</title>
    @if(request()->attributes->get('fp_theme_css'))
        <style>
            {!! request()->attributes->get('fp_theme_css') !!}
        </style>
    @endif
    {!! app(\Panelume\Support\AssetManager::class)->scriptTag('index.js') !!}
    @hasSection('head')
        @yield('head')
    @endif
</head>
<body>
    <fp-app-shell page-title="@yield('pageTitle', $panelTitle ?? 'Panelume')"
        id="app-shell"
        panel-prefix="{{ trim($panelPrefix ?? config('fastpanel.prefix', 'admin'), '/') }}"
        available-locales='@json(config('fastpanel.available_locales', ["en" => "English"]))'
        current-locale="{{ app()->getLocale() }}">
        @yield('content')
    </fp-app-shell>
    @hasSection('afterShell')
        @yield('afterShell')
    @else
        <fp-notification-center></fp-notification-center>
    @endif
    <script>
        (function() {
            var prefix = '{{ $panelPrefix ?? config("fastpanel.prefix", "admin") }}';
            fetch('/' + prefix + '/panel/config', { credentials: 'include' })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    var shell = document.getElementById('app-shell');
                    window.Panelume = Object.assign({}, window.Panelume || {}, {
                        prefix: '/' + prefix.replace(/^\/+/, ''),
                        panelConfig: data
                    });
                    if (shell) {
                        shell.panelConfig = data;
                        if (data.navigation) shell.navItems = data.navigation;
                    }
                })
                .catch(function() {});
        })();
    </script>
    @stack('scripts')
</body>
</html>
