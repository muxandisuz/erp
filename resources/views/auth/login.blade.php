<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tizimga kirish — Savdo va Ombor Boshqaruvi</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 flex items-center justify-center p-4 antialiased relative">
    <button type="button"
            onclick="toggleLoginTheme()"
            class="fixed top-4 right-4 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-semibold shadow-sm cursor-pointer">
        <span id="loginThemeText">🌙 Qora fon</span>
    </button>

    <div class="w-full max-w-md modal-card">
        <div class="text-center mb-8">
            <div class="w-14 h-14 rounded-2xl bg-indigo-600 text-white font-bold text-2xl flex items-center justify-center mx-auto mb-4 shadow-xl shadow-indigo-600/30">
                SB
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Savdo va Ombor Boshqaruvi</h1>
            <p class="text-sm text-slate-500 mt-1">Admin panelga kirish uchun login va parolni kiriting</p>
        </div>

        <div class="bg-white rounded-2xl shadow-xl p-6 sm:p-8 border border-slate-200">
            @if($errors->any())
                <div class="mb-5 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-700 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}" class="space-y-5">
                @csrf
                <div>
                    <label for="login" class="block text-sm font-semibold text-slate-700 mb-1.5">Login</label>
                    <input type="text"
                           id="login"
                           name="login"
                           value="{{ old('login', 'admin') }}"
                           required
                           autofocus
                           placeholder="Masalan: admin"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none transition">
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 mb-1.5">Parol</label>
                    <input type="password"
                           id="password"
                           name="password"
                           required
                           placeholder="••••••••"
                           class="w-full rounded-xl border border-slate-300 px-4 py-2.5 text-sm text-slate-900 focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none transition">
                </div>

                <div class="flex items-center justify-between text-sm">
                    <label class="inline-flex items-center gap-2 text-slate-600 cursor-pointer">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Eslab qolish</span>
                    </label>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-lg shadow-indigo-600/25 transition cursor-pointer">
                    Tizimga kirish
                </button>
            </form>
        </div>
    </div>

    <script>
        function syncLoginThemeBtn() {
            const isDark = document.documentElement.classList.contains('dark');
            document.getElementById('loginThemeText').textContent = isDark ? '☀️ Oq fon' : '🌙 Qora fon';
        }
        function toggleLoginTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            syncLoginThemeBtn();
        }
        syncLoginThemeBtn();
    </script>
</body>
</html>
