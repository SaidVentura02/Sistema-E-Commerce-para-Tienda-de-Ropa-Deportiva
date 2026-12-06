@extends('layouts.admin')

@section('title', 'Panel de operaciones')

@section('content')

    <div class="page-intro">
        <div class="eyebrow">
            <span class="eyebrow-bar"></span>CENTRO DE OPERACIONES
        </div>
        <h1>Panel de <span>operaciones.</span></h1>
        <p>Bienvenido, {{ Auth::user()->name }}.</p>
    </div>

    <section class="panel-card mb-4">
        <div class="section-heading">
            <div class="section-kicker">SPORT CENTER</div>
            <h2>Panel del operador</h2>
        </div>

        <div class="d-flex align-items-center gap-3">
            <span class="stat-icon"><i class="bi bi-person-badge"></i></span>
            <div>
                <strong>Perfil de operador</strong>
                <p class="section-description mb-0">Los módulos de operaciones estarán disponibles en otro commit ;D</p>
            </div>
        </div>
    </section>
@endsection