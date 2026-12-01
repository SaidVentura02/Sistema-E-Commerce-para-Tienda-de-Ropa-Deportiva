<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Inicio de sesion') | SPORT CENTER </title>
    <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon.ico') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('assets/css/styles.css') }}" rel="stylesheet">
</head>
<body class="bg-light">

    <div class="bg-dark text-white text-center py-2 small">
        Envíos a todo Honduras | Nueva temporada ya disponible
    </div>
    <div class="text-center fw-bold shadow-sm fs-1">
        <a class="navbar-brand fw-bolder" href="{{ route('inicio') }}">SPORT CENTER</a>
    </div>

    <div class="container py-1 d-flex flex-column justify-content-center align-items-center min-vh-100">
        <div class="card shadow-lg">
            <div class="card-header bg-dark text-white">
                Sistema de autentificación de SPORT CENTER
            </div>
            <div class="card-body">
                <h2>Ingrese las credenciales para iniciar sesion</h2>

                @if (session('success')) 
                    <div class="alert alert-success alert-dismissible fade show py-2 text-center" role="alert"> 
                        {{ session('success') }} 
                    </div> 
                @endif 

                <form class="py-3" action="{{ route('login.post') }}" method="POST">
                    <div class="form">
                        <div class="form-group w-75">
                            <label for="inputEmail">Correo Electronico</label>
                            <input type="email" class="form-control" id="inputEmail" name="email" placeholder="Ejemplo@correo.com">
                        </div>
                        <div class="form-group w-75">
                            <label for="inputPassword">Contraseña</label>
                            <input type="password" class="form-control" id="inputPassword" name="password" placeholder="Ingrese su contraseña">
                        </div>
                    </div>
                    <div class="d-flex py-2 mt-2 flex-column justify-content-center align-items-center">
                        <button type="submit" class="btn btn-outline-dark mb-xl-0 text-nowrap">
                            Iniciar Sesion
                        </button>
                    </div>
                </form>
                <div class="d-flex flex-column justify-content-center align-items-center">
                    <p class="mb-0">Registrate ahora!</p>
                    <a class="btn btn-outline-dark mb-2 mb-xl-0 text-nowrap" href="{{ route('register') }}">
                        Crear Cuenta
                    </a>
                </div>

                @error('email')
                    <div class="alert alert-danger alert-dismissible fade show mt-3 text-center" role="alert"> 
                        <i class="fas fa-exclamation-circle me-1"></i>{{ $message }}  
                    </div> 
                @enderror 

            </div>
        </div>
    </div>

    <footer class="bg-dark text-white py-3 mt-auto">
        <div class="container px-4 px-lg-5">
            <div class="row gy-4">
                <div class="col-12 col-md-4">
                    <h5 class="fw-bolder">SPORT CENTER</h5>
                    <p class="text-white-50 mb-0">Ropa y calzado deportivo para Fútbol, Running, Basketball y Gimnasio.</p>
                </div>
                <div class="col-6 col-md-4">
                    <h6 class="fw-bolder">Nuestras sedes</h6>
                    <p class="text-white-50 mb-1">Tegucigalpa, Boulevard Morazán</p>
                    <p class="text-white-50 mb-0">San Pedro Sula, Zona comercial</p>
                </div>
            </div>
            <hr class="border-secondary my-4">
            <p class="m-0 text-center text-white-50 small">&copy; 2026 SPORT CENTER | ISC-305 Programación Web | UNAH</p>
        </div>
    </footer>

</body>
</html>