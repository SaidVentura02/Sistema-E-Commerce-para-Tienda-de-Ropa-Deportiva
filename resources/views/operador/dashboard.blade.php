<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Panel de Operaciones | Sport Center</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <link href="{{ asset('css/admin.css') }}"
          rel="stylesheet">
</head>

<body class="admin-body">

    <main class="container py-5">

        <div class="page-intro mb-4">

            <div class="eyebrow">
                SPORT CENTER
            </div>

            <h1>Panel de <span>operaciones.</span></h1>

            <p>Bienvenido, {{ Auth::user()->name }}.</p>

        </div>

        <article class="stat-card mb-4">

            <h5>
                <i class="bi bi-person-badge"></i>
                Perfil de operador
            </h5>

            <p class="mb-0">
                Los módulos de operaciones estarán disponibles
                próximamente.
            </p>

        </article>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit"
                    class="btn btn-danger rounded-pill">

                <i class="bi bi-box-arrow-right me-2"></i>
                Cerrar sesión

            </button>
        </form>

    </main>

</body>
</html>