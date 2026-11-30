@extends('layouts.app')

@section('title', 'Shaxsiy ma\'lumotlar')
@section('header', $user->isSuperAdmin() ? 'Admin Profil Sozlamalari' : 'Mening Shaxsiy Ma\'lumotlarim')
@section('subheader', 'Shaxsiy ma\'lumotlar, biriktirilgan rol xususiyatlari va parolni tahrirlash')

@section('content')
@php
    $allPanelCases = \App\Enums\PanelPermission::cases();
@endphp

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <!-- Foydalanuvchining joriy roli va ochiq imkoniyatlari -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 h-fit space-y-4">
        <div>
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">Shaxsiy karta</div>
            <div class="text-lg font-extrabold text-slate-900 mt-1">{{ $user->name }}</div>
            <div class="text-sm text-slate-500">{{ '@' . $user->login }}</div>
        </div>

        <div class="pt-4 border-t border-slate-100">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Biriktirilgan rol</div>
            @if($user->isSuperAdmin())
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-600 text-white text-xs font-bold">
                    👑 Bosh Administrator (Barcha huquqlar)
                </span>
            @elseif($user->role)
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                    🔐 {{ $user->role->name }}
                </span>
                @if($user->role->description)
                    <p class="text-xs text-slate-500 mt-1.5">{{ $user->role->description }}</p>
                @endif
            @else
                <div class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800">
                    <strong>Rol biriktirilmagan.</strong> Hozirda sizga faqat o'zingizning shaxsiy ma'lumotlaringiz ko'rinib turibdi. Admin sizga rol biriktirganda tegishli bo'limlar ochiladi.
                </div>
            @endif
        </div>

        <div class="pt-4 border-t border-slate-100">
            <div class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">Ruxsat berilgan bo'limlar va amallar</div>
            <div class="space-y-2">
                @php $hasAnyPanel = false; @endphp
                @foreach($allPanelCases as $panel)
                    @if($user->hasPermission($panel->value . '.view'))
                        @php
                            $hasAnyPanel = true;
                            $actions = $panel->availableActions();
                        @endphp
                        <div class="rounded-xl bg-slate-50 border border-slate-200 p-2.5">
                            <div class="text-xs font-bold text-slate-900">{{ $panel->icon() }} {{ $panel->label() }}</div>
                            <div class="flex flex-wrap gap-1 mt-1">
                                @foreach($actions as $aKey => $aLabel)
                                    @if($user->hasPermission($panel->value . '.' . $aKey))
                                        <span class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[11px] font-semibold text-emerald-700">
                                            {{ $aLabel }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @endif
                @endforeach

                @if(! $hasAnyPanel)
                    <span class="text-xs text-slate-400">Faqat shaxsiy profil ma'lumotlari</span>
                @endif
            </div>
        </div>
    </div>

    <!-- Shaxsiy ma'lumotlarni tahrirlash formasi -->
    <div class="xl:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-xs p-6 sm:p-8">
        <h3 class="text-base font-bold text-slate-900 mb-5">Ma'lumotlarni tahrirlash</h3>
        <form method="POST" action="{{ route('profile.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Ism va familiya *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Tizimga kirish logini *</label>
                    <input type="text" name="login" value="{{ old('login', $user->login) }}" required
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Telefon raqami</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" placeholder="+998 90 123 45 67"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Email manzili (ixtiyoriy)</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                </div>
            </div>

            <div class="pt-5 border-t border-slate-200">
                <h3 class="text-base font-bold text-slate-900 mb-1">Parolni yangilash</h3>
                <p class="text-xs text-slate-500 mb-4">Agar parolni o'zgartirmoqchi bo'lmasangiz, quyidagi maydonlarni bo'sh qoldiring.</p>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Joriy parol</label>
                        <input type="password" name="current_password"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Yangi parol</label>
                        <input type="password" name="new_password"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">Yangi parolni tasdiqlang</label>
                        <input type="password" name="new_password_confirmation"
                               class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 focus:ring-2 focus:ring-indigo-600/20 outline-none">
                    </div>
                </div>
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    Ma'lumotlarni saqlash
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
