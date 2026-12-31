<?php

namespace App\Http\Middleware;

use App\Services\MenuAccess;
use Illuminate\Support\Facades\Auth;

class CheckMenu
{
    public function handle($request, \Closure $next)
    {
        if (! $request->user()->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login');
        }
        if ($request->routeIs('password.*', 'verification.*', 'logout') || $request->is('confirm-password')) {
            return $next($request);
        }
        $access = new MenuAccess($request->user());
        $request->attributes->set('menuAccess', $access);
        $route = $request->route()->getName();
        if ($route === 'profile.deactivate' && $access->admin) {
            abort(403);
        }
        if (! in_array($route, ['profile.edit', 'profile.update', 'profile.deactivate'], true) && ! $access->allows($route)) {
            if ($route === 'dashboard' && ! $request->expectsJson()) {
                $first = array_key_first($access->menus);

                return $first ? redirect()->route($first) : response()->view('iam.empty');
            }
            abort(403, 'Anda tidak memiliki izin untuk tindakan ini.');
        }

        return $next($request);
    }
}
