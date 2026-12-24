@extends('layouts.admin')

@section('title', 'Account Security & Multi-Factor Authentication')

@section('content')
<div class="max-w-4xl space-y-6">
    @if(session('two_factor_recovery_codes_once'))
        <x-ui.card :ivory="true" padding="p-6" class="border-[#C6A66B] space-y-3">
            <h2 class="text-sm font-bold text-[#182B28]">Save Your Single-Use Recovery Codes Now</h2>
            <p class="text-xs text-[#53615D]">These recovery codes are shown only once. Store them in an encrypted password manager.</p>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-xs font-bold text-[#063833]">
                @foreach(session('two_factor_recovery_codes_once') as $rc)
                    <div class="bg-white border border-[#E6E9E5] rounded-lg px-3 py-2 text-center">{{ $rc }}</div>
                @endforeach
            </div>
        </x-ui.card>
    @endif

    <x-ui.card padding="p-6" class="space-y-5">
        <div class="flex items-center justify-between border-b border-[#E6E9E5] pb-4">
            <div>
                <h1 class="text-lg font-bold text-[#182B28]">Multi-Factor Authentication (TOTP 2FA)</h1>
                <p class="text-xs text-[#53615D]">Protect clinical and administrative access with Google Authenticator, Authy, or 1Password.</p>
            </div>
            <x-ui.badge :variant="$user->hasTwoFactorEnabled() ? 'success' : 'gold'">
                {{ $user->hasTwoFactorEnabled() ? 'ENABLED' : 'OPTIONAL — NOT ENABLED' }}
            </x-ui.badge>
        </div>

        @if($user->hasTwoFactorEnabled())
            <p class="text-xs text-[#53615D]">Enabled since <strong class="text-[#182B28]">{{ $user->two_factor_confirmed_at->format('M d, Y g:i A') }}</strong>.</p>
            <form action="{{ route('admin.account.2fa.disable') }}" method="POST" class="flex flex-wrap gap-3 items-end">
                @csrf
                <x-ui.input type="password" name="current_password" label="Confirm Password to Disable 2FA" required />
                <x-ui.button type="submit" variant="danger" size="md">Disable 2FA</x-ui.button>
            </form>
        @elseif($pendingSecret)
            <div class="bg-[#F7F5F0] border border-[#E6E9E5] rounded-2xl p-5 space-y-3 text-xs">
                <p class="font-bold text-[#182B28]">Step 1: Add this setup key to your authenticator app:</p>
                <div class="font-mono text-sm font-bold bg-white border border-[#E6E9E5] rounded-xl px-4 py-2.5 text-[#063833] break-all">{{ $pendingSecret }}</div>
                <p class="text-[11px] text-[#53615D] break-all">OTPAuth URI: <code>{{ $provisioningUri }}</code></p>
            </div>
            <form action="{{ route('admin.account.2fa.confirm') }}" method="POST" class="flex flex-wrap gap-3 items-end">
                @csrf
                <x-ui.input name="code" label="Step 2: Enter 6-Digit Verification Code" placeholder="123456" required />
                <x-ui.button type="submit" variant="primary" size="md">Confirm &amp; Activate 2FA</x-ui.button>
            </form>
        @else
            <form action="{{ route('admin.account.2fa.enable') }}" method="POST">
                @csrf
                <x-ui.button type="submit" variant="primary" size="md" icon="shield-check">Set Up Authenticator App (2FA)</x-ui.button>
            </form>
        @endif
    </x-ui.card>

    <x-ui.card padding="p-6" class="space-y-5">
        <div class="border-b border-[#E6E9E5] pb-4">
            <h2 class="text-lg font-bold text-[#182B28]">Change Staff Password</h2>
            <p class="text-xs text-[#53615D]">Requires minimum 12 characters with uppercase, lowercase, number, and symbol.</p>
        </div>
        <form action="{{ route('admin.account.password') }}" method="POST" class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
            @csrf
            <x-ui.input type="password" name="current_password" label="Current Password" required />
            <x-ui.input type="password" name="password" label="New Strong Password" required />
            <x-ui.input type="password" name="password_confirmation" label="Confirm New Password" required />
            <div class="sm:col-span-3 flex justify-end">
                <x-ui.button type="submit" variant="primary" size="md" icon="lock">Update Password</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</div>
@endsection
