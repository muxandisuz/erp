@extends('layouts.app')

@section('title', 'Rollar paneli')
@section('header', 'Rollar va Ularning Ruxsatlari')
@section('subheader', 'Har bir bo\'lim bo\'yicha ko\'rish, yaratish, yangilash va o\'chirish huquqlarini boshqarish')

@section('header_actions')
    @if(auth()->user()->hasPermission('roles.create'))
        <a href="{{ route('roles.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi rol yaratish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="px-6 py-4 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-900">Mavjud rollar va ularning ruxsatlari</h3>
            <p class="text-xs text-slate-500">Rolni foydalanuvchiga biriktirganingizda ushbu roldagi barcha belgilangan huquqlar o'sha foydalanuvchida ishlaydi</p>
        </div>

        @if(auth()->user()->hasPermission('roles.create'))
            <a href="{{ route('roles.create') }}"
               class="px-4 py-2 rounded-xl bg-indigo-50 text-indigo-700 hover:bg-indigo-100 text-xs font-bold transition">
                + Rol qo'shish
            </a>
        @endif
    </div>

    <div class="divide-y divide-slate-100">
        @forelse($roles as $role)
            <div class="p-6 hover:bg-slate-50/60 transition flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                <div class="space-y-3 flex-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="text-lg font-extrabold text-slate-900">{{ $role->name }}</span>
                        <span class="px-2.5 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-semibold">
                            {{ $role->users_count }} ta foydalanuvchi
                        </span>
                        @if($role->own_data_only)
                            <span class="px-2.5 py-0.5 rounded-lg bg-amber-100 text-amber-800 text-xs font-semibold">
                                Faqat o'zi kiritgan ma'lumotlar rejimi
                            </span>
                        @endif
                    </div>

                    @if($role->description)
                        <p class="text-sm text-slate-500">{{ $role->description }}</p>
                    @endif

                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 pt-1">
                        @php $hasAnyPerm = false; @endphp
                        @foreach($panelPermissions as $panel)
                            @php
                                $grantedActions = $role->grantedActionLabels($panel->value, $panel->availableActions());
                            @endphp
                            @if(! empty($grantedActions))
                                @php $hasAnyPerm = true; @endphp
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 px-3 py-2">
                                    <div class="text-xs font-bold text-slate-900 flex items-center gap-1.5">
                                        <span>{{ $panel->icon() }}</span>
                                        <span>{{ $panel->label() }}</span>
                                    </div>
                                    <div class="flex flex-wrap gap-1 mt-1.5">
                                        @foreach($grantedActions as $actLabel)
                                            <span class="px-2 py-0.5 rounded-md bg-white border border-emerald-200 text-emerald-700 text-[11px] font-semibold">
                                                {{ $actLabel }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        @endforeach

                        @if(! $hasAnyPerm)
                            <div class="col-span-full text-xs text-slate-400 italic">
                                Hech qaysi panelga ruxsat berilmagan (faqat shaxsiy profil ko'rinadi).
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    @if(auth()->user()->hasPermission('roles.update'))
                        <a href="{{ route('roles.edit', $role) }}"
                           class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-xs font-semibold transition">
                            Tahrirlash
                        </a>
                    @endif

                    @if(auth()->user()->hasPermission('roles.delete'))
                        <form method="POST" action="{{ route('roles.destroy', $role) }}" onsubmit="return confirm('Ushbu rolni o\'chirishni tasdiqlaysizmi?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                O'chirish
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <div class="p-12 text-center">
                <div class="text-slate-400 text-sm mb-3">Hozircha hech qanday rol yaratilmagan.</div>
                @if(auth()->user()->hasPermission('roles.create'))
                    <a href="{{ route('roles.create') }}"
                       class="inline-flex px-4 py-2 rounded-xl bg-indigo-600 text-white text-xs font-semibold">
                        + Birinchi rolni yaratish
                    </a>
                @endif
            </div>
        @endforelse
    </div>
</div>
@endsection
