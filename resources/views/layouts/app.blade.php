<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="view-transition" content="same-origin">
    <title>@yield('title', 'Admin Panel') — Savdo va Ombor Boshqaruvi</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('theme');
            if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen transition-colors duration-200">
    <div id="topProgressBar" class="no-print"></div>
    @php
        /** @var \App\Models\User $currentUser */
        $currentUser = auth()->user();
        $canViewRoles = $currentUser->hasPermission('roles.view');
        $canViewUsers = $currentUser->hasPermission('users.view');
        $isAccessGroupActive = request()->routeIs('roles.*') || request()->routeIs('users.*');
    @endphp

    <!-- Mobil menyu foni -->
    <div id="mobileOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/60 z-30 hidden lg:hidden no-print"></div>

    <!-- Qo'zg'almas (Fixed) Chap Sidebar — scroll bo'lganda siljimaydi -->
    <aside id="sidebar" class="fixed inset-y-0 left-0 z-40 h-screen w-68 bg-slate-900 text-slate-100 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out no-print">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between shrink-0">
            <a href="{{ $currentUser->defaultHomeRoute() }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-lg text-white shadow-lg shadow-indigo-600/30">
                    SB
                </div>
                <div>
                    <div class="font-bold text-white text-base leading-tight">Savdo Boshqaruv</div>
                    <div class="text-xs text-slate-400">ERP & Ombor Tizimi</div>
                </div>
            </a>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1 cursor-pointer">
                ✕
            </button>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm font-medium">
            @php
                $navItems = [
                    ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Asosiy panel', 'icon' => '📊', 'permission' => 'dashboard.view'],
                    ['route' => 'sales.index', 'match' => 'sales.*', 'label' => 'Sotuvlar va Cheklar', 'icon' => '🧾', 'permission' => 'sales.view'],
                    ['route' => 'customers.index', 'match' => 'customers.*', 'label' => 'Mijozlar bazasi', 'icon' => '👥', 'permission' => 'customers.view'],
                    ['route' => 'products.index', 'match' => 'products.*', 'label' => 'Maxsulotlar paneli', 'icon' => '📦', 'permission' => 'products.view'],
                    ['route' => 'stock-receipts.index', 'match' => 'stock-receipts.*', 'label' => 'Kirim paneli', 'icon' => '📥', 'permission' => 'stock_receipts.view'],
                    ['route' => 'warehouse.index', 'match' => 'warehouse.*', 'label' => 'Ombor paneli', 'icon' => '🏭', 'permission' => 'warehouse.view'],
                    ['route' => 'suppliers.index', 'match' => 'suppliers.*', 'label' => "Ta'minotchilar", 'icon' => '🚚', 'permission' => 'suppliers.view'],
                    ['route' => 'expenses.index', 'match' => 'expenses.*', 'label' => 'Xarajatlar bo\'limi', 'icon' => '💸', 'permission' => 'expenses.view'],
                    ['route' => 'history.index', 'match' => 'history.*', 'label' => 'Tarix bo\'limi', 'icon' => '🕓', 'permission' => 'history.view'],
                ];
            @endphp

            @foreach($navItems as $item)
                @if($currentUser->hasPermission($item['permission']))
                    @php $isActive = request()->routeIs($item['match']); @endphp
                    <a href="{{ route($item['route']) }}"
                       class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ $isActive ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                        <span class="text-base">{{ $item['icon'] }}</span>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endif
            @endforeach

            <!-- Bitta kategoriyadagi 2 ta alohida panel: Rollar va Foydalanuvchilar -->
            @if($canViewRoles || $canViewUsers)
                <div class="pt-3 mt-2 border-t border-slate-800/80">
                    <button type="button"
                            onclick="toggleAccessCategory()"
                            class="w-full flex items-center justify-between px-3.5 py-2 rounded-xl text-xs font-bold uppercase tracking-wider {{ $isAccessGroupActive ? 'text-indigo-300 bg-slate-800/70' : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40' }} transition cursor-pointer">
                        <span class="flex items-center gap-2">
                            <span>🛡️</span>
                            <span>Rollar va Userlar</span>
                        </span>
                        <span id="accessCatArrow" class="text-[11px] transition-transform duration-150">▾</span>
                    </button>

                    <div id="accessCategoryMenu" class="sidebar-collapse mt-1 ml-3 pl-3 border-l border-slate-800 space-y-1">
                        @if($canViewRoles)
                            <a href="{{ route('roles.index') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm transition-colors {{ request()->routeIs('roles.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <span>🔐</span>
                                <span>Rollar paneli</span>
                            </a>
                        @endif

                        @if($canViewUsers)
                            <a href="{{ route('users.index') }}"
                               class="flex items-center gap-2.5 px-3 py-2 rounded-xl text-sm transition-colors {{ request()->routeIs('users.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                                <span>👤</span>
                                <span>Foydalanuvchilar</span>
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            <div class="pt-2">
                <a href="{{ route('profile.edit') }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ request()->routeIs('profile.*') ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base">⚙️</span>
                    <span>{{ $currentUser->isSuperAdmin() ? 'Admin profil' : 'Mening ma\'lumotlarim' }}</span>
                </a>
            </div>
        </nav>

        <div class="p-4 border-t border-slate-800 bg-slate-950/50 shrink-0">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('profile.edit') }}" class="min-w-0 hover:opacity-90">
                    <div class="text-sm font-semibold text-white truncate">{{ $currentUser->name }}</div>
                    <div class="text-xs text-slate-400 truncate">
                        {{ '@' . $currentUser->login }} •
                        <span class="text-indigo-400">
                            {{ $currentUser->isSuperAdmin() ? 'Bosh Admin' : ($currentUser->role->name ?? 'Rolsiz') }}
                        </span>
                    </div>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="px-3 py-1.5 text-xs font-medium rounded-lg bg-rose-600/20 text-rose-300 hover:bg-rose-600 hover:text-white transition cursor-pointer">
                        Chiqish
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Asosiy qism (lg ekranlarda chapdan sidebar kengligicha joy tashlanadi) -->
    <div class="lg:pl-68 print-no-pad min-h-screen flex flex-col min-w-0">
        <!-- Yuqori Header -->
        <header id="topbar" class="bg-white/90 backdrop-blur-md border-b border-slate-200 px-4 lg:px-8 py-4 flex items-center justify-between sticky top-0 z-20 no-print">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100 cursor-pointer">
                    ☰
                </button>
                <div>
                    <h1 class="text-lg lg:text-xl font-bold text-slate-900">@yield('header', 'Boshqaruv paneli')</h1>
                    @hasSection('subheader')
                        <p class="text-xs lg:text-sm text-slate-500">@yield('subheader')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-2.5">
                @yield('header_actions')

                @if($currentUser->hasPermission('sales.create') && ! request()->routeIs('sales.create'))
                    <a href="{{ route('sales.create') }}" class="hidden md:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs lg:text-sm font-semibold shadow-sm transition">
                        <span>🛒 Kassa</span>
                    </a>
                @endif

                <!-- Tungi / Kunduzgi (Qora fon) rejim tugmasi -->
                <button type="button"
                        id="themeToggleBtn"
                        onclick="toggleTheme()"
                        title="Kun / Tun rejimini almashtirish"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs lg:text-sm font-semibold transition cursor-pointer">
                    <span id="themeIcon">🌙</span>
                    <span id="themeLabel" class="hidden sm:inline">Qora fon</span>
                </button>
            </div>
        </header>

        <!-- Kontent -->
        <main class="flex-1 p-4 lg:p-8 max-w-[1600px] w-full mx-auto">
            @if(session('success'))
                <div class="toast-alert mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-xs no-print">
                    <span>✓ {{ session('success') }}</span>
                    <button onclick="dismissToast(this.parentElement)" class="text-emerald-600 hover:text-emerald-900 font-bold cursor-pointer">✕</button>
                </div>
            @endif

            @if(session('error'))
                <div class="toast-alert mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-rose-800 text-sm font-medium flex items-center justify-between shadow-xs no-print">
                    <span>⚠ {{ session('error') }}</span>
                    <button onclick="dismissToast(this.parentElement)" class="text-rose-600 hover:text-rose-900 font-bold cursor-pointer">✕</button>
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-rose-800 text-sm no-print">
                    <div class="font-semibold mb-1">Xatoliklarni tekshiring:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.getElementById('mobileOverlay');
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        }

        function toggleAccessCategory() {
            const menu = document.getElementById('accessCategoryMenu');
            const arrow = document.getElementById('accessCatArrow');
            if (!menu) return;
            menu.classList.toggle('is-collapsed');
            if (arrow) {
                arrow.classList.toggle('-rotate-90');
            }
        }

        function dismissToast(el) {
            if (!el) return;
            el.style.transition = 'opacity 180ms ease, transform 180ms ease';
            el.style.opacity = '0';
            el.style.transform = 'translateY(-6px)';
            setTimeout(() => el.remove(), 180);
        }

        function syncThemeButton() {
            const isDark = document.documentElement.classList.contains('dark');
            const icon = document.getElementById('themeIcon');
            const label = document.getElementById('themeLabel');
            if (icon) icon.textContent = isDark ? '☀️' : '🌙';
            if (label) label.textContent = isDark ? 'Oq fon' : 'Qora fon';
        }

        function toggleTheme() {
            const html = document.documentElement;
            const isDark = html.classList.toggle('dark');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            syncThemeButton();
            window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark: isDark } }));
        }

        syncThemeButton();
    </script>
    @stack('scripts')
</body>
</html>
