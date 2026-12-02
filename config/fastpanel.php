<?php

declare(strict_types=1);

use Panelume\Models\JobStatus;

return [
    'prefix' => env('FASTPANEL_PREFIX', 'admin'),

    'middleware' => ['web', 'auth'],

    'mode' => env('FASTPANEL_MODE', 'full'),

    'resources' => [],

    'pagination' => ['max_per_page' => 100],

    'public_operations' => [],

    'pages' => [],

    /*
    |--------------------------------------------------------------------------
    | Renderer Plugins
    |--------------------------------------------------------------------------
    |
    | Bounded field/column contributions for the Lit reference renderer.
    | Integrity hashes are optional and are not a trust signal.
    |
    */
    'renderer_plugins' => [],

    'notifications' => [
        'position' => 'bottom-right',
        'max_visible' => 5,
        'durations' => [
            'success' => 5000,
            'info' => 7000,
            'warning' => 8000,
            'error' => 0,
        ],
        'sse' => [
            // SSE holds a PHP worker per open tab; disable behind environments
            // that cannot spare workers (single-worker dev servers, shared
            // hosting) and let the UI fall back to polling.
            'enabled' => env('FASTPANEL_SSE_ENABLED', true),
            'driver' => env('FASTPANEL_SSE_DRIVER', 'auto'),
            'max_duration' => 300,
            'refresh_interval' => 500,
            'max_connections_per_user' => 3,
            'heartbeat_interval' => 30,
            'fallback_poll_interval' => 3000,
        ],
    ],

    'retry' => [
        'max_attempts' => 5,
        'base_delay_ms' => 500,
        'max_delay_ms' => 10000,
    ],

    /*
    |--------------------------------------------------------------------------
    | Multi-Panel Configuration
    |--------------------------------------------------------------------------
    |
    | Define multiple admin panels with independent prefixes, middleware,
    | resources, and modes. When this section is empty or absent, the
    | legacy top-level config keys (prefix, middleware, mode) are used
    | to create a single default 'admin' panel.
    |
    | Precedence note: for the 'admin' panel the legacy top-level keys
    | (prefix, middleware, mode) OVERRIDE this section's values; they are
    | read at runtime via config()->set() and FASTPANEL_* env vars. For
    | every other panel id, only this section's values apply.
    |
    */
    'panels' => [
        'admin' => [
            'access_policy' => 'gate',
            'prefix' => env('FASTPANEL_PREFIX', 'admin'),
            'middleware' => ['web', 'auth'],
            'resources' => ['*'],
            'mode' => 'full',
            'branding' => ['title' => 'Panelume'],
            'auth' => ['enabled' => true, 'guards' => ['web']],
            'channel_guards' => ['web' => ['web']],
            'public_operations' => [],
        ],
        'api' => [
            'access_policy' => 'gate',
            'prefix' => 'api/fast-panel',
            'middleware' => ['api', 'auth'],
            'resources' => ['*'],
            'mode' => 'headless',
            'branding' => ['title' => 'Panelume API'],
            'auth' => ['enabled' => false],
            // Deny all trusted headless access until the host supplies and maps
            // an existing token guard here. Panelume does not require Sanctum.
            'channel_guards' => ['headless' => []],
            'public_operations' => [],
        ],
    ],

    'auth' => [
        'enabled' => env('FASTPANEL_AUTH_ENABLED', true),
        'registration' => false,
        'rate_limits' => [
            'login' => env('FASTPANEL_AUTH_LOGIN_ATTEMPTS', 10),
            'register' => 5,
            'password-email' => 5,
            'password-reset' => 5,
            'password-confirm' => 5,
        ],
        'providers' => [
            'users' => [
                'model' => env('AUTH_MODEL', 'App\Models\User'),
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Localization
    |--------------------------------------------------------------------------
    |
    | Default locale for the admin panel and list of available locales.
    | The locale must match a subdirectory under resources/lang/.
    |
    */
    'locale' => env('FASTPANEL_LOCALE', env('APP_LOCALE', 'en')),

    'available_locales' => [
        'en' => 'English',
        'tr' => 'Türkçe',
        'de' => 'Deutsch',
        'fr' => 'Français',
    ],

    /*
    |--------------------------------------------------------------------------
    | Permissions
    |--------------------------------------------------------------------------
    |
    | Configuration for Spatie Permission integration.
    | All settings take effect only when spatie/laravel-permission is installed.
    |
    */
    'audit' => [
        'sensitive_key_fragments' => ['password', 'secret', 'token'],
        'auth_events' => env('FASTPANEL_AUDIT_AUTH_EVENTS', true),
    ],

    'permissions' => [
        'user_model' => env('FASTPANEL_USER_MODEL', 'App\\Models\\User'),
        'auto_create' => true,
        'guard' => 'web',
        'super_admin_role' => 'Super Admin',
    ],

    /*
    |--------------------------------------------------------------------------
    | Media
    |--------------------------------------------------------------------------
    |
    | basic    : files are stored on the public disk, no database records
    |            (gallery delete/reorder are unavailable)
    | database : uploads are tracked in fastpanel_media, enabling gallery
    |            delete and drag-to-reorder persistence
    |
    */
    'media' => [
        'driver' => env('FASTPANEL_MEDIA_DRIVER', 'basic'),
    ],

    /*
    |--------------------------------------------------------------------------
    | CSV Import (Phase 11)
    |--------------------------------------------------------------------------
    |
    | disk        : storage disk the uploaded CSV and failed-row files use
    | max_size_kb : upload ceiling mirrored from the media upload handler
    | max_errors  : per-row validation errors reported by a preview response
    |
    */
    'import' => [
        'disk' => env('FASTPANEL_IMPORT_DISK', 'local'),
        'max_size_kb' => env('FASTPANEL_IMPORT_MAX_SIZE_KB', 10240),
        'max_errors' => env('FASTPANEL_IMPORT_MAX_ERRORS', 100),
    ],

    /*
    |--------------------------------------------------------------------------
    | Exports (queued CSV / XLSX / PDF)
    |--------------------------------------------------------------------------
    |
    | disk              : storage disk holding generated export files
    | job_status_model  : Eloquent model tracking queued job progress;
    |                     override to persist job status in your own table
    |
    */
    'export' => [
        'disk' => env('FASTPANEL_EXPORT_DISK', 'local'),
        'job_status_model' => env('FASTPANEL_JOB_STATUS_MODEL', JobStatus::class),
    ],

    /*
    |--------------------------------------------------------------------------
    | Assets
    |--------------------------------------------------------------------------
    |
    | vite_dev_url : Vite dev server used when APP_ENV is local and the dev
    |                server is reachable
    | asset_url    : published path serving the compiled UI bundle
    |
    */
    'assets' => [
        'vite_dev_url' => env('FASTPANEL_VITE_DEV_URL', 'http://localhost:5173'),
        'asset_url' => env('FASTPANEL_ASSET_URL', '/vendor/fastpanel'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Column Preferences
    |--------------------------------------------------------------------------
    |
    | Where per-user table column preferences are persisted:
    | 'cache' or a cache store name.
    |
    */
    'column_preference_store' => env('FASTPANEL_COLUMN_PREFERENCE_STORE', 'cache'),

    'ai' => [
        'label_dictionary_key' => env('FASTPANEL_AI_KEY'),
        // 'stub' streams deterministic offline chunks — useful for browser
        // tests and local development without provider credentials.
        'default' => env('FASTPANEL_AI_DRIVER', 'openai'),

        // Rate limit applied to AI endpoints ("max attempts, per minutes").
        'rate_limit' => env('FASTPANEL_AI_RATE_LIMIT', '10,1'),

        'drivers' => [
            'openai' => [
                'api_key' => env('OPENAI_API_KEY', env('FASTPANEL_AI_API_KEY')),
                'model' => env('OPENAI_MODEL', env('FASTPANEL_AI_MODEL', 'gpt-4o-mini')),
                'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
            ],
            'anthropic' => [
                'api_key' => env('ANTHROPIC_API_KEY'),
                'model' => env('ANTHROPIC_MODEL', 'claude-3-5-sonnet-20241022'),
                'base_url' => env('ANTHROPIC_BASE_URL', 'https://api.anthropic.com/v1'),
            ],
            'gemini' => [
                'api_key' => env('GEMINI_API_KEY'),
                'model' => env('GEMINI_MODEL', 'gemini-1.5-flash'),
                'base_url' => env('GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            ],
        ],
        'label_enhancer' => [
            'enabled' => env('FASTPANEL_AI_LABEL_ENHANCER', false),
        ],
    ],

    'plugin_marketplace' => [
        'composer_binary' => env('FASTPANEL_COMPOSER_BINARY'),
        'packagist_url' => env('FASTPANEL_PACKAGIST_URL', 'https://packagist.org/search.json'),
        'search_timeout' => 10,
    ],
];
