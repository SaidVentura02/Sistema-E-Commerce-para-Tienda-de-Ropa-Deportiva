<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirigirPorRol();
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $logInfo = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $logInfo['activo'] = true;

        if (Auth::attempt($logInfo)) {
            $request->session()->regenerate();
            $request->session()->forget('url.intended');

            return $this->redirigirPorRol();
        }

        return back()->withErrors([
            'email' => 'Credenciales no validas o cuenta inactiva',
        ])->onlyInput('email');
    }

    private function redirigirPorRol()
    {
        $rol = Auth::user()->role?->nombre;

        switch ($rol) {
            case 'Administrador':
                session()->forget('carrito_pendiente');
                return redirect()->route('admin.dashboard');

            case 'Operador':
                session()->forget('carrito_pendiente');
                return redirect()->route('operador.dashboard');

            case 'Cliente':
                if (session()->has('carrito_pendiente')) {
                    $agregado = app(CarritoController::class)->procesarPendiente();

                    return redirect()->route('carrito.index')
                        ->with(
                            $agregado ? 'success' : 'info',
                            $agregado
                                ? '¡Bienvenido! Tu producto ya fue agregado al carrito.'
                                : 'No se pudo agregar el producto pendiente por falta de stock.'
                        );
                }

                return redirect()->route('inicio');

            default:
                Auth::logout();
                request()->session()->invalidate();
                request()->session()->regenerateToken();

                return redirect()->route('login')->withErrors([
                    'email' => 'El usuario no tiene un rol valido.',
                ]);
        }
    }

    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirigirPorRol();
        }

        return view('auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'telefono'         => 'nullable|string|max:20',
            'rtn'              => 'nullable|string|max:20',
            'fecha_nacimiento' => 'required|date|before:today|after:1900-01-01',
            'email'            => 'required|string|email|max:255|unique:users',
            'password'         => 'required|string|min:5',
        ], [
            'fecha_nacimiento.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nacimiento.before'   => 'La fecha de nacimiento debe ser anterior a hoy.',
        ]);

        $rolCliente = Role::where('nombre', 'Cliente')->firstOrFail();

        $user = DB::transaction(function () use ($request, $rolCliente) {
            $nuevoUser = User::create([
                'name'     => $request->name,
                'role_id'  => $rolCliente->id,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
                'activo'   => true,
            ]);

            $nuevoUser->cliente()->create([
                'telefono'         => $request->telefono,
                'rtn'              => $request->rtn,
                'fecha_nacimiento' => $request->fecha_nacimiento,
            ]);

            return $nuevoUser;
        });

        Auth::login($user);
        $request->session()->regenerate();

        if (session()->has('carrito_pendiente')) {
            $agregado = app(CarritoController::class)->procesarPendiente();

            return redirect()->route('carrito.index')
                ->with('success', $agregado
                    ? 'Cuenta creada y producto agregado a tu carrito.'
                    : 'Se ha creado un nuevo usuario.');
        }

        return redirect()->route('inicio')
            ->with('success', 'Se ha creado un nuevo usuario.');
    }

    public function logout(Request $request)
    {
        $tienda_id = app(\App\Services\SucursalService::class)->id();

        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('tienda_id', $tienda_id);

        return redirect()->route('login')->with('success', 'Se ha cerrado la sesión.');
    }
}