# AI Integration

Panelume exposes a small provider-agnostic AI layer for text generation and optional schema-label enhancement.

## Provider Matrix

| Driver | Endpoint family | Config key |
|--------|------------------|------------|
| `openai` | Chat Completions API | `fastpanel.ai.drivers.openai` |
| `anthropic` | Messages API | `fastpanel.ai.drivers.anthropic` |
| `gemini` | Gemini Generate Content API | `fastpanel.ai.drivers.gemini` |

`fastpanel.ai.default` selects the driver resolved by `AiManager`.

## Configuration

```php
'ai' => [
    'default' => env('FASTPANEL_AI_DRIVER', 'openai'),
    'drivers' => [
        'openai' => [
            'api_key' => env('OPENAI_API_KEY'),
            'model' => env('OPENAI_MODEL', 'gpt-4o-mini'),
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
```

Environment variables:

- `FASTPANEL_AI_DRIVER`
- `OPENAI_API_KEY`, `OPENAI_MODEL`, `OPENAI_BASE_URL`
- `ANTHROPIC_API_KEY`, `ANTHROPIC_MODEL`, `ANTHROPIC_BASE_URL`
- `GEMINI_API_KEY`, `GEMINI_MODEL`, `GEMINI_BASE_URL`
- `FASTPANEL_AI_LABEL_ENHANCER`

## Services

`AiService` keeps the existing public API for field generation and delegates provider selection to `AiManager`.

```php
use Panelume\Ai\AiService;

$service = app(AiService::class);
$result = $service->generate('Write a product description');
```

## Streaming

`POST /admin/api/ai/stream` returns a `text/event-stream` response.

- Each model chunk is emitted as `event: chunk`.
- The payload shape is `{"content":"..."}`.
- Completion is emitted as `event: done` with `data: [DONE]`.
- Transport-level driver failures are emitted as `event: error`.

## Honest Naming

- `LabelDictionary` is the static dictionary-based label and help-text enhancer.
- `AiLabelEnhancer` is the real model-backed enhancement path.
- `AiLabelEnhancer` is guarded by `fastpanel.ai.label_enhancer.enabled` and falls back to `LabelDictionary` when disabled or when the provider returns no usable output.
