<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Registro') | Sport Center </title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.ico') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('assets/css/styles.css') }}" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="bg-dark text-white text-center py-2 small">
        Envíos a todo Honduras | Nueva temporada ya disponible
    </div>
    <div class="text-center fw-bold shadow-sm fs-1">
        <a class="navbar-brand fw-bolder" href="{{ route('inicio') }}">Sport Center</a>
    </div>

    <div class="container py-3 d-flex flex-column justify-content-center align-items-center min-vh-100">
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white">
                Sistema de autentificación de Sport Center
            </div>
            <div class="card-body">
                <h2>Ingrese los datos para crear una cuenta</h2>

                <form class="py-3" action="{{ route('register.post') }}" method="POST">
                    @csrf
                    <div class="form">
                        <div class="form-group w-75 mb-2">
                            <label for="inputName">Nombre Completo</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="inputName" name="name" value="{{ old('name') }}" placeholder="Ingrese su nombre" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group w-75 mb-2">
                            <label for="inputTelefono">Número telefonico</label>
                            <input type="text" class="form-control @error('telefono') is-invalid @enderror" id="inputTelefono" name="telefono" value="{{ old('telefono') }}" placeholder="9988-XXXX">
                            @error('telefono') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group w-75 mb-2">
                            <label for="inputRtn">RTN</label>
                            <input type="text" class="form-control @error('rtn') is-invalid @enderror" id="inputRtn" name="rtn" value="{{ old('rtn') }}" placeholder="0801XXXXXXXXXX">
                            @error('rtn') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group w-75 mb-2">
                            <label for="inputFechaNacimiento">Fecha de nacimiento</label>
                            <input type="date" class="form-control @error('fecha_nacimiento') is-invalid @enderror" id="inputFechaNacimiento" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}" max="{{ now()->subDay()->format('Y-m-d') }}" required>
                            <small class="text-muted">Se utiliza para aplicar descuentos especiales (Tercera y Cuarta Edad).</small>
                            @error('fecha_nacimiento') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group w-75 mb-2">
                            <label for="inputEmail">Correo Electronico</label>
                            <input type="email" class="form-control @error('email') is-invalid @enderror" id="inputEmail" name="email" value="{{ old('email') }}" placeholder="Ejemplo@correo.com" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="form-group w-75 mb-2">
                            <label for="inputPassword">Contraseña</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror" id="inputPassword" name="password" placeholder="Ingrese su contraseña" required>
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="d-flex py-2 mt-2 flex-column justify-content-center align-items-center">
                        <button type="submit" class="btn btn-outline-dark mb-xl-0 text-nowrap">
                            Crear Cuenta
                        </button>
                    </div>
                </form>
                <div class="d-flex flex-column justify-content-center align-items-center">
                    <p class="mb-0 py-2">Ya tienes cuenta?</p>
                    <a class="btn btn-outline-dark mb-2 mb-xl-0 text-nowrap" href="{{ route('login') }}">
                        Iniciar Sesion
                    </a>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white py-3 mt-auto">
        <div class="container px-4 px-lg-5">
            <div class="row gy-4">
                <div class="col-12 col-md-4">
                    <h5 class="fw-bolder">Sport Center</h5>
                    <p class="text-white-50 mb-0">Ropa y calzado deportivo para Fútbol, Running, Basketball y Gimnasio.</p>
                </div>
                <div class="col-6 col-md-4">
                    <h6 class="fw-bolder">Nuestras sedes</h6>
                    <p class="text-white-50 mb-1">Tegucigalpa, Boulevard Morazán</p>
                    <p class="text-white-50 mb-0">San Pedro Sula, Zona comercial</p>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="m-0 text-center text-white-50 small">&copy; 2026 Sport Center | ISC-305 Programación Web | UNAH</p>
        </div>
    </footer>

</body>
</html>