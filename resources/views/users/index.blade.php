@extends('layouts.app')

@section('title', 'Foydalanuvchilar paneli')
@section('header', 'Foydalanuvchilar (Userlar) Paneli')
@section('subheader', 'Tizim foydalanuvchilari ro\'yxati va ularga rollarni biriktirish')

@section('header_actions')
    @if(auth()->user()->hasPermission('users.create'))
        <a href="{{ route('users.create') }}"
           class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition">
            + Yangi foydalanuvchi qo'shish
        </a>
    @endif
@endsection

@section('content')
<div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
    <div class="p-4 sm:p-6 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h3 class="text-base font-bold text-slate-900">Tizim foydalanuvchilari ro'yxati</h3>
            <p class="text-xs text-slate-500">Rol biriktirilmagan yangi foydalanuvchilarga faqat o'z shaxsiy profili ko'rinadi</p>
        </div>

        <form method="GET" action="{{ route('users.index') }}" class="flex items-center gap-2">
            <input type="text" name="search" value="{{ $search }}" placeholder="Ism, login yoki telefon..."
                   class="rounded-xl border border-slate-300 px-3 py-2 text-xs sm:text-sm outline-none focus:border-indigo-600">
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-semibold cursor-pointer">Qidirish</button>
        </form>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                <tr>
                    <th class="px-5 py-3">Foydalanuvchi</th>
                    <th class="px-4 py-3">Login</th>
                    <th class="px-4 py-3">Telefon / Email</th>
                    <th class="px-4 py-3">Biriktirilgan rol</th>
                    <th class="px-5 py-3 text-right">Amallar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($users as $u)
                    <tr class="hover:bg-slate-50">
                        <td class="px-5 py-3.5">
                            <div class="font-bold text-slate-900">{{ $u->name }}</div>
                            @if($u->isSuperAdmin())
                                <span class="text-[11px] font-bold text-indigo-600">👑 Bosh Administrator</span>
                            @elseif($u->role)
                                <span class="text-[11px] font-semibold text-emerald-600">Faol rol: {{ $u->role->name }}</span>
                            @else
                                <span class="text-[11px] text-amber-600">Rolsiz (faqat o'z ma'lumotlari)</span>
                            @endif
                        </td>
                        <td class="px-4 py-3.5 font-semibold text-slate-800">{{ '@' . $u->login }}</td>
                        <td class="px-4 py-3.5 text-slate-600">
                            <div>{{ $u->phone ?: '—' }}</div>
                            @if($u->email)
                                <div class="text-xs text-slate-400">{{ $u->email }}</div>
                            @endif
                        </td>
                        <td class="px-4 py-3.5">
                            @if($u->isSuperAdmin())
                                <span class="px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-xs font-bold">Barcha ruxsatlar ochiq</span>
                            @elseif(auth()->user()->hasPermission('users.update'))
                                <form method="POST" action="{{ route('users.assign-role', $u) }}">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role_id" onchange="this.form.submit()"
                                            class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-medium focus:border-indigo-600 outline-none">
                                        <option value="">— Rolsiz (faqat profil) —</option>
                                        @foreach($roles as $role)
                                            <option value="{{ $role->id }}" {{ $u->role_id === $role->id ? 'selected' : '' }}>
                                                {{ $role->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </form>
                            @else
                                <span class="text-xs font-semibold text-slate-700">{{ $u->role->name ?? 'Rolsiz' }}</span>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap space-x-1">
                            @if(auth()->user()->hasPermission('users.update'))
                                <a href="{{ route('users.edit', $u) }}"
                                   class="inline-flex px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-indigo-50 hover:text-indigo-700 text-xs font-semibold">
                                    Tahrirlash
                                </a>
                            @endif

                            @if(auth()->user()->hasPermission('users.delete') && ! $u->isSuperAdmin() && $u->id !== auth()->id())
                                <form method="POST" action="{{ route('users.destroy', $u) }}" class="inline"
                                      onsubmit="return confirm('Foydalanuvchini o\'chirishni tasdiqlaysizmi?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold cursor-pointer">
                                        O'chirish
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-5 py-10 text-center text-slate-400">Foydalanuvchilar topilmadi.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
        <div class="p-4 border-t border-slate-100">{{ $users->links() }}</div>
    @endif
</div>
@endsection
