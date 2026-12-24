@extends('layouts.app')

@section('title', 'Reset Staff Password | Maxcare Clinics')

@section('content')
<section class="py-16 bg-[#F7F5F0] min-h-[70vh] flex items-center">
    <div class="max-w-md mx-auto w-full px-4">
        <x-ui.card padding="p-8" class="space-y-6">
            <div class="text-center space-y-2">
                <x-ui.badge variant="teal">Account Recovery</x-ui.badge>
                <h1 class="text-2xl font-extrabold text-[#182B28]">Forgot Your Password?</h1>
                <p class="text-xs text-[#53615D]">Enter your official staff email address to receive a time-limited (30-minute) password reset link.</p>
            </div>

            @if(session('status'))
                <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
            @endif
            @if($errors->any())
                <x-ui.alert variant="danger">{{ $errors->first() }}</x-ui.alert>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="space-y-4">
                @csrf
                <x-ui.input type="email" name="email" label="Official Staff Email" :value="old('email')" required autofocus />
                <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="mail">Send Secure Reset Link</x-ui.button>
            </form>

            <div class="text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-[#063833] hover:underline">&larr; Return to Staff Login</a>
            </div>
        </x-ui.card>
    </div>
</section>
@endsection
