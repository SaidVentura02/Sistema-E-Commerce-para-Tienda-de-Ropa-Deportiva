<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    #esta y showregister ahora son segun el rol no directo al panel de marcas del admin
    public function showLogin(){
        if (Auth::check()){
            return $this->redirigirPorRol();
        }

        return view('auth.login');
    }

    #nueva funcion login que redirige segun el rol
    public function login(Request $request){
        $logInfo = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        $logInfo['activo'] = true;
        if(Auth::attempt($logInfo)){
            $request->session()->regenerate();
            $request->session()->forget('url.intended');
            return $this->redirigirPorRol();
        }

        return back()->withErrors([
            'email' => 'Credenciales no validas o cuenta inactiva'
        ])->onlyInput('email');
    }

    #funcion nueva: redirige segun el rol, admin a protal admin, cliente a inicio con su perfil
    private function redirigirPorRol(){
        $rol = Auth::user()->role?->nombre;
        switch($rol){
            case 'Administrador':
                return redirect()->route('admin.dashboard');
            case 'Operador':
                return redirect()->route('operador.dashboard');
            case 'Cliente':
                return redirect()->route('inicio');
            default:
                Auth::logout();
                request()->session()->invalidate();
                request()->session()->regenerateToken();
                return redirect()->route('login')->withErrors([
                    'email' => 'El usuario no tiene un rol valido.'
                ]);
        }
    }

    public function showRegister(){
        if(Auth::check()){
             return $this->redirigirPorRol();
        }

        return view('auth.register');
    }

    //nueva funcion, ahora no permite seleccionar rol al usuario
    public function register(Request $request){
        $request->validate([
            'name' => 'required|string|max:255',
            'telefono' => 'nullable|string|max:20',
            'rtn' => 'nullable|string|max:20',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:5',
        ]);

        $rolCliente = Role::where('nombre', 'Cliente')->firstOrFail();
        $user = User::create([
            'name' => $request->name,
            'role_id' => $rolCliente->id,
            'telefono' => $request->telefono,
            'rtn' => $request->rtn,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'activo' => true
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        return redirect()->route('inicio')
            ->with('success', 'Se ha creado un nuevo usuario.');
    }


    public function logout(Request $request){
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Se ha cerrado la sesion.');
    } 
}
