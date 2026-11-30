@extends('layouts.app')

@section('title', 'Yangi rol yaratish')
@section('header', 'Yangi Rol Yaratish')
@section('subheader', 'Panellarga kirish va ularda bajarish mumkin bo\'lgan amallarni belgilang')

@section('header_actions')
    <a href="{{ route('roles.index') }}" class="px-4 py-2 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs sm:text-sm font-semibold">
        ← Rollarga qaytish
    </a>
@endsection

@section('content')
<div class="max-w-5xl">
    <div class="bg-white rounded-2xl border border-slate-200 p-6 sm:p-8 shadow-xs">
        <form method="POST" action="{{ route('roles.store') }}" class="space-y-6">
            @csrf

            @include('roles._form', ['role' => null])

            <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
                <a href="{{ route('roles.index') }}" class="px-5 py-2.5 rounded-xl border border-slate-300 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    Bekor qilish
                </a>
                <button type="submit" class="px-6 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold shadow-sm cursor-pointer">
                    + Rolni yaratish
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
