<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="fastpanel-prefix" content="/{{ trim(config('fastpanel.prefix', 'admin'), '/') }}">
    <title>@yield('title', 'Panelume') — Panelume</title>
    {!! app(\Panelume\Support\AssetManager::class)->scriptTag('index.js') !!}
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--fp-bg-color, #f1f5f9);
            color: var(--fp-text-color, #1e293b);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .auth-card {
            width: 100%;
            max-width: 420px;
            background: var(--fp-card-bg, #fff);
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius-lg, 12px);
            box-shadow: var(--fp-shadow-lg, 0 4px 24px rgba(0,0,0,0.08));
            padding: 32px;
        }
        .auth-logo {
            text-align: center;
            margin-bottom: 28px;
        }
        .auth-logo svg { height: 36px; width: auto; }
        .auth-logo h1 {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--fp-primary-color, #2563eb);
            margin-top: 8px;
            letter-spacing: -0.02em;
        }
        .auth-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .auth-header h2 {
            font-size: 1.15rem;
            font-weight: 600;
            color: var(--fp-text-color, #1e293b);
            margin-bottom: 4px;
        }
        .auth-header p {
            font-size: 0.875rem;
            color: var(--fp-text-muted, #64748b);
        }
        .form-group {
            margin-bottom: 18px;
        }
        .form-group label {
            display: block;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--fp-text-color, #1e293b);
            margin-bottom: 6px;
        }
        .form-group input[type="text"],
        .form-group input[type="email"],
        .form-group input[type="password"] {
            width: 100%;
            padding: 10px 14px;
            font-size: 0.9rem;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 8px);
            background: var(--fp-input-bg, #fff);
            color: var(--fp-text-color, #1e293b);
            outline: none;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-group input:focus {
            border-color: var(--fp-primary-color, #2563eb);
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
        }
        .form-group .error {
            font-size: 0.8rem;
            color: var(--fp-danger-color, #ef4444);
            margin-top: 4px;
        }
        .form-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }
        .form-row label { font-size: 0.85rem; display: flex; align-items: center; gap: 6px; cursor: pointer; }
        .form-row input[type="checkbox"] { width: 16px; height: 16px; accent-color: var(--fp-primary-color, #2563eb); }
        .form-row a { font-size: 0.85rem; color: var(--fp-primary-color, #2563eb); text-decoration: none; }
        .form-row a:hover { text-decoration: underline; }
        .btn-primary {
            width: 100%;
            padding: 11px 20px;
            font-size: 0.9rem;
            font-weight: 600;
            color: #fff;
            background: var(--fp-primary-color, #2563eb);
            border: none;
            border-radius: var(--fp-radius, 8px);
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-primary:hover { background: var(--fp-primary-hover, #2563eb); }
        .btn-primary:disabled { opacity: 0.6; cursor: not-allowed; }
        .btn-secondary {
            width: 100%;
            padding: 11px 20px;
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--fp-text-color, #1e293b);
            background: transparent;
            border: 1px solid var(--fp-border-color, #e2e8f0);
            border-radius: var(--fp-radius, 8px);
            cursor: pointer;
            transition: background 0.15s ease;
        }
        .btn-secondary:hover { background: var(--fp-bg-color, #f1f5f9); }
        .auth-footer {
            text-align: center;
            margin-top: 20px;
            font-size: 0.85rem;
            color: var(--fp-text-muted, #64748b);
        }
        .auth-footer a { color: var(--fp-primary-color, #2563eb); text-decoration: none; font-weight: 500; }
        .auth-footer a:hover { text-decoration: underline; }
        .alert {
            padding: 12px 16px;
            border-radius: var(--fp-radius, 8px);
            font-size: 0.85rem;
            margin-bottom: 18px;
        }
        .alert-success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .alert-danger { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .alert-info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
    </style>
</head>
<body>
    <div class="auth-card">
        <div class="auth-logo">
            <svg viewBox="0 0 40 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect x="2" y="2" width="36" height="32" rx="6" stroke="currentColor" stroke-width="3" fill="none"/>
                <path d="M12 14h16M12 20h12" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
            </svg>
            <h1>Panelume</h1>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        <div class="auth-header">
            <h2>@yield('heading')</h2>
            @hasSection('subheading')
                <p>@yield('subheading')</p>
            @endif
        </div>

        @yield('content')
    </div>
</body>
</html>
