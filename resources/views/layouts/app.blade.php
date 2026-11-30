<!DOCTYPE html>
<html lang="uz">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel') — Savdo va Ombor Boshqaruvi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col lg:flex-row">

    <!-- Mobil menyu foni -->
    <div id="mobileOverlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 z-30 hidden lg:hidden no-print"></div>

    <!-- Chap Sidebar -->
    <aside id="sidebar" class="fixed lg:static inset-y-0 left-0 z-40 w-68 bg-slate-900 text-slate-100 flex flex-col transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out shrink-0 no-print">
        <div class="px-6 py-5 border-b border-slate-800 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-indigo-600 flex items-center justify-center font-bold text-lg text-white shadow-lg shadow-indigo-600/30">
                    SB
                </div>
                <div>
                    <div class="font-bold text-white text-base leading-tight">Savdo Boshqaruv</div>
                    <div class="text-xs text-slate-400">ERP & Ombor Tizimi</div>
                </div>
            </a>
            <button onclick="toggleSidebar()" class="lg:hidden text-slate-400 hover:text-white p-1">
                ✕
            </button>
        </div>

        <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto text-sm font-medium">
            @php
                $navItems = [
                    ['route' => 'dashboard', 'match' => 'dashboard', 'label' => 'Asosiy panel', 'icon' => '📊'],
                    ['route' => 'sales.create', 'match' => 'sales.create', 'label' => 'Yangi sotuv (Kassa)', 'icon' => '🛒'],
                    ['route' => 'sales.index', 'match' => 'sales.index', 'label' => 'Sotuvlar va Cheklar', 'icon' => '🧾'],
                    ['route' => 'customers.index', 'match' => 'customers.*', 'label' => 'Mijozlar bazasi', 'icon' => '👥'],
                    ['route' => 'products.index', 'match' => 'products.*', 'label' => 'Maxsulotlar paneli', 'icon' => '📦'],
                    ['route' => 'stock-receipts.index', 'match' => 'stock-receipts.*', 'label' => 'Kirim paneli', 'icon' => '📥'],
                    ['route' => 'warehouse.index', 'match' => 'warehouse.*', 'label' => 'Ombor paneli', 'icon' => '🏭'],
                    ['route' => 'suppliers.index', 'match' => 'suppliers.*', 'label' => "Ta'minotchilar", 'icon' => '🚚'],
                    ['route' => 'expenses.index', 'match' => 'expenses.*', 'label' => 'Xarajatlar bo\'limi', 'icon' => '💸'],
                    ['route' => 'profile.edit', 'match' => 'profile.*', 'label' => 'Admin profil', 'icon' => '⚙️'],
                ];
            @endphp

            @foreach($navItems as $item)
                @php
                    $isActive = request()->routeIs($item['match']);
                @endphp
                <a href="{{ route($item['route']) }}"
                   class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl transition-colors {{ $isActive ? 'bg-indigo-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <span class="text-base">{{ $item['icon'] }}</span>
                    <span>{{ $item['label'] }}</span>
                </a>
            @endforeach
        </nav>

        <div class="p-4 border-t border-slate-800 bg-slate-950/50">
            <div class="flex items-center justify-between gap-2">
                <a href="{{ route('profile.edit') }}" class="min-w-0 hover:opacity-90">
                    <div class="text-sm font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-400 truncate">{{ '@' . auth()->user()->login }}</div>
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

    <!-- Asosiy qism -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Yuqori Header -->
        <header class="bg-white border-b border-slate-200 px-4 lg:px-8 py-4 flex items-center justify-between sticky top-0 z-20 no-print">
            <div class="flex items-center gap-3">
                <button onclick="toggleSidebar()" class="lg:hidden p-2 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">
                    ☰
                </button>
                <div>
                    <h1 class="text-lg lg:text-xl font-bold text-slate-900">@yield('header', 'Boshqaruv paneli')</h1>
                    @hasSection('subheader')
                        <p class="text-xs lg:text-sm text-slate-500">@yield('subheader')</p>
                    @endif
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('sales.create') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs lg:text-sm font-semibold shadow-sm transition">
                    <span>+ Yangi sotuv</span>
                </a>
                <a href="{{ route('stock-receipts.index') }}" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs lg:text-sm font-semibold shadow-sm transition">
                    <span>+ Kirim qilish</span>
                </a>
            </div>
        </header>

        <!-- Kontent -->
        <main class="flex-1 p-4 lg:p-8 max-w-[1600px] w-full mx-auto">
            @if(session('success'))
                <div class="mb-6 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3.5 text-emerald-800 text-sm font-medium flex items-center justify-between no-print">
                    <span>✓ {{ session('success') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 font-bold cursor-pointer">✕</button>
                </div>
            @endif

            @if(session('error'))
                <div class="mb-6 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3.5 text-rose-800 text-sm font-medium flex items-center justify-between no-print">
                    <span>⚠ {{ session('error') }}</span>
                    <button onclick="this.parentElement.remove()" class="text-rose-600 hover:text-rose-900 font-bold cursor-pointer">✕</button>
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
    </script>
    @stack('scripts')
</body>
</html>
