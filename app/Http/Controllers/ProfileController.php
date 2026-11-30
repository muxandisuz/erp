<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'login' => ['required', 'string', 'max:100', Rule::unique('users', 'login')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'current_password' => ['nullable', 'required_with:new_password', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Ism kiritilishi shart.',
            'login.required' => 'Login kiritilishi shart.',
            'login.unique' => 'Ushbu login band.',
            'current_password.current_password' => 'Joriy parol noto\'g\'ri.',
            'new_password.min' => 'Yangi parol kamida 6 ta belgidan iborat bo\'lishi kerak.',
            'new_password.confirmed' => 'Yangi parol tasdig\'i mos kelmadi.',
        ]);

        $user->name = $validated['name'];
        $user->login = $validated['login'];
        $user->email = $validated['email'] ?? null;
        $user->phone = $validated['phone'] ?? null;

        if (! empty($validated['new_password'])) {
            $user->password = Hash::make($validated['new_password']);
        }

        $user->save();

        return redirect()
            ->route('profile.edit')
            ->with('success', 'Profil ma\'lumotlari muvaffaqiyatli yangilandi.');
    }
}
