@extends('layouts.app')

@section('title', 'Asosiy panel')
@section('header', 'Asosiy Boshqaruv Paneli')
@section('subheader', 'Kunlik, haftalik, oylik, jami va tanlangan ikki sana oralig\'i bo\'yicha to\'liq statistika')

@section('content')
<!-- Davr filtri: Kunlik / Haftalik / Oylik / Jami + Ikki sana oralig'i -->
<div class="bg-white rounded-2xl border border-slate-200 p-4 mb-6 shadow-xs flex flex-col xl:flex-row xl:items-center justify-between gap-4">
    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1">
            @foreach(['daily' => 'Kunlik', 'weekly' => 'Haftalik', 'monthly' => 'Oylik', 'all' => 'Jami'] as $pKey => $pBtnLabel)
                <a href="{{ route('dashboard', ['period' => $pKey]) }}"
                   class="px-3.5 py-2 rounded-lg text-xs sm:text-sm font-semibold transition {{ $period === $pKey ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
                    {{ $pBtnLabel }}
                </a>
            @endforeach
        </div>

        <span class="text-xs sm:text-sm text-slate-500 font-medium pl-1">
            Holat: <strong class="text-slate-900">{{ $periodLabel }}</strong>
        </span>
    </div>

    <!-- Ikki sana oralig'i bo'yicha saralash formasi -->
    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
        <input type="hidden" name="period" value="custom">
        <div class="flex items-center gap-1.5">
            <label for="dash_from" class="text-xs font-semibold text-slate-500">Dan:</label>
            <input type="date" id="dash_from" name="from" value="{{ $fromInput }}" required
                   class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:text-sm focus:border-indigo-600 outline-none">
        </div>
        <div class="flex items-center gap-1.5">
            <label for="dash_to" class="text-xs font-semibold text-slate-500">Gacha:</label>
            <input type="date" id="dash_to" name="to" value="{{ $toInput }}" required
                   class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:text-sm focus:border-indigo-600 outline-none">
        </div>
        <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-xs transition cursor-pointer">
            Ko'rsatish
        </button>
        @if($period === 'custom')
            <a href="{{ route('dashboard', ['period' => 'daily']) }}"
               class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold">
                ✕ Tozalash
            </a>
        @endif
    </form>
</div>

<!-- 5 ta asosiy KPI ko'rsatkich kartalari -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">
    <!-- 1. Savdo -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Savdo tushumi</span>
            <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base">🛒</span>
        </div>
        <div class="text-xl font-extrabold text-slate-900">
            <span data-countup="{{ round($totalSales) }}">{{ number_format($totalSales, 0, '.', ' ') }}</span>
            <span class="text-xs font-medium text-slate-500">so'm</span>
        </div>
        <div class="text-xs text-slate-500 mt-1.5">{{ $salesCount }} ta sotuv ({{ $soldBoxesCount }} quti)</div>
    </div>

    <!-- 2. Foyda -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Sof foyda</span>
            <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base">📈</span>
        </div>
        <div class="text-xl font-extrabold {{ $netProfit >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
            <span data-countup="{{ round($netProfit) }}">{{ number_format($netProfit, 0, '.', ' ') }}</span>
            <span class="text-xs font-medium text-slate-500">so'm</span>
        </div>
        <div class="text-xs text-slate-500 mt-1.5">Yalpi foyda: {{ number_format($grossProfit, 0, '.', ' ') }} so'm</div>
    </div>

    <!-- 3. Xarajat -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Xarajatlar</span>
            <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base">💸</span>
        </div>
        <div class="text-xl font-extrabold text-amber-600">
            <span data-countup="{{ round($totalExpenses) }}">{{ number_format($totalExpenses, 0, '.', ' ') }}</span>
            <span class="text-xs font-medium text-slate-500">so'm</span>
        </div>
        <div class="text-xs text-slate-500 mt-1.5">{{ $periodLabel }}</div>
    </div>

    <!-- 4. Ombordagi tovarlar qiymati -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ombordagi tovarlar</span>
            <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base">🏭</span>
        </div>
        <div class="text-xl font-extrabold text-slate-900">
            <span data-countup="{{ round($warehouseCostValue) }}">{{ number_format($warehouseCostValue, 0, '.', ' ') }}</span>
            <span class="text-xs font-medium text-slate-500">so'm</span>
        </div>
        <div class="text-xs text-slate-500 mt-1.5">Sotuvda: {{ number_format($warehouseSaleValue, 0, '.', ' ') }} ({{ $warehouseBoxesCount }} quti)</div>
    </div>

    <!-- 5. Mijoz qarzlari -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs">
        <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mijoz qarzlari</span>
            <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base">📒</span>
        </div>
        <div class="text-xl font-extrabold text-rose-600">
            <span data-countup="{{ round($customerDebts) }}">{{ number_format($customerDebts, 0, '.', ' ') }}</span>
            <span class="text-xs font-medium text-slate-500">so'm</span>
        </div>
        <div class="text-xs text-slate-500 mt-1.5">Ta'minotchidan qarz: {{ number_format($supplierDebts, 0, '.', ' ') }}</div>
    </div>
</div>

<!-- Tanlangan davr uchun qo'shimcha operatsion ko'rsatkichlar (Kassa tushumi, Yangi qarz, Kirimlar) -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-2xl border border-slate-200 px-5 py-4 flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-slate-500">Davr ichida tushgan to'lovlar (Kassa)</div>
            <div class="text-lg font-extrabold text-emerald-600 mt-0.5">{{ number_format($periodCollectedCash, 0, '.', ' ') }} so'm</div>
        </div>
        <span class="text-xl">💵</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 px-5 py-4 flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-slate-500">Davr ichida yozilgan yangi qarzlar</div>
            <div class="text-lg font-extrabold text-rose-600 mt-0.5">{{ number_format($periodNewDebt, 0, '.', ' ') }} so'm</div>
        </div>
        <span class="text-xl">📝</span>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 px-5 py-4 flex items-center justify-between">
        <div>
            <div class="text-xs font-semibold text-slate-500">Davr ichida kelgan tovarlar (Kirim)</div>
            <div class="text-lg font-extrabold text-indigo-600 mt-0.5">
                {{ number_format($periodIncomingSum, 0, '.', ' ') }} so'm
                <span class="text-xs font-medium text-slate-500">({{ $periodIncomingBoxes }} quti)</span>
            </div>
        </div>
        <span class="text-xl">📥</span>
    </div>
</div>

<!-- Kunlik / Haftalik / Oylik / Jami taqqoslash bloki -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-8">
    @foreach([
        'daily' => 'Bugungi kunlik xulosa',
        'weekly' => 'Haftalik xulosa',
        'monthly' => 'Oylik xulosa',
        'all' => 'Jami xulosa'
    ] as $pKey => $pTitle)
        <a href="{{ route('dashboard', ['period' => $pKey]) }}"
           class="block bg-white rounded-2xl border {{ $period === $pKey ? 'border-indigo-500 ring-2 ring-indigo-500/15' : 'border-slate-200 hover:border-indigo-300' }} p-4 transition">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">{{ $pTitle }}</span>
                <span class="text-[11px] text-slate-400 font-semibold">{{ $summaryComparison[$pKey]['count'] }} ta sotuv</span>
            </div>
            <div class="grid grid-cols-3 gap-2 text-xs">
                <div>
                    <div class="text-slate-500">Savdo</div>
                    <div class="font-bold text-slate-900 mt-0.5">{{ number_format($summaryComparison[$pKey]['sales'], 0, '.', ' ') }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Xarajat</div>
                    <div class="font-bold text-amber-600 mt-0.5">{{ number_format($summaryComparison[$pKey]['expenses'], 0, '.', ' ') }}</div>
                </div>
                <div>
                    <div class="text-slate-500">Sof foyda</div>
                    <div class="font-bold text-emerald-600 mt-0.5">{{ number_format($summaryComparison[$pKey]['profit'], 0, '.', ' ') }}</div>
                </div>
            </div>
        </a>
    @endforeach
</div>

<!-- Grafiklar qismi -->
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <div class="flex items-center justify-between mb-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Savdo, Foyda va Xarajat dinamikasi</h2>
                <p class="text-xs text-slate-500">{{ $periodLabel }} kesimida grafik tahlil</p>
            </div>
        </div>
        <div class="h-80">
            <canvas id="mainAnalyticsChart"></canvas>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-xs">
        <div class="mb-4">
            <h2 class="text-base font-bold text-slate-900">Viloyatlar bo'yicha savdo va qarz</h2>
            <p class="text-xs text-slate-500">Tanlangan davr savdosi va joriy mijoz qarzlari</p>
        </div>
        <div class="h-80">
            <canvas id="regionChart"></canvas>
        </div>
    </div>
</div>

<!-- Tanlangan davrdagi sotuvlar va Qarzdor mijozlar -->
<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Davr bo'yicha sotuvlar</h3>
            @if(auth()->user()->hasPermission('sales.view'))
                <a href="{{ route('sales.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline">Barchasi →</a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Chek №</th>
                        <th class="px-4 py-3">Mijoz</th>
                        <th class="px-4 py-3 text-right">Jami summa</th>
                        <th class="px-4 py-3 text-right">Qarz</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($recentSales as $sale)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium">
                                @if(auth()->user()->hasPermission('sales.view'))
                                    <a href="{{ route('sales.show', $sale) }}" class="text-indigo-600 hover:underline">{{ $sale->invoice_number }}</a>
                                @else
                                    <span>{{ $sale->invoice_number }}</span>
                                @endif
                                <div class="text-xs text-slate-400">{{ $sale->sale_date->format('d.m.Y') }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $sale->customer->name ?? '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $sale->customer->region ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right font-semibold">{{ number_format($sale->total_amount, 0, '.', ' ') }}</td>
                            <td class="px-4 py-3 text-right font-semibold {{ $sale->debt_amount > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                {{ $sale->debt_amount > 0 ? number_format($sale->debt_amount, 0, '.', ' ') : 'To\'langan' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-slate-400">Tanlangan davrda sotuvlar mavjud emas</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 flex items-center justify-between">
            <h3 class="font-bold text-slate-900">Qarzdor mijozlar ro'yxati</h3>
            @if(auth()->user()->hasPermission('customers.view'))
                <a href="{{ route('customers.index', ['debtors' => 1]) }}" class="text-xs font-semibold text-indigo-600 hover:underline">Barchasi →</a>
            @endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Mijoz</th>
                        <th class="px-4 py-3">Viloyat</th>
                        <th class="px-4 py-3 text-right">Qolgan qarz</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($topDebtors as $debtor)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3">
                                @if(auth()->user()->hasPermission('customers.view'))
                                    <a href="{{ route('customers.show', $debtor) }}" class="font-semibold text-slate-900 hover:text-indigo-600">{{ $debtor->name }}</a>
                                @else
                                    <span class="font-semibold text-slate-900">{{ $debtor->name }}</span>
                                @endif
                                <div class="text-xs text-slate-500">{{ $debtor->phone }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ $debtor->region }}</td>
                            <td class="px-4 py-3 text-right font-bold text-rose-600">{{ number_format($debtor->total_debt, 0, '.', ' ') }} so'm</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-8 text-center text-slate-400">Qarzdor mijozlar yo'q</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module">
    const chartData = @json($chartData);
    const regionStats = @json($regionStats);
    let mainChartInstance = null;
    let regionChartInstance = null;

    const getThemePalette = () => {
        const isDark = document.documentElement.classList.contains('dark');
        return {
            textColor: isDark ? '#cbd5e1' : '#475569',
            gridColor: isDark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(148, 163, 184, 0.22)',
        };
    };

    const initCharts = () => {
        if (!window.Chart) {
            setTimeout(initCharts, 50);
            return;
        }

        const { textColor, gridColor } = getThemePalette();

        if (mainChartInstance) mainChartInstance.destroy();
        if (regionChartInstance) regionChartInstance.destroy();

        const mainCtx = document.getElementById('mainAnalyticsChart');
        if (mainCtx) {
            mainChartInstance = new window.Chart(mainCtx, {
                type: 'bar',
                data: {
                    labels: chartData.labels,
                    datasets: [
                        {
                            label: 'Savdo (so\'m)',
                            data: chartData.sales,
                            backgroundColor: 'rgba(99, 102, 241, 0.85)',
                            borderRadius: 6,
                        },
                        {
                            label: 'Sof foyda (so\'m)',
                            data: chartData.profit,
                            backgroundColor: 'rgba(16, 185, 129, 0.85)',
                            borderRadius: 6,
                        },
                        {
                            label: 'Xarajat (so\'m)',
                            data: chartData.expenses,
                            backgroundColor: 'rgba(245, 158, 11, 0.85)',
                            borderRadius: 6,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: {
                        duration: 720,
                        easing: 'easeOutQuart',
                        delay: (ctx) => ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 28 : 0
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: textColor }
                        }
                    },
                    scales: {
                        x: {
                            ticks: { color: textColor },
                            grid: { color: gridColor }
                        },
                        y: {
                            beginAtZero: true,
                            ticks: { color: textColor },
                            grid: { color: gridColor }
                        }
                    }
                }
            });
        }

        const regionCtx = document.getElementById('regionChart');
        if (regionCtx) {
            const rLabels = regionStats.length ? regionStats.map(r => r.region) : ['Ma\'lumot yo\'q'];
            const rSales = regionStats.length ? regionStats.map(r => Number(r.sales_sum)) : [0];
            const rDebts = regionStats.length ? regionStats.map(r => Number(r.debt_sum)) : [0];

            regionChartInstance = new window.Chart(regionCtx, {
                type: 'bar',
                data: {
                    labels: rLabels,
                    datasets: [
                        {
                            label: 'Savdo',
                            data: rSales,
                            backgroundColor: 'rgba(59, 130, 246, 0.85)',
                            borderRadius: 5,
                        },
                        {
                            label: 'Mijoz qarzi',
                            data: rDebts,
                            backgroundColor: 'rgba(244, 63, 94, 0.85)',
                            borderRadius: 5,
                        }
                    ]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: { color: textColor }
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            ticks: { color: textColor },
                            grid: { color: gridColor }
                        },
                        y: {
                            ticks: { color: textColor },
                            grid: { color: gridColor }
                        }
                    }
                }
            });
        }
    };

    window.addEventListener('theme-changed', initCharts);
    initCharts();
</script>
@endpush
