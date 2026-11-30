<?php

namespace App\Http\Controllers;

use App\Enums\PanelPermission;
use App\Models\ActivityLog;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount('users')->orderBy('name')->get();

        return view('roles.index', [
            'roles' => $roles,
            'panelPermissions' => PanelPermission::cases(),
        ]);
    }

    public function create(): View
    {
        return view('roles.create', [
            'panelPermissions' => PanelPermission::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(PanelPermission::allPermissionKeys())],
            'own_data_only' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Rol nomi kiritilishi shart.',
            'name.unique' => 'Ushbu nomdagi rol allaqachon mavjud.',
        ]);

        $role = Role::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'permissions' => $this->normalizePermissions($validated['permissions'] ?? []),
            'own_data_only' => $request->boolean('own_data_only'),
        ]);

        ActivityLog::record('Rollar', 'created', "Yangi rol '{$role->name}' yaratildi.");

        return redirect()
            ->route('roles.index')
            ->with('success', 'Yangi rol va uning ruxsatlari muvaffaqiyatli yaratildi.');
    }

    public function edit(Role $role): View
    {
        return view('roles.edit', [
            'role' => $role,
            'panelPermissions' => PanelPermission::cases(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(PanelPermission::allPermissionKeys())],
            'own_data_only' => ['nullable', 'boolean'],
        ]);

        $role->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'permissions' => $this->normalizePermissions($validated['permissions'] ?? []),
            'own_data_only' => $request->boolean('own_data_only'),
        ]);

        ActivityLog::record('Rollar', 'updated', "Rol '{$role->name}' ruxsatlari yangilandi.");

        return redirect()
            ->route('roles.index')
            ->with('success', "'{$role->name}' roli ruxsatlari yangilandi.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        $name = $role->name;
        $role->delete();
        ActivityLog::record('Rollar', 'deleted', "Rol '{$name}' o'chirildi.");

        return redirect()
            ->route('roles.index')
            ->with('success', "'{$name}' roli o'chirildi.");
    }

    /**
     * Create/update/delete tanlangan bo'lsa, modulning '.view' ruxsatini ham avtomatik qo'shadi.
     *
     * @param  array<int, string>  $rawPermissions
     * @return list<string>
     */
    private function normalizePermissions(array $rawPermissions): array
    {
        $normalized = [];
        foreach ($rawPermissions as $perm) {
            $normalized[$perm] = true;
            if (str_contains($perm, '.')) {
                [$module] = explode('.', $perm, 2);
                $normalized["{$module}.view"] = true;
            }
        }

        return array_keys($normalized);
    }
}
