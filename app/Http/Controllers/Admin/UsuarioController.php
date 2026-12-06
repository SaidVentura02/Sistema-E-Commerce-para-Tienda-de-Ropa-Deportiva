<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $buscar = trim((string) $request->get('buscar', ''));
        $rolId = $request->get('rol_id');
        $estado = $request->get('estado');

        $query = User::with('role')->orderByDesc('id');

        if ($buscar !== '') {
            $query->where(function ($q) use ($buscar) {
                $q->where('name', 'like', "%{$buscar}%")
                  ->orWhere('email', 'like', "%{$buscar}%")
                  ->orWhere('telefono', 'like', "%{$buscar}%")
                  ->orWhere('rtn', 'like', "%{$buscar}%");
            });
        }

        if (!empty($rolId)) {
            $query->where('role_id', (int) $rolId);
        }

        if ($estado === '1' || $estado === '0') {
            $query->where('activo', $estado === '1');
        }

        $usuarios = $query->paginate(15)->withQueryString();
        $roles = Role::orderBy('id')->get();

        $resumenRoles = User::select('role_id', DB::raw('COUNT(*) as total'))
            ->groupBy('role_id')
            ->pluck('total', 'role_id');

        return view('admin.usuarios.index', compact(
            'usuarios',
            'roles',
            'resumenRoles',
            'buscar',
            'rolId',
            'estado'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email', 'max:150', 'unique:users,email'],
            'password'         => ['required', 'string', 'min:8'],
            'role_id'          => ['required', 'integer', 'exists:roles,id'],
            'telefono'         => ['nullable', 'string', 'max:25'],
            'rtn'              => ['nullable', 'string', 'max:25'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'activo'           => ['nullable', 'boolean'],
        ]);

        User::create([
            'name'             => $data['name'],
            'email'            => $data['email'],
            'password'         => Hash::make($data['password']),
            'role_id'          => (int) $data['role_id'],
            'telefono'         => $data['telefono'] ?? null,
            'rtn'              => $data['rtn'] ?? null,
            'fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
            'activo'           => $request->boolean('activo', true),
        ]);

        return back()->with('success', 'Usuario creado y rol asignado correctamente.');
    }

    public function update(Request $request, User $usuario)
    {
        $data = $request->validate([
            'name'             => ['required', 'string', 'max:150'],
            'email'            => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($usuario->id)],
            'password'         => ['nullable', 'string', 'min:8'],
            'role_id'          => ['required', 'integer', 'exists:roles,id'],
            'telefono'         => ['nullable', 'string', 'max:25'],
            'rtn'              => ['nullable', 'string', 'max:25'],
            'fecha_nacimiento' => ['nullable', 'date', 'before_or_equal:today'],
            'activo'           => ['nullable', 'boolean'],
        ]);

        $nuevoActivo = $request->boolean('activo', (bool) $usuario->activo);
        $rolSeleccionado = Role::find((int) $data['role_id']);

        if ((int) Auth::id() === (int) $usuario->id) {
            if (!$nuevoActivo) {
                return back()->with('error', 'No puedes desactivar tu propia cuenta mientras estás en sesión.');
            }
            if ($rolSeleccionado && $rolSeleccionado->nombre !== 'Administrador') {
                return back()->with('error', 'No puedes quitarte el rol de Administrador a tu propia cuenta.');
            }
        }

        $payload = [
            'name'             => $data['name'],
            'email'            => $data['email'],
            'role_id'          => (int) $data['role_id'],
            'telefono'         => $data['telefono'] ?? null,
            'rtn'              => $data['rtn'] ?? null,
            'fecha_nacimiento' => $data['fecha_nacimiento'] ?? null,
            'activo'           => $nuevoActivo,
        ];

        if (!empty($data['password'])) {
            $payload['password'] = Hash::make($data['password']);
        }

        $usuario->update($payload);

        return back()->with('success', 'Datos y permisos del usuario actualizados.');
    }

    public function actualizarRol(Request $request, User $usuario)
    {
        $data = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ]);

        $rolSeleccionado = Role::find((int) $data['role_id']);

        if ((int) Auth::id() === (int) $usuario->id && $rolSeleccionado && $rolSeleccionado->nombre !== 'Administrador') {
            return back()->with('error', 'No puedes cambiar tu propio rol de Administrador.');
        }

        $usuario->update(['role_id' => (int) $data['role_id']]);

        return back()->with('success', 'Rol actualizado para ' . $usuario->name . '.');
    }

    public function cambiarEstado(User $usuario)
    {
        if ((int) Auth::id() === (int) $usuario->id) {
            return back()->with('error', 'No puedes desactivar tu propia cuenta.');
        }

        $usuario->update(['activo' => !$usuario->activo]);

        return back()->with('success', 'Estado de la cuenta actualizado.');
    }

    public function destroy(User $usuario)
    {
        if ((int) Auth::id() === (int) $usuario->id) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        $tieneReferencias = $usuario->pedidos()->exists()
            || $usuario->comprasRegistradas()->exists()
            || $usuario->comprasRecibidas()->exists()
            || $usuario->movimientosFinancieros()->exists();

        if ($tieneReferencias) {
            $usuario->update(['activo' => false]);
            return back()->with('success', 'El usuario tiene historial operativo o financiero; se marcó como INACTIVO para conservar la integridad de los registros.');
        }

        $usuario->delete();

        return back()->with('success', 'Usuario eliminado correctamente.');
    }
}