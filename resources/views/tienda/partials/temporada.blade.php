<section class="container-fluid px-3 px-xl-5 py-4 border-top sc-font">
    <h2 class="h3 text-uppercase fw-bold">Compra por disciplina</h2>
    <div class="d-flex flex-wrap gap-2 my-3">@foreach(['Fútbol','Running','Basketball','Gimnasio'] as $disciplina)<a class="btn btn-outline-dark rounded-0" href="{{ route('catalogo.index',['disciplina'=>$disciplina]) }}">{{ $disciplina }}</a>@endforeach</div>
    <h2 class="h3 fw-bold text-uppercase border-bottom border-dark pb-2 mt-4">Ropa de temporada</h2>
    <div class="row row-cols-2 row-cols-md-4 g-3 mt-1">@forelse($temporada as $p)<div class="col"><a class="text-decoration-none text-dark d-block" href="{{ route('productos.show',$p->id) }}"><div class="bg-light"><img class="w-100" src="{{ $p->url_miniatura ?? asset('img/productos/no-disponible.jpg') }}" alt="{{ $p->nombre }}" loading="lazy" decoding="async" style="height:220px;object-fit:contain"></div><strong class="d-block mt-2">{{ $p->nombre }}</strong><span>L {{ number_format($p->precio_oferta ?? $p->precio,2) }}</span></a></div>@empty<div class="col-12"><p class="text-muted py-3">Próximamente nuevas prendas de temporada.</p></div>@endforelse</div>
</section>
