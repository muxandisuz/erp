<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPanelPermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->hasPermission($permission)) {
            return $next($request);
        }

        if (in_array($permission, ['dashboard', 'dashboard.view'], true) && $request->routeIs('dashboard')) {
            return redirect()->to($user->defaultHomeRoute());
        }

        abort(403, 'Sizda ushbu amalni bajarish yoki bo\'limga kirish ruxsati mavjud emas.');
    }
}
