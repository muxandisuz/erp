@php
    /** @var \App\Models\Role|null $editingRole */
    $editingRole = $role ?? null;
@endphp

<div class="space-y-6">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Rol nomi *</label>
            <input type="text" name="name" value="{{ old('name', $editingRole?->name) }}" required
                   placeholder="Masalan: Sotuvchi, Omborchi, Hisobchi..."
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
        </div>

        <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Qisqacha izoh</label>
            <input type="text" name="description" value="{{ old('description', $editingRole?->description) }}"
                   placeholder="Ushbu rol egalari qanday vazifa bajaradi..."
                   class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-indigo-600 outline-none">
        </div>
    </div>

    <!-- Panellar va CRUD amallar jadvali -->
    <div class="rounded-2xl border border-slate-200 overflow-hidden">
        <div class="px-5 py-3.5 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h4 class="text-sm font-bold text-slate-900">Panellar va amallar ruxsatlari matritsasi</h4>
                <p class="text-xs text-slate-500">Har bir panel uchun Ko'rish, Yaratish, Yangilash va O'chirish huquqlarini belgilang</p>
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold">
                <button type="button" onclick="toggleAllPerms(true)" class="text-indigo-600 hover:underline cursor-pointer">
                    Barchasini belgilash
                </button>
                <span class="text-slate-300">|</span>
                <button type="button" onclick="toggleAllPerms(false)" class="text-slate-500 hover:underline cursor-pointer">
                    Tozalash
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-slate-100/70 text-xs uppercase text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3">Panel (Bo'lim)</th>
                        <th class="px-4 py-3 text-center">Ko'rish</th>
                        <th class="px-4 py-3 text-center">Yaratish</th>
                        <th class="px-4 py-3 text-center">Yangilash</th>
                        <th class="px-4 py-3 text-center">O'chirish</th>
                        <th class="px-4 py-3 text-right">Qatorni belgilash</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach($panelPermissions as $panel)
                        @php
                            $actions = $panel->availableActions();
                            $module = $panel->value;
                        @endphp
                        <tr class="hover:bg-slate-50/70" data-module="{{ $module }}">
                            <td class="px-5 py-3.5 font-bold text-slate-900">
                                <span class="mr-1.5">{{ $panel->icon() }}</span>
                                {{ $panel->label() }}
                            </td>

                            @foreach(['view', 'create', 'update', 'delete'] as $actKey)
                                <td class="px-4 py-3.5 text-center">
                                    @if(isset($actions[$actKey]))
                                        @php
                                            $permKey = "{$module}.{$actKey}";
                                            $oldPerms = old('permissions');
                                            $checked = is_array($oldPerms)
                                                ? in_array($permKey, $oldPerms, true)
                                                : ($editingRole?->hasPermission($permKey) ?? false);
                                        @endphp
                                        <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                            <input type="checkbox"
                                                   name="permissions[]"
                                                   value="{{ $permKey }}"
                                                   data-module="{{ $module }}"
                                                   data-action="{{ $actKey }}"
                                                   onchange="onPermChange(this)"
                                                   {{ $checked ? 'checked' : '' }}
                                                   class="perm-cb w-4 h-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer">
                                            <span class="text-xs text-slate-600 sm:hidden">{{ $actions[$actKey] }}</span>
                                        </label>
                                    @else
                                        <span class="text-slate-300">—</span>
                                    @endif
                                </td>
                            @endforeach

                            <td class="px-4 py-3.5 text-right">
                                <button type="button" onclick="toggleModuleRow('{{ $module }}')"
                                        class="text-xs font-semibold text-indigo-600 hover:underline cursor-pointer">
                                    Hammasi
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
        <label class="flex items-start gap-3 text-xs sm:text-sm text-slate-800 cursor-pointer">
            <input type="checkbox" name="own_data_only" value="1"
                   {{ old('own_data_only', $editingRole?->own_data_only) ? 'checked' : '' }}
                   class="mt-0.5 w-4 h-4 rounded border-slate-300 text-amber-600">
            <span>
                <strong class="block text-slate-900">Faqat o'zi kiritgan ma'lumotlarni ko'rsin</strong>
                Yoqilsa, ruxsat berilgan panellarda (Mijozlar, Sotuvlar, Xarajatlar, Kirimlar) foydalanuvchiga faqat o'zi yaratgan ma'lumotlar ko'rinadi.
            </span>
        </label>
    </div>
</div>

@push('scripts')
<script>
    function toggleAllPerms(state) {
        document.querySelectorAll('.perm-cb').forEach(cb => cb.checked = state);
    }

    function toggleModuleRow(module) {
        const cbs = Array.from(document.querySelectorAll(`.perm-cb[data-module="${module}"]`));
        const allChecked = cbs.every(cb => cb.checked);
        cbs.forEach(cb => cb.checked = !allChecked);
    }

    function onPermChange(el) {
        const module = el.dataset.module;
        const action = el.dataset.action;

        // Agar create/update/delete yoqilsa, view ham avtomatik yoqilsin
        if (action !== 'view' && el.checked) {
            const viewCb = document.querySelector(`.perm-cb[data-module="${module}"][data-action="view"]`);
            if (viewCb) viewCb.checked = true;
        }

        // Agar view o'chirilsa, qolgan amallar ham o'chirilsin
        if (action === 'view' && !el.checked) {
            document.querySelectorAll(`.perm-cb[data-module="${module}"]`).forEach(cb => cb.checked = false);
        }
    }
</script>
@endpush
