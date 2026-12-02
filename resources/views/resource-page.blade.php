@extends('fastpanel::layouts.panel')

@php
    $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin');
    $parentId = $nestedParent['id'] ?? null;
    $parentSlug = $nestedParent['slug'] ?? null;
    $parentTitle = $nestedParent['title'] ?? null;
    $isNested = $parentId !== null && $parentSlug !== null;
    $apiBase = $isNested
        ? "/{$prefix}/api/{$parentSlug}/{$parentId}/{$resource}"
        : "/api/{$resource}";
    $schemaBase = "/schema/{$resource}";
@endphp

@section('title', ucfirst($resource))
@section('pageTitle', ucfirst($resource))

@section('content')
    @if ($isNested)
        <nav data-fp-nested-breadcrumb style="margin-bottom:12px;font-size:0.875rem;">
            <a href="/{{ $prefix }}/{{ $parentSlug }}" style="color:var(--fp-primary-color,#3b82f6);text-decoration:none;">
                ← {{ ucfirst($parentSlug) }}
            </a>
            <span style="color:var(--fp-text-muted,#64748b);"> / </span>
            <a href="/{{ $prefix }}/{{ $parentSlug }}/{{ $parentId }}" style="color:var(--fp-primary-color,#3b82f6);text-decoration:none;" data-fp-nested-parent-title>
                {{ $parentTitle ?: ('#'.$parentId) }}
            </a>
            <span style="color:var(--fp-text-muted,#64748b);"> / {{ ucfirst($resource) }}</span>
        </nav>
    @endif

    <fp-data-table
        schema-url="{{ $schemaBase }}/table"
        data-url="{{ $apiBase }}"
        form-url="{{ $schemaBase }}/form"
        resource-label="{{ ucfirst($resource) }}"
        resource-slug="{{ $resource }}"
        @if($isNested) parent-resource="{{ $parentSlug }}" parent-id="{{ $parentId }}" @endif
        @if(($userCan['update'] ?? false)) can-edit @endif
        @if(($userCan['delete'] ?? false)) can-delete @endif
        initial-data='{{ isset($initialData) ? json_encode($initialData) : 'null' }}'>
    </fp-data-table>
@endsection
