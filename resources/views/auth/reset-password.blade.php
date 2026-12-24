@extends('layouts.app')

@section('title', 'Set New Password | Maxcare Clinics')

@section('content')
<section class="py-16 bg-[#F7F5F0] min-h-[70vh] flex items-center">
    <div class="max-w-md mx-auto w-full px-4">
        <x-ui.card padding="p-8" class="space-y-6">
            <div class="text-center space-y-2">
                <x-ui.badge variant="teal">Secure Password Reset</x-ui.badge>
                <h1 class="text-2xl font-extrabold text-[#182B28]">Choose a Strong Password</h1>
                <p class="text-xs text-[#53615D]">Minimum 12 characters including uppercase, lowercase, number, and symbol.</p>
            </div>

            @if($errors->any())
                <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <x-ui.input type="email" name="email" label="Staff Email" :value="old('email', $email)" required />
                <x-ui.input type="password" name="password" label="New Password" required />
                <x-ui.input type="password" name="password_confirmation" label="Confirm New Password" required />
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="lock">Reset Password</x-ui.button>
            </form>
        </x-ui.card>
    </div>
</section>
@endsection
