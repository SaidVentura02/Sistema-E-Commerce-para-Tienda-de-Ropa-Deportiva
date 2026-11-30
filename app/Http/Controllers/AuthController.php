<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(){
        if (Auth::check()){
            return redirect()->route('admin.marcas.index');
        }

        return view('auth.login');
    }


    public function login(Request $request){
        $logInfo = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if(Auth::attempt($logInfo)){
            $request->session()->regenerate();
            
            return redirect()->intended(route('admin.marcas.index'))->with('success', 'Se ha iniciado sesion.');
        }

        return back()->withErrors([
            'email' => 'Credenciales no validas'
        ])->onlyInput('email');
    }


    public function showRegister(){
        if(Auth::check()){
            return redirect()->route('admin.marcas.index');
        }

        return view('auth.register');
    }


    public function register(Request $request){
        $request->validate([
            'name' => 'required|string|max:255',
            'role_id' => 'required',
            'telefono' => 'nullable|string|max:20',
            'rtn' => 'nullable|string|max:20',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:5',

        ]);

        $user = User::create([
            'name' => $request->name,
            'role_id' => $request->role_id,
            'telefono' => $request->telefono,
            'rtn' => $request->rtn,
            'email' => $request->email,
            'password' => Hash::make($request->password)
        ]);

        Auth::login($user);

        return redirect()->route('admin.marcas.index')->with('success', 'Se ha creado un nuevo usuario.');
    }


    public function logout(Request $request){
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Se ha cerrado la sesion.');
    } 
}
