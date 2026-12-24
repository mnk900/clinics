@extends('layouts.admin')

@section('title', 'Roles & Permissions Matrix (RBAC)')

@section('content')
<div class="space-y-6">
    <x-ui.card padding="p-6" class="space-y-2">
        <h1 class="text-lg font-extrabold text-[#182B28]">Least-Privilege Role &amp; Permission Governance</h1>
        <p class="text-xs text-[#53615D]">Configure module-level permissions across all operational roles. Marketing personnel remain isolated from clinical PHI records, and every permission change is immutably audit-logged.</p>
    </x-ui.card>

    <div class="space-y-5">
        @foreach($roles as $role)
        @php $assigned = $role->permissions->pluck('name')->all(); @endphp
        <x-ui.card padding="p-6" class="space-y-4">
            <div class="flex flex-wrap justify-between items-center gap-2 border-b border-[#E6E9E5] pb-3">
                <div>
                    <h2 class="text-base font-bold text-[#182B28]">{{ $role->name }}</h2>
                    <p class="text-xs text-[#53615D]">{{ count($assigned) }} active permission(s)</p>
                </div>
                @if(in_array($role->name, ['Super Administrator', 'Super Admin'], true))
                    <x-ui.badge variant="gold">System Protected (Full Access)</x-ui.badge>
                @endif
            </div>

            <form action="{{ route('admin.roles.permissions', $role) }}" method="POST" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs">
                    @foreach($permissions as $perm)
                    <label class="flex items-center gap-2 p-2 rounded-lg bg-[#F7F5F0] border border-[#E6E9E5] cursor-pointer">
                        <input type="checkbox" name="permissions[]" value="{{ $perm->name }}"
                               {{ in_array($perm->name, $assigned, true) ? 'checked' : '' }}
                               {{ in_array($role->name, ['Super Administrator', 'Super Admin'], true) ? 'disabled' : '' }}
                               class="rounded text-[#063833]">
                        <span class="font-mono text-[11px] text-[#182B28] truncate">{{ $perm->name }}</span>
                    </label>
                    @endforeach
                </div>
                @if(! in_array($role->name, ['Super Administrator', 'Super Admin'], true))
                <div class="flex justify-end">
                    <x-ui.button type="submit" variant="primary" size="sm" icon="shield-check">Save {{ $role->name }} Permissions</x-ui.button>
                </div>
                @endif
            </form>
        </x-ui.card>
        @endforeach
    </div>
</div>
@endsection
