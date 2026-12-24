@extends('layouts.app')

@section('title', 'Two-Factor Verification | Maxcare Clinics')

@section('content')
<section class="py-16 bg-[#F7F5F0] min-h-[70vh] flex items-center">
    <div class="max-w-md mx-auto w-full px-4">
        <x-ui.card padding="p-8" class="space-y-6">
            <div class="text-center space-y-2">
                <x-ui.badge variant="teal">Multi-Factor Authentication</x-ui.badge>
                <h1 class="text-2xl font-extrabold text-[#182B28]">Verify Your Identity</h1>
                <p class="text-xs text-[#53615D]">Enter the 6-digit code from your authenticator app or a single-use recovery code.</p>
            </div>

            @if($errors->any())
                <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <form action="{{ route('login.two-factor.verify') }}" method="POST" class="space-y-4">
                @csrf
                <x-ui.input name="code" label="Authenticator or Recovery Code" placeholder="123456 or ABCD-EFGH" autocomplete="one-time-code" required autofocus />
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="shield-check">Verify &amp; Sign In</x-ui.button>
            </form>

            <div class="text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-[#063833] hover:underline">&larr; Back to Sign In</a>
            </div>
        </x-ui.card>
    </div>
</section>
@endsection
