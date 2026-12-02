@extends('fastpanel::layouts.panel')

@section('title', __('fastpanel.permission.title'))
@section('pageTitle', __('fastpanel.permission.title'))

@section('content')
    @php $prefix = $panelPrefix ?? config('fastpanel.prefix', 'admin'); @endphp
    <div style="display:grid;grid-template-columns:320px 1fr;gap:24px;">
        <fp-roles-manager
            roles-url="/{{ $prefix }}/api/permissions/roles"
            permissions-url="/{{ $prefix }}/api/permissions/list"
            id="roles-manager"
        ></fp-roles-manager>
        <fp-role-permissions
            role-id="0"
            permissions-url="/{{ $prefix }}/api/permissions/list"
            id="role-permissions"
        ></fp-role-permissions>
    </div>

    <div style="margin-top:24px;">
        <fp-user-roles
            roles-url="/{{ $prefix }}/api/permissions/roles"
            users-url="/{{ $prefix }}/api/users"
        ></fp-user-roles>
    </div>
@endsection

@push('scripts')
<script>
    document.getElementById('roles-manager')?.addEventListener('role-selected', (e) => {
        const detail = e.detail;
        const permGrid = document.getElementById('role-permissions');
        if (permGrid && detail.roleId) {
            permGrid.roleId = detail.roleId;
        } else if (permGrid) {
            permGrid.roleId = 0;
        }
    });
</script>
@endpush
