@extends('layouts.admin')

@section('title', 'Usuarios y Permisos')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <span class="badge bg-dark rounded-0 mb-1">PANTALLA 1.3 · SEGURIDAD Y ACCESOS</span>
        <h1 class="h3 fw-bold mb-0">Gestión de Usuarios y Asignación de Roles</h1>
        <small class="text-muted">Administración de cuentas, estados y permisos por middleware de rol</small>
    </div>
    <button type="button" class="btn btn-dark rounded-0" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
        <i class="bi bi-person-plus-fill me-1"></i> Nuevo usuario
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success rounded-0 border-dark">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger rounded-0 border-dark">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger rounded-0 border-dark">
        <ul class="mb-0 small">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Resumen por rol --}}
<div class="row g-3 mb-4">
    @foreach($roles as $rol)
        <div class="col-6 col-md-3">
            <div class="card border-dark rounded-0 h-100">
                <div class="card-body py-3">
                    <div class="small text-muted text-uppercase fw-bold">{{ $rol->nombre }}</div>
                    <div class="fs-4 fw-bold">{{ $resumenRoles[$rol->id] ?? 0 }}</div>
                </div>
            </div>
        </div>
    @endforeach
</div>

{{-- Filtros --}}
<div class="card border-dark rounded-0 mb-4">
    <div class="card-body">
        <form action="{{ route('admin.usuarios.index') }}" method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-bold">Buscar por nombre, correo, teléfono o RTN</label>
                <input type="text" name="buscar" class="form-control rounded-0 border-dark" value="{{ $buscar }}" placeholder="Ej: admin@sportcenter.hn">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Rol</label>
                <select name="rol_id" class="form-select rounded-0 border-dark">
                    <option value="">Todos los roles</option>
                    @foreach($roles as $rol)
                        <option value="{{ $rol->id }}" {{ (string) $rolId === (string) $rol->id ? 'selected' : '' }}>
                            {{ $rol->nombre }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Estado</label>
                <select name="estado" class="form-select rounded-0 border-dark">
                    <option value="">Todos</option>
                    <option value="1" {{ $estado === '1' ? 'selected' : '' }}>Activos</option>
                    <option value="0" {{ $estado === '0' ? 'selected' : '' }}>Inactivos</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-dark rounded-0 w-100"><i class="bi bi-search"></i> Filtrar</button>
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-outline-dark rounded-0" title="Limpiar"><i class="bi bi-x-lg"></i></a>
            </div>
        </form>
    </div>
</div>

{{-- Tabla CRUD --}}
<div class="card border-dark rounded-0">
    <div class="table-responsive">
        <table class="table table-bordered border-dark align-middle mb-0 small">
            <thead class="table-dark">
                <tr>
                    <th style="width: 60px;">ID</th>
                    <th>Usuario</th>
                    <th>Contacto / RTN</th>
                    <th style="width: 220px;">Rol asignado</th>
                    <th style="width: 110px;">Estado</th>
                    <th class="text-end" style="width: 165px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $u)
                    <tr>
                        <td class="text-center font-monospace">{{ $u->id }}</td>
                        <td>
                            <div class="fw-bold">{{ $u->name }}</div>
                            <div class="text-muted">{{ $u->email }}</div>
                        </td>
                        <td>
                            <div>Tel: <strong>{{ $u->telefono ?: 'N/D' }}</strong></div>
                            <div>RTN: <span class="font-monospace">{{ $u->rtn ?: 'N/D' }}</span></div>
                        </td>
                        <td>
                            <form action="{{ route('admin.usuarios.rol', $u->id) }}" method="POST" class="d-flex gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="role_id" class="form-select form-select-sm rounded-0 border-dark" {{ (int) Auth::id() === (int) $u->id ? 'disabled' : '' }}>
                                    @foreach($roles as $rol)
                                        <option value="{{ $rol->id }}" {{ (int) $u->role_id === (int) $rol->id ? 'selected' : '' }}>
                                            {{ $rol->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @if((int) Auth::id() !== (int) $u->id)
                                    <button type="submit" class="btn btn-sm btn-dark rounded-0" title="Guardar rol">
                                        <i class="bi bi-check2"></i>
                                    </button>
                                @endif
                            </form>
                        </td>
                        <td class="text-center">
                            @if($u->activo)
                                <span class="badge bg-success rounded-0">ACTIVO</span>
                            @else
                                <span class="badge bg-secondary rounded-0">INACTIVO</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-dark rounded-0"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEditarUsuario{{ $u->id }}"
                                    title="Editar usuario">
                                <i class="bi bi-pencil-square"></i>
                            </button>

                            @if((int) Auth::id() !== (int) $u->id)
                                <form action="{{ route('admin.usuarios.estado', $u->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                            class="btn btn-sm {{ $u->activo ? 'btn-outline-warning' : 'btn-outline-success' }} rounded-0"
                                            title="{{ $u->activo ? 'Desactivar cuenta' : 'Activar cuenta' }}">
                                        <i class="bi {{ $u->activo ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                    </button>
                                </form>

                                <form action="{{ route('admin.usuarios.destroy', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar o desactivar este usuario?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>

                    {{-- Modal Editar Usuario --}}
                    <div class="modal fade" id="modalEditarUsuario{{ $u->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content rounded-0 border-dark">
                                <form action="{{ route('admin.usuarios.update', $u->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header bg-dark text-white rounded-0">
                                        <h5 class="modal-title">Editar Usuario · {{ $u->name }}</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold">Nombre completo *</label>
                                                <input type="text" name="name" class="form-control rounded-0 border-dark" value="{{ $u->name }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold">Correo electrónico *</label>
                                                <input type="email" name="email" class="form-control rounded-0 border-dark" value="{{ $u->email }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold">Rol *</label>
                                                <select name="role_id" class="form-select rounded-0 border-dark" required>
                                                    @foreach($roles as $rol)
                                                        <option value="{{ $rol->id }}" {{ (int) $u->role_id === (int) $rol->id ? 'selected' : '' }}>
                                                            {{ $rol->nombre }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-bold">Nueva contraseña (opcional)</label>
                                                <input type="password" name="password" class="form-control rounded-0 border-dark" placeholder="Dejar vacío para mantener la actual">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-bold">Teléfono</label>
                                                <input type="text" name="telefono" class="form-control rounded-0 border-dark" value="{{ $u->telefono }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-bold">RTN</label>
                                                <input type="text" name="rtn" class="form-control rounded-0 border-dark" value="{{ $u->rtn }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-bold">Fecha de nacimiento</label>
                                                <input type="date" name="fecha_nacimiento" class="form-control rounded-0 border-dark" value="{{ optional($u->fecha_nacimiento)->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input rounded-0 border-dark" type="checkbox" name="activo" value="1" id="activoEdit{{ $u->id }}" {{ $u->activo ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-bold" for="activoEdit{{ $u->id }}">Cuenta activa</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer rounded-0">
                                        <button type="button" class="btn btn-outline-dark rounded-0" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-dark rounded-0">Guardar cambios</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">No se encontraron usuarios con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($usuarios->hasPages())
        <div class="card-footer bg-white border-top border-dark">
            {{ $usuarios->links() }}
        </div>
    @endif
</div>

{{-- Modal Crear Usuario --}}
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-0 border-dark">
            <form action="{{ route('admin.usuarios.store') }}" method="POST">
                @csrf
                <div class="modal-header bg-dark text-white rounded-0">
                    <h5 class="modal-title">Registrar Nuevo Usuario</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nombre completo *</label>
                            <input type="text" name="name" class="form-control rounded-0 border-dark" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Correo electrónico *</label>
                            <input type="email" name="email" class="form-control rounded-0 border-dark" value="{{ old('email') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Contraseña *</label>
                            <input type="password" name="password" class="form-control rounded-0 border-dark" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Rol *</label>
                            <select name="role_id" class="form-select rounded-0 border-dark" required>
                                <option value="">Selecciona un rol...</option>
                                @foreach($roles as $rol)
                                    <option value="{{ $rol->id }}" {{ (string) old('role_id') === (string) $rol->id ? 'selected' : '' }}>
                                        {{ $rol->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Teléfono</label>
                            <input type="text" name="telefono" class="form-control rounded-0 border-dark" value="{{ old('telefono') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">RTN</label>
                            <input type="text" name="rtn" class="form-control rounded-0 border-dark" value="{{ old('rtn') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Fecha de nacimiento</label>
                            <input type="date" name="fecha_nacimiento" class="form-control rounded-0 border-dark" value="{{ old('fecha_nacimiento') }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input rounded-0 border-dark" type="checkbox" name="activo" value="1" id="activoCreate" checked>
                                <label class="form-check-label small fw-bold" for="activoCreate">Cuenta activa</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer rounded-0">
                    <button type="button" class="btn btn-outline-dark rounded-0" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark rounded-0">Crear usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>