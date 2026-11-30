@extends('layouts.app')

@section('title', 'Yangi mijoz qo\'shish')
@section('header', 'Yangi Mijoz Qo\'shish')
@section('subheader', 'Viloyat va mijozga tegishli aloqa ma\'lumotlarini kiriting')

@section('header_actions')
    <a href="{{ route('customers.index', $selectedRegion !== '' ? ['region' => $selectedRegion] : []) }}"
       class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Mijozlar ro'yxatiga
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Viloyat *</label>
                    <select name="region" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                        <option value="">Viloyatni tanlang...</option>
                        @foreach($regions as $region)
                            <option value="{{ $region }}" {{ old('region', $selectedRegion) === $region ? 'selected' : '' }}>
                                {{ $region }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mijoz F.I.Sh / Do'kon nomi *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: Jasurbek Savdo"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Telefon raqami *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+998 90 123 45 67"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Qo'shimcha telefon</label>
                    <input type="text" name="extra_phone" value="{{ old('extra_phone') }}" placeholder="+998 91 ..."
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tuman / Shahar</label>
                    <input type="text" name="district" value="{{ old('district') }}" placeholder="Masalan: Urgut tumani"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Aniq manzil / Bozor</label>
                    <input type="text" name="address" value="{{ old('address') }}" placeholder="Bozor, do'kon raqami"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Mijoz haqida izoh</label>
                <textarea name="notes" rows="3" placeholder="Qo'shimcha ma'lumot..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">{{ old('notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('customers.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    + Mijozni saqlash
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
