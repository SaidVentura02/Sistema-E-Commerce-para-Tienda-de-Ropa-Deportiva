@php
    $tipos = $tallas->pluck('tipo')->unique();
    $tieneRopa = $tipos->contains('Ropa');
    $tieneCalzado = $tipos->contains('Calzado');
    $tablasRopa = [
        'Hombre' => [
            ['S', '89–95', '74–81', '89–95'],
            ['M', '95–104', '81–89', '95–104'],
            ['L', '104–112', '89–97', '104–112'],
            ['XL', '112–123', '97–109', '112–119'],
        ],
        'Mujer' => [
            ['S', '83–90', '66–74', '90–98'],
            ['M', '90–97', '74–80', '98–104'],
            ['L', '97–104', '80–88', '104–112'],
            ['XL', '104–113', '88–98', '112–119'],
        ],
    ];
    $fuentesRopa = [
        'Hombre' => 'https://www.nike.com/size-fit/mens_tops_alpha',
        'Mujer' => 'https://www.nike.com/size-fit/womens-tops-alpha',
    ];
    $medidasCalzado = [
        '36' => '22.1', '38' => '23.3', '39' => '24.1',
        '40' => '24.6', '41' => '25.4', '42' => '25.9',
        '43' => '26.7', '44' => '27.1', '45' => '27.9', '46' => '28.7',
    ];
    $generosGuia = in_array($producto->genero, ['Hombre', 'Mujer'], true)
        ? [$producto->genero] : ['Hombre', 'Mujer'];
@endphp
<div class="modal fade" id="modalGuiaTallas" tabindex="-1" aria-labelledby="tituloGuiaTallas" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-0">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="tituloGuiaTallas">Guía de medidas</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p class="fw-bold mb-1">{{ $producto->nombre }}</p>
                <p class="small">Tallas registradas: {{ $tallas->pluck('nombre')->unique()->implode(', ') }}. Consulta el stock seleccionando talla y color.</p>
                <div class="alert alert-light border rounded-0 small">
                    Las tablas numéricas son referencias generales Nike, convertidas a centímetros y redondeadas. No son medidas verificadas de este artículo. Confirma la guía de la marca, el corte y la etiqueta antes de comprar.
                </div>

                @if ($tieneRopa)
                    @foreach ($generosGuia as $generoGuia)
                        <h3 class="fs-6 fw-bold mt-3">Ropa adulta: {{ $generoGuia }}</h3>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle text-center">
                                <caption>Medidas del cuerpo en cm, no dimensiones de la prenda.</caption>
                                <thead class="table-light">
                                    <tr><th scope="col">Talla</th><th scope="col">{{ $generoGuia === 'Mujer' ? 'Busto' : 'Pecho' }}</th><th scope="col">Cintura</th><th scope="col">Cadera</th></tr>
                                </thead>
                                <tbody>
                                    @foreach ($tablasRopa[$generoGuia] as $fila)
                                        <tr><th scope="row">{{ $fila[0] }}</th><td>{{ $fila[1] }}</td><td>{{ $fila[2] }}</td><td>{{ $fila[3] }}</td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <p class="small"><a href="{{ $fuentesRopa[$generoGuia] }}" target="_blank" rel="noopener noreferrer">Fuente: guía Nike de prendas superiores</a>.</p>
                    @endforeach
                    <h3 class="fs-6 fw-bold">Cómo medirte</h3>
                    <p class="small">Rodea pecho o busto, cintura y cadera con una cinta métrica horizontal, sin apretar. Para pantalones y shorts, confirma especialmente cintura y cadera con la tabla del fabricante. Si tu talla no aparece en esta referencia, consulta la etiqueta o al vendedor.</p>
                @endif

                @if ($tieneCalzado)
                    <h3 class="fs-6 fw-bold mt-3">Calzado: referencia Nike para tallas EU</h3>
                    <p class="small">Usa esta tabla únicamente si la talla de la etiqueta corresponde al sistema europeo.</p>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered text-center">
                            <thead class="table-light"><tr><th scope="col">Talla EU</th><th scope="col">Longitud del pie (cm)</th></tr></thead>
                            <tbody>
                                @foreach ($tallas->where('tipo', 'Calzado')->pluck('nombre')->unique() as $nombreTalla)
                                    <tr><th scope="row">{{ $nombreTalla }}</th><td>{{ $medidasCalzado[$nombreTalla] ?? 'Consultar fabricante' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <p class="small">Mide ambos pies desde el talón hasta el dedo más largo y compara la medida mayor. La longitud del pie puede diferir del valor CM que aparece en la caja.</p>
                    <p class="small"><a href="https://www.nike.com/gb/size-fit/MENS-footwear" target="_blank" rel="noopener noreferrer">Fuente: guía Nike de calzado</a>.</p>
                @endif

                @if ($tipos->contains('Accesorios') || (!$tieneRopa && !$tieneCalzado))
                    <h3 class="fs-6 fw-bold mt-3">Accesorios: medidas que debes comprobar</h3>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered small">
                            <thead class="table-light"><tr><th scope="col">Artículo</th><th scope="col">Medida de referencia</th></tr></thead>
                            <tbody>
                                <tr><th scope="row">Gorras</th><td>Contorno de cabeza</td></tr>
                                <tr><th scope="row">Guantes</th><td>Contorno de palma y largo de mano</td></tr>
                                <tr><th scope="row">Medias</th><td>Longitud del pie</td></tr>
                                <tr><th scope="row">Protecciones</th><td>Contorno de la zona indicada por el fabricante</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="small">No disponemos de equivalencias numéricas verificadas para estos accesorios. Consulta la ficha o la etiqueta del fabricante.</p>
                @endif
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-dark rounded-0" data-bs-dismiss="modal">Volver al producto</button></div>
        </div>
    </div>
</div>
