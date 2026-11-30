@extends('layouts.app')

@section('title', 'Ruxsat yo\'q (403)')
@section('header', 'Kirish cheklangan')

@section('content')
<div class="max-w-lg mx-auto mt-10 bg-white rounded-2xl border border-rose-200 p-8 text-center shadow-xs">
    <div class="w-14 h-14 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl mx-auto mb-4">
        🔒
    </div>
    <h2 class="text-lg font-extrabold text-slate-900">Ushbu bo'limga ruxsat berilmagan</h2>
    <p class="text-sm text-slate-500 mt-2">
        Sizning joriy rolingizda ushbu panelga kirish huquqi yo'q. Zarur bo'lsa, administratordan ruxsat so'rang.
    </p>
    @auth
        <a href="{{ auth()->user()->defaultHomeRoute() }}"
           class="inline-block mt-6 px-5 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold">
            Asosiy sahifamga qaytish
        </a>
    @endauth
</div>
@endsection
