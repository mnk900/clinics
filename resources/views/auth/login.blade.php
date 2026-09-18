<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Login | Maxcare Clinics Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        red: { 600: '#DC2626', 700: '#B91C1C', 800: '#991B1B' },
                        rose: { 500: '#F43F5E', 600: '#E11D48' }
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-slate-950 text-white min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full bg-slate-900 rounded-3xl p-8 border border-slate-800 shadow-2xl space-y-6">
        <div class="text-center space-y-3">
            <div class="w-16 h-16 bg-white rounded-2xl p-1.5 border border-slate-700 mx-auto flex items-center justify-center shadow-lg">
                <img src="{{ asset(\App\Models\ClinicSetting::getValue('site_logo', 'images/logo.png')) }}" alt="Maxcare Clinics Logo" class="h-full w-full object-contain">
            </div>
            <div>
                <h2 class="text-2xl font-extrabold text-white font-heading">MAXCARE <span class="text-rose-500">CLINICS</span></h2>
                <p class="text-xs text-rose-400 font-semibold">{{ \App\Models\ClinicSetting::getValue('site_tagline', 'Care Comes First, Confidence Follows.') }}</p>
            </div>
            <p class="text-slate-400 text-xs border-t border-slate-800/80 pt-2">Sign in to staff & reception administrative portal</p>
        </div>

        @if ($errors->any())
            <div class="bg-rose-950/80 border border-rose-800 text-rose-200 text-xs p-3 rounded-xl">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('login') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Staff Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus placeholder="admin@maxcareclinics.pk"
                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Password</label>
                <input type="password" name="password" required placeholder="••••••••"
                       class="w-full bg-slate-950 border border-slate-800 rounded-xl px-4 py-3 text-white text-sm focus:ring-2 focus:ring-red-600 outline-none">
            </div>

            <div class="flex items-center justify-between text-xs text-slate-400">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded bg-slate-950 border-slate-800 text-red-600 focus:ring-0">
                    <span>Remember session</span>
                </label>
            </div>

            <button type="submit" class="w-full bg-red-700 hover:bg-red-800 text-white font-bold py-3.5 rounded-xl transition shadow-lg">
                Sign In to Desk
            </button>
        </form>

        <div class="text-center pt-4 border-t border-slate-800 text-xs text-slate-500">
            Default Demo Accounts:<br>
            <span class="text-slate-400">admin@maxcareclinics.pk</span> / <span class="text-slate-400">password</span><br>
            <span class="text-slate-400">reception@maxcareclinics.pk</span> / <span class="text-slate-400">password</span>
        </div>
    </div>

</body>
</html>
