@extends('fastpanel::layouts.panel')

@php
    $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin');
    $parentId = $nestedParent['id'] ?? null;
    $parentSlug = $nestedParent['slug'] ?? null;
    $parentTitle = $nestedParent['title'] ?? null;
    $isNested = $parentId !== null && $parentSlug !== null;
    $apiBase = $isNested
        ? "/{$prefix}/api/{$parentSlug}/{$parentId}/{$resource}"
        : "/{$prefix}/api/{$resource}";
    $backHref = $isNested
        ? "/{$prefix}/{$parentSlug}/{$parentId}/{$resource}"
        : "/{$prefix}/{$resource}";
@endphp

@section('title', ucfirst($resource) . ' #' . $id)
@section('pageTitle', ucfirst($resource) . ' #' . $id)

@section('afterShell')@endsection

@section('content')
    @if ($isNested)
        <nav style="margin-bottom:12px;font-size:0.875rem;">
            <a href="/{{ $prefix }}/{{ $parentSlug }}" style="color:var(--fp-primary-color,#3b82f6);text-decoration:none;">
                ← {{ ucfirst($parentSlug) }}
            </a>
            <span style="color:var(--fp-text-muted,#64748b);"> / </span>
            <a href="/{{ $prefix }}/{{ $parentSlug }}/{{ $parentId }}" style="color:var(--fp-primary-color,#3b82f6);text-decoration:none;">
                {{ $parentTitle ?: ('#'.$parentId) }}
            </a>
            <span style="color:var(--fp-text-muted,#64748b);"> / </span>
            <a href="/{{ $prefix }}/{{ $parentSlug }}/{{ $parentId }}/{{ $resource }}" style="color:var(--fp-primary-color,#3b82f6);text-decoration:none;">
                {{ ucfirst($resource) }}
            </a>
        </nav>
    @endif

    <div style="display:grid;grid-template-columns:1fr 1fr;gap:24px;align-items:start;">
        <div>
            @if ($hasInfolist)
                <fp-infolist
                    schema-url="/{{ $prefix }}/schema/{{ $resource }}/infolist"
                    data-url="{{ $apiBase }}/{{ $id }}">
                </fp-infolist>
            @else
                <fp-form-renderer
                    schema-url="/{{ $prefix }}/schema/{{ $resource }}/form"
                    data-url="{{ $apiBase }}/{{ $id }}"
                    readonly>
                </fp-form-renderer>
            @endif
            <div style="margin-top:16px">
                <a href="{{ $backHref }}" style="color:var(--fp-primary-color,#3b82f6);text-decoration:none;font-size:0.875rem;">&larr; @lang('fastpanel.nav.back', ['resource' => ucfirst($resource)])</a>
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:24px;">
            @foreach ($relations as $rel)
                <div style="background:var(--fp-card-bg,#fff);border:1px solid var(--fp-border-color,#e2e8f0);border-radius:var(--fp-radius-lg,8px);padding:16px;box-shadow:var(--fp-shadow-sm,0 1px 2px rgba(0,0,0,0.05));">
                    <h3 style="margin:0 0 12px;font-size:0.95rem;font-weight:600;color:var(--fp-text-color,#1e293b);">{{ $rel['label'] }}</h3>
                    <fp-data-table
                        schema-url="/schema/{{ $rel['resourceSlug'] }}/table"
                        data-url="/{{ $prefix }}/api/{{ $resource }}/{{ $id }}/relations/{{ $rel['name'] }}"
                        relation-config='@json($rel)'
                        parent-id="{{ $id }}">
                    </fp-data-table>
                </div>
            @endforeach
        </div>
    </div>
@endsection
