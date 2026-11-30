@extends('layouts.app')

@section('title', "Yangi ta'minotchi qo'shish")
@section('header', "Yangi Ta'minotchi Qo'shish")
@section('subheader', "Ta'minotchi ismi, telefon raqami va yashash hududini kiriting")

@section('header_actions')
    <a href="{{ route('suppliers.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Ta'minotchilarga qaytish
    </a>
@endsection

@section('content')
<div class="max-w-2xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Ta'minotchi F.I.Sh / Firma *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="Masalan: Akmaljon Optom"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Telefon raqami *</label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required placeholder="+998 90 123 45 67"
                           class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Yashash hududi / Bozor *</label>
                <input type="text" name="region" value="{{ old('region') }}" required placeholder="Masalan: Toshkent shahri, Abu Saxiy"
                       class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1.5">Izoh</label>
                <textarea name="notes" rows="3" placeholder="Qo'shimcha ma'lumot..."
                          class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">{{ old('notes') }}</textarea>
            </div>

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('suppliers.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    + Ta'minotchini saqlash
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
