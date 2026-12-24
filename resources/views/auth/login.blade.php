<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Portal Sign In | Maxcare Clinics</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="{{ asset('css/maxcare-design-system.css') }}">
    <script src="https://unpkg.com/lucide@0.475.0/dist/umd/lucide.min.js"></script>
</head>
<body class="mc-theme bg-[#F7F5F0] text-[#53615D] min-h-screen flex items-center justify-center p-4">

    <main class="max-w-md w-full bg-white rounded-3xl p-8 sm:p-10 border border-[#E6E9E5] shadow-[0_12px_36px_rgba(6,56,51,0.08)] space-y-6">
        <div class="text-center space-y-3">
            <a href="{{ route('home') }}" class="w-16 h-16 bg-[#F7F5F0] rounded-2xl p-2 border border-[#E6E9E5] mx-auto flex items-center justify-center">
                <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
            </a>
            <div>
                <h1 class="mc-heading text-2xl font-extrabold text-[#182B28] tracking-tight">MAXCARE <span class="text-[#063833]">CLINICS</span></h1>
                <p class="text-xs text-[#8B6E36] font-semibold mt-0.5">{{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }}</p>
            </div>
            <p class="text-[#53615D] text-xs border-t border-[#E6E9E5] pt-3">Authorized Clinical, Reception, Camp &amp; Administrative Portal</p>
        </div>

        @if (session('status'))
            <x-ui.alert variant="success" title="Notice">
                {{ session('status') }}
            </x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger" title="Authentication Failed">
                {{ $errors->first() }}
            </x-ui.alert>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf
            <x-ui.input
                id="staff-email"
                name="email"
                type="email"
                label="Staff Email"
                :value="old('email')"
                required
                autofocus
                autocomplete="username"
                placeholder="name@maxcareclinics.pk"
                icon="mail"
            />

            <x-ui.input
                id="staff-password"
                name="password"
                type="password"
                label="Password"
                required
                autocomplete="current-password"
                placeholder="••••••••••••"
                icon="lock"
            />

            <div class="flex items-center justify-between text-xs text-[#53615D]">
                <label for="remember-me" class="flex items-center gap-2 cursor-pointer">
                    <input id="remember-me" type="checkbox" name="remember" class="rounded border-[#CDD4CE] text-[#063833] focus:ring-[#063833]">
                    <span>Keep me signed in</span>
                </label>
                <a href="{{ route('password.request') }}" class="text-[#063833] font-semibold hover:underline">Forgot password?</a>
            </div>

            <x-ui.button type="submit" variant="primary" size="lg" class="w-full" icon="shield-check">
                Sign In Securely
            </x-ui.button>

            <div class="text-center">
                <a href="{{ route('home') }}" class="text-xs text-[#53615D] hover:text-[#063833] font-medium">&larr; Back to Website</a>
            </div>
        </form>

        <p class="text-center pt-4 border-t border-[#E6E9E5] text-[11px] text-[#667571]">
            Protected by 10-role RBAC &amp; immutable clinical security audit logging.
        </p>
    </main>

    <script>if (window.lucide) { lucide.createIcons(); }</script>
</body>
</html>
