@extends('layouts.admin')

@section('title', 'Staff Accounts & 10-Role RBAC Management')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <x-ui.card class="lg:col-span-4 space-y-4" padding="p-6">
        <h1 class="text-base font-bold text-[#182B28] border-b border-[#E6E9E5] pb-3">Provision Staff Account</h1>
        <form action="{{ route('admin.users.store') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <x-ui.input name="name" label="Full Name" required />
            <x-ui.input type="email" name="email" label="Email Address" required />
            <x-ui.input name="phone_e164" label="Phone (+92...)" />
            <x-ui.input type="password" name="password" label="Strong Password (min 12 chars)" required minlength="12" />
            <x-ui.select name="role" label="RBAC Role" required>
                @foreach($roles as $role)
                    <option value="{{ $role->name }}">{{ $role->name }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.button type="submit" variant="primary" size="md" class="w-full" icon="user-plus">Create Staff Account</x-ui.button>
        </form>
    </x-ui.card>

    <div class="lg:col-span-8">
        <x-ui.table :headers="['Staff Member', 'Role Assignment & Status']">
            @foreach($users as $u)
            <tr class="hover:bg-[#F7F5F0]/60 transition">
                <td class="py-3.5 px-4 text-xs">
                    <strong class="text-[#182B28]">{{ $u->name }}</strong>
                    <div class="text-[#53615D]">{{ $u->email }}</div>
                    <div class="text-[11px] text-[#667571]">Last login: {{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</div>
                </td>
                <td class="py-3.5 px-4">
                    <form action="{{ route('admin.users.role', $u) }}" method="POST" class="flex flex-wrap items-center justify-end gap-2 text-xs">
                        @csrf
                        <select name="role" class="mc-control py-1.5 text-xs sm:w-52">
                            @foreach($roles as $role)
                                <option value="{{ $role->name }}" {{ $u->hasRole($role->name) ? 'selected' : '' }}>{{ $role->name }}</option>
                            @endforeach
                        </select>
                        <label class="flex items-center gap-1.5 font-semibold text-[#182B28]">
                            <input type="checkbox" name="is_active" value="1" {{ $u->is_active !== false ? 'checked' : '' }} class="rounded text-[#063833]"> Active
                        </label>
                        <x-ui.button type="submit" variant="secondary" size="sm">Save</x-ui.button>
                    </form>
                </td>
            </tr>
            @endforeach
        </x-ui.table>
    </div>
</div>
@endsection
