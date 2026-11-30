<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        #solicita la ruta
        $user = Auth::user();
        #mira si esta autenticado
        if (!$user) {
            return redirect()->route('login');
        }
            #mira si usuario esta activo
        if (!$user->activo) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('login')->withErrors(['email' => 'La cuenta se encuentra inactiva.']);
        }

        ##mira si tiene un rol que permite entrar a la pagina solo con el link
        if (!in_array($user->role?->nombre, $roles, true)) {
            abort(403, 'no puedes acceder a esta pagina');
        }
        return $next($request);
    }
}
