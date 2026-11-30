<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Login kiritilishi shart.',
            'password.required' => 'Parol kiritilishi shart.',
        ]);

        $remember = $request->boolean('remember');
        $loginField = filter_var($credentials['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'login';

        if (Auth::attempt([$loginField => $credentials['login'], 'password' => $credentials['password']], $remember)) {
            $request->session()->regenerate();

            /** @var User $user */
            $user = Auth::user();
            ActivityLog::record('Avtorizatsiya', 'login', "{$user->name} (@{$user->login}) tizimga kirdi.");
            $defaultUrl = $user->defaultHomeRoute();

            $intended = (string) $request->session()->pull('url.intended', $defaultUrl);
            if ($request->isSecure() && str_starts_with($intended, 'http://')) {
                $intended = 'https://'.substr($intended, 7);
            }

            return redirect()->to($intended);
        }

        return back()
            ->withErrors(['login' => 'Login yoki parol noto\'g\'ri kiritildi.'])
            ->onlyInput('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
