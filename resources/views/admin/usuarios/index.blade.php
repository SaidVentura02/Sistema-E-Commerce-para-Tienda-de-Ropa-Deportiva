@extends('layouts.admin')

@section('title', 'Usuarios y Permisos')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="eyebrow mb-1"><span class="eyebrow-bar"></span>PANTALLA 1.3 · SEGURIDAD Y ACCESOS</div>
        <h1 class="h3 fw-bold mb-1" style="font-family: Outfit, sans-serif;">Gestión de Usuarios y <span>Asignación de Roles</span></h1>
        <p class="text-muted small mb-0">Administración de cuentas, estados y permisos por middleware de rol</p>
    </div>
    <button type="button" class="btn btn-dark rounded-3 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalCrearUsuario">
        <i class="bi bi-person-plus-fill me-1"></i> Nuevo usuario
    </button>
</div>

@if(session('success'))
    <div class="alert alert-success border-0 rounded-3 shadow-sm">{{ session('success') }}</div>
@endif
@if(session('error'))
    <div class="alert alert-danger border-0 rounded-3 shadow-sm">{{ session('error') }}</div>
@endif
@if($errors->any())
    <div class="alert alert-danger border-0 rounded-3 shadow-sm">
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
            <div class="panel-card h-100 py-3 px-4">
                <div class="small text-muted text-uppercase fw-bold" style="letter-spacing: .8px;">{{ $rol->nombre }}</div>
                <div class="fs-3 fw-bold mt-1" style="font-family: Outfit, sans-serif;">{{ $resumenRoles[$rol->id] ?? 0 }}</div>
            </div>
        </div>
    @endforeach
</div>

{{-- Filtros --}}
<div class="panel-card mb-4 py-3 px-4">
    <form action="{{ route('admin.usuarios.index') }}" method="GET" class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label small fw-semibold text-secondary">Buscar por nombre, correo, teléfono o RTN</label>
            <input type="text" name="buscar" class="form-control rounded-3" value="{{ $buscar }}" placeholder="Ej: admin@sportcenter.hn">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold text-secondary">Rol</label>
            <select name="rol_id" class="form-select rounded-3">
                <option value="">Todos los roles</option>
                @foreach($roles as $rol)
                    <option value="{{ $rol->id }}" {{ (string) $rolId === (string) $rol->id ? 'selected' : '' }}>
                        {{ $rol->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold text-secondary">Estado</label>
            <select name="estado" class="form-select rounded-3">
                <option value="">Todos</option>
                <option value="1" {{ $estado === '1' ? 'selected' : '' }}>Activos</option>
                <option value="0" {{ $estado === '0' ? 'selected' : '' }}>Inactivos</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button type="submit" class="btn btn-dark rounded-3 w-100 fw-semibold"><i class="bi bi-search me-1"></i> Filtrar</button>
            <a href="{{ route('admin.usuarios.index') }}" class="btn btn-outline-secondary rounded-3" title="Limpiar"><i class="bi bi-x-lg"></i></a>
        </div>
    </form>
</div>

{{-- Tabla CRUD --}}
<div class="panel-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small orders-table">
            <thead class="bg-light">
                <tr>
                    <th class="text-center" style="width: 70px;">ID</th>
                    <th>Usuario</th>
                    <th>Contacto / RTN</th>
                    <th style="width: 225px;">Rol asignado</th>
                    <th class="text-center" style="width: 115px;">Estado</th>
                    <th class="text-end" style="width: 160px;">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse($usuarios as $u)
                    <tr>
                        <td class="text-center font-monospace text-muted">{{ $u->id }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $u->name }}</div>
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
                                <select name="role_id" class="form-select form-select-sm rounded-3" {{ (int) Auth::id() === (int) $u->id ? 'disabled' : '' }}>
                                    @foreach($roles as $rol)
                                        <option value="{{ $rol->id }}" {{ (int) $u->role_id === (int) $rol->id ? 'selected' : '' }}>
                                            {{ $rol->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @if((int) Auth::id() !== (int) $u->id)
                                    <button type="submit" class="btn btn-sm btn-dark rounded-3" title="Guardar rol">
                                        <i class="bi bi-check2"></i>
                                    </button>
                                @endif
                            </form>
                        </td>
                        <td class="text-center">
                            @if($u->activo)
                                <span class="order-status status-done"><span></span>ACTIVO</span>
                            @else
                                <span class="order-status status-pending"><span></span>INACTIVO</span>
                            @endif
                        </td>
                        <td class="text-end">
                            <button type="button"
                                    class="btn btn-sm btn-outline-secondary rounded-3"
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
                                            class="btn btn-sm {{ $u->activo ? 'btn-outline-warning' : 'btn-outline-success' }} rounded-3"
                                            title="{{ $u->activo ? 'Desactivar cuenta' : 'Activar cuenta' }}">
                                        <i class="bi {{ $u->activo ? 'bi-slash-circle' : 'bi-check-circle' }}"></i>
                                    </button>
                                </form>

                                <form action="{{ route('admin.usuarios.destroy', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar o desactivar este usuario?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Eliminar">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>

                    {{-- Modal Editar Usuario --}}
                    <div class="modal fade" id="modalEditarUsuario{{ $u->id }}" tabindex="-1" aria-hidden="true">
                        <div class="modal-dialog modal-lg">
                            <div class="modal-content rounded-4 border-0 shadow">
                                <form action="{{ route('admin.usuarios.update', $u->id) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Editar Usuario · {{ $u->name }}</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Nombre completo *</label>
                                                <input type="text" name="name" class="form-control rounded-3" value="{{ $u->name }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Correo electrónico *</label>
                                                <input type="email" name="email" class="form-control rounded-3" value="{{ $u->email }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Rol *</label>
                                                <select name="role_id" class="form-select rounded-3" required>
                                                    @foreach($roles as $rol)
                                                        <option value="{{ $rol->id }}" {{ (int) $u->role_id === (int) $rol->id ? 'selected' : '' }}>
                                                            {{ $rol->nombre }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Nueva contraseña (opcional)</label>
                                                <input type="password" name="password" class="form-control rounded-3" placeholder="Dejar vacío para mantener la actual">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">Teléfono</label>
                                                <input type="text" name="telefono" class="form-control rounded-3" value="{{ $u->telefono }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">RTN</label>
                                                <input type="text" name="rtn" class="form-control rounded-3" value="{{ $u->rtn }}">
                                            </div>
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold">Fecha de nacimiento</label>
                                                <input type="date" name="fecha_nacimiento" class="form-control rounded-3" value="{{ optional($u->fecha_nacimiento)->format('Y-m-d') }}">
                                            </div>
                                            <div class="col-12">
                                                <div class="form-check">
                                                    <input class="form-check-input rounded-2" type="checkbox" name="activo" value="1" id="activoEdit{{ $u->id }}" {{ $u->activo ? 'checked' : '' }}>
                                                    <label class="form-check-label small fw-semibold" for="activoEdit{{ $u->id }}">Cuenta activa</label>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer border-top">
                                        <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Cancelar</button>
                                        <button type="submit" class="btn btn-dark rounded-3 fw-semibold">Guardar cambios</button>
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
        <div class="px-4 py-3 bg-white border-top">
            {{ $usuarios->links() }}
        </div>
    @endif
</div>

{{-- Modal Crear Usuario --}}
<div class="modal fade" id="modalCrearUsuario" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <form action="{{ route('admin.usuarios.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">Registrar Nuevo Usuario</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nombre completo *</label>
                            <input type="text" name="name" class="form-control rounded-3" value="{{ old('name') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Correo electrónico *</label>
                            <input type="email" name="email" class="form-control rounded-3" value="{{ old('email') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Contraseña *</label>
                            <input type="password" name="password" class="form-control rounded-3" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Rol *</label>
                            <select name="role_id" class="form-select rounded-3" required>
                                <option value="">Selecciona un rol...</option>
                                @foreach($roles as $rol)
                                    <option value="{{ $rol->id }}" {{ (string) old('role_id') === (string) $rol->id ? 'selected' : '' }}>
                                        {{ $rol->nombre }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Teléfono</label>
                            <input type="text" name="telefono" class="form-control rounded-3" value="{{ old('telefono') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">RTN</label>
                            <input type="text" name="rtn" class="form-control rounded-3" value="{{ old('rtn') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Fecha de nacimiento</label>
                            <input type="date" name="fecha_nacimiento" class="form-control rounded-3" value="{{ old('fecha_nacimiento') }}">
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input rounded-2" type="checkbox" name="activo" value="1" id="activoCreate" checked>
                                <label class="form-check-label small fw-semibold" for="activoCreate">Cuenta activa</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-dark rounded-3 fw-semibold">Crear usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection