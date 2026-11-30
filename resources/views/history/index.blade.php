@extends('layouts.app')

@section('title', 'Tarix bo\'limi')
@section('header', 'Tarix Bo\'limi')
@section('subheader', 'Tizimdagi barcha foydalanuvchi amallari jurnali, cheklar va tovarlar arxivi')

@section('content')
<!-- Tab tugmalari -->
<div class="flex flex-wrap items-center justify-between gap-4 mb-6">
    <div class="inline-flex rounded-xl bg-white border border-slate-200 p-1 shadow-xs">
        <a href="{{ route('history.index', ['tab' => 'logs']) }}"
           class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition {{ $tab === 'logs' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            📋 Amallar tarixi ({{ $totalLogsCount }})
        </a>
        <a href="{{ route('history.index', ['tab' => 'archive']) }}"
           class="px-4 py-2 rounded-lg text-xs sm:text-sm font-semibold transition {{ $tab === 'archive' ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-600 hover:text-slate-900' }}">
            📦 Ombor arxivi ({{ $totalArchivedCount }})
        </a>
    </div>
</div>

@if($tab === 'logs')
    <!-- 1-TAB: BARCHA AMALLAR TARIXI -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200">
            <form method="GET" action="{{ route('history.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                <input type="hidden" name="tab" value="logs">

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Bo'lim</label>
                    <select name="module" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                        <option value="">Barcha bo'limlar</option>
                        @foreach($modules as $mod)
                            <option value="{{ $mod }}" {{ $selectedModule === $mod ? 'selected' : '' }}>{{ $mod }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Amal turi</label>
                    <select name="action" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                        <option value="">Barchasi</option>
                        <option value="created" {{ $selectedAction === 'created' ? 'selected' : '' }}>Yaratildi</option>
                        <option value="updated" {{ $selectedAction === 'updated' ? 'selected' : '' }}>Tahrirlandi</option>
                        <option value="deleted" {{ $selectedAction === 'deleted' ? 'selected' : '' }}>O'chirildi</option>
                        <option value="payment" {{ $selectedAction === 'payment' ? 'selected' : '' }}>To'lov</option>
                        <option value="login" {{ $selectedAction === 'login' ? 'selected' : '' }}>Kirish</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Foydalanuvchi</label>
                    <select name="user_id" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                        <option value="">Barcha userlar</option>
                        @foreach($users as $u)
                            <option value="{{ $u->id }}" {{ $selectedUserId === $u->id ? 'selected' : '' }}>
                                {{ $u->name }} ({{ '@' . $u->login }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Sanadan</label>
                    <input type="date" name="from" value="{{ $from }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Sanagacha</label>
                    <input type="date" name="to" value="{{ $to }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                </div>

                <div class="flex items-center gap-2">
                    <input type="text" name="search" value="{{ $search }}" placeholder="Matn yoki chek №..."
                           class="w-full rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                    <button type="submit" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shrink-0 cursor-pointer">
                        Saralash
                    </button>
                </div>
            </form>

            @if($selectedModule !== '' || $selectedAction !== '' || $selectedUserId > 0 || $from !== '' || $to !== '' || $search !== '')
                <div class="mt-3">
                    <a href="{{ route('history.index', ['tab' => 'logs']) }}" class="text-xs font-semibold text-indigo-600 hover:underline">
                        ✕ Barcha filtrlarni tozalash
                    </a>
                </div>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Sana va vaqt</th>
                        <th class="px-4 py-3">Foydalanuvchi</th>
                        <th class="px-4 py-3">Bo'lim</th>
                        <th class="px-4 py-3">Amal</th>
                        <th class="px-4 py-3">Bajarilgan ish tavsifi</th>
                        <th class="px-5 py-3 text-right">Amallar</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @php
                        $actionBadges = [
                            'created' => ['label' => 'Yaratildi', 'class' => 'bg-emerald-50 text-emerald-700'],
                            'updated' => ['label' => 'Tahrirlandi', 'class' => 'bg-indigo-50 text-indigo-700'],
                            'deleted' => ['label' => "O'chirildi", 'class' => 'bg-rose-50 text-rose-600'],
                            'payment' => ['label' => "To'lov", 'class' => 'bg-amber-50 text-amber-700'],
                            'login' => ['label' => 'Kirish', 'class' => 'bg-sky-50 text-sky-600'],
                        ];
                    @endphp

                    @forelse($logs as $log)
                        @php
                            $badge = $actionBadges[$log->action] ?? ['label' => $log->action, 'class' => 'bg-slate-100 text-slate-700'];
                            $matchedSaleId = $resolvedSaleIdsByLog[$log->id] ?? null;
                            $hasReceiptSnapshot = $log->module === 'Sotuvlar' && ! empty($log->details['items'] ?? null);
                        @endphp
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-xs text-slate-500 whitespace-nowrap">
                                <div class="font-semibold text-slate-800">{{ $log->created_at?->format('d.m.Y') }}</div>
                                <div>{{ $log->created_at?->format('H:i:s') }}</div>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <div class="font-bold text-slate-900">{{ $log->user_name }}</div>
                                @if($log->ip_address)
                                    <div class="text-[11px] text-slate-400">{{ $log->ip_address }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 text-xs font-semibold">
                                    {{ $log->module }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $badge['class'] }}">
                                    {{ $badge['label'] }}
                                </span>
                            </td>
                            <td class="px-4 py-3.5 text-slate-800">
                                <a href="{{ route('history.show', $log) }}" class="hover:text-indigo-600 font-medium">
                                    {{ $log->description }}
                                </a>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                                @if($matchedSaleId && auth()->user()->hasPermission('sales.view'))
                                    <a href="{{ route('sales.show', $matchedSaleId) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">
                                        🧾 Chekni ko'rish
                                    </a>
                                @elseif($hasReceiptSnapshot)
                                    <a href="{{ route('history.show', $log) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-emerald-50 text-emerald-700 hover:bg-emerald-100 text-xs font-semibold">
                                        🧾 Chekni ko'rish
                                    </a>
                                @endif

                                <a href="{{ route('history.show', $log) }}"
                                   class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-semibold">
                                    Ko'rish
                                </a>

                                @if(auth()->user()->hasPermission('history.delete'))
                                    <form method="POST" action="{{ route('history.destroy', $log) }}" class="inline"
                                          onsubmit="return confirm('Ushbu tarix yozuvini o\'chirishni tasdiqlaysizmi?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                            ✕
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Tanlangan filtr bo'yicha tarix yozuvlari topilmadi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
@else
    <!-- 2-TAB: SOTILIB TUGAGAN YOKI OMBORDAN O'CHIRILGAN PARTIYALAR ARXIVI -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="text-base font-bold text-slate-900">Sotilgan va ombordan chiqarilgan partiyalar arxivi</h3>
                <p class="text-xs text-slate-500">Ushbu yozuvlar oddiy foydalanuvchilarga ko'rinmaydi va faqat tarix maqsadida saqlanadi</p>
            </div>

            <form method="GET" action="{{ route('history.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" value="archive">
                <input type="text" name="search" value="{{ $search }}" placeholder="Maxsulot nomi..."
                       class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none">
                <input type="date" name="from" value="{{ $from }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                <input type="date" name="to" value="{{ $to }}" class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm">
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white text-xs sm:text-sm font-semibold cursor-pointer">
                    Saralash
                </button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Kirim sanasi</th>
                        <th class="px-4 py-3">Maxsulot nomi</th>
                        <th class="px-4 py-3">Ta'minotchi</th>
                        <th class="px-4 py-3 text-center">Dastlabki miqdor</th>
                        <th class="px-4 py-3 text-right">Tannarx / Sotuv narxi</th>
                        <th class="px-5 py-3 text-right">Yopilgan vaqti</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($archivedItems as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $item->received_date->format('d.m.Y') }}</td>
                            <td class="px-4 py-3.5 font-bold text-slate-900">{{ $item->product->name ?? 'Maxsulot' }}</td>
                            <td class="px-4 py-3.5 text-slate-600">{{ $item->supplier->name ?? 'Dastlabki qoldiq' }}</td>
                            <td class="px-4 py-3.5 text-center font-semibold">
                                {{ $item->initial_boxes }} quti ({{ number_format($item->initial_quantity, 0, '.', ' ') }} dona)
                            </td>
                            <td class="px-4 py-3.5 text-right">
                                <div>{{ number_format($item->cost_price, 0, '.', ' ') }} so'm</div>
                                <div class="text-xs text-emerald-600">Sotuv: {{ number_format($item->sale_price, 0, '.', ' ') }} so'm</div>
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs text-slate-500 whitespace-nowrap">
                                {{ $item->updated_at?->format('d.m.Y H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-slate-400">Hozircha arxivlangan partiyalar yo'q.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($archivedItems->hasPages())
            <div class="p-4 border-t border-slate-100">{{ $archivedItems->links() }}</div>
        @endif
    </div>
@endif
@endsection
