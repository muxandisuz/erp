@extends('layouts.app')

@section('title', 'Yangi foydalanuvchi yaratish')
@section('header', 'Yangi Foydalanuvchi Qo\'shish')
@section('subheader', 'Rol biriktirilmasa foydalanuvchiga faqat o\'z shaxsiy ma\'lumotlari ko\'rinadi')

@section('header_actions')
    <a href="{{ route('users.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Foydalanuvchilarga qaytish
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('users.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ism va familiya *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: Azizbek Karimov"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Login *</label>
                    <input type="text" name="login" value="{{ old('login') }}" required placeholder="azizbek"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Parol *</label>
                    <input type="password" name="password" required placeholder="Kamida 6 ta belgi"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Telefon raqami</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+998 90 123 45 67"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Email (ixtiyoriy)</label>
                    <input type="email" name="email" value="{{ old('email') }}" placeholder="user@savdo.uz"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rol biriktirish</label>
                    <select name="role_id" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                        <option value="">— Rolsiz (faqat o'z ma'lumotlari ko'rinadi) —</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ (int) old('role_id') === $role->id ? 'selected' : '' }}>
                                {{ $role->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('users.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    + Foydalanuvchini saqlash
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
