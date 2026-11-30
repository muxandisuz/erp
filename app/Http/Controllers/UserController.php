<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();

        $query = User::with('role')->orderByDesc('is_super_admin')->orderBy('name');

        if ($search !== '') {
            $query->where(static function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('login', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return view('users.index', [
            'users' => $query->paginate(20)->withQueryString(),
            'roles' => Role::orderBy('name')->get(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:100', 'unique:users,login'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:6'],
            'role_id' => ['nullable', 'exists:roles,id'],
        ], [
            'name.required' => 'Foydalanuvchi ismi kiritilishi shart.',
            'login.required' => 'Login kiritilishi shart.',
            'login.unique' => 'Ushbu login allaqachon band.',
            'password.required' => 'Parol kiritilishi shart.',
            'password.min' => 'Parol kamida 6 ta belgidan iborat bo\'lishi kerak.',
        ]);

        $created = User::create([
            'name' => $validated['name'],
            'login' => $validated['login'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'is_super_admin' => false,
            'role_id' => ! empty($validated['role_id']) ? (int) $validated['role_id'] : null,
        ]);

        ActivityLog::record('Foydalanuvchilar', 'created', "Yangi foydalanuvchi '{$created->name}' (@{$created->login}) yaratildi.");

        return redirect()
            ->route('users.index')
            ->with('success', 'Yangi foydalanuvchi yaratildi.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'managedUser' => $user,
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:100', Rule::unique('users', 'login')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['nullable', 'string', 'min:6'],
            'role_id' => ['nullable', 'exists:roles,id'],
        ]);

        $user->name = $validated['name'];
        $user->login = $validated['login'];
        $user->email = $validated['email'] ?? null;
        $user->phone = $validated['phone'] ?? null;

        if (! $user->isSuperAdmin()) {
            $user->role_id = ! empty($validated['role_id']) ? (int) $validated['role_id'] : null;
        }

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();
        ActivityLog::record('Foydalanuvchilar', 'updated', "Foydalanuvchi '{$user->name}' (@{$user->login}) ma'lumotlari yangilandi.");

        return redirect()
            ->route('users.index')
            ->with('success', "{$user->name} ma'lumotlari va roli yangilandi.");
    }

    public function assignRole(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return back()->with('error', 'Bosh administrator rolini o\'zgartirib bo\'lmaydi.');
        }

        $validated = $request->validate([
            'role_id' => ['nullable', 'exists:roles,id'],
        ]);

        $user->update([
            'role_id' => ! empty($validated['role_id']) ? (int) $validated['role_id'] : null,
        ]);

        $roleName = $user->fresh('role')?->role?->name ?? 'Rolsiz';
        ActivityLog::record('Foydalanuvchilar', 'updated', "Foydalanuvchi '{$user->name}' uchun rol '{$roleName}' etib belgilandi.");

        return redirect()
            ->route('users.index')
            ->with('success', "{$user->name} uchun rol muvaffaqiyatli yangilandi.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin() || $user->id === $request->user()?->id) {
            return back()->with('error', 'Ushbu foydalanuvchini o\'chirib bo\'lmaydi.');
        }

        $name = $user->name;
        $user->delete();
        ActivityLog::record('Foydalanuvchilar', 'deleted', "Foydalanuvchi '{$name}' o'chirildi.");

        return redirect()
            ->route('users.index')
            ->with('success', 'Foydalanuvchi o\'chirildi.');
    }
}
