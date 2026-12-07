@auth
    @if(auth()->user()->role?->nombre === 'Cliente')
        <button type="button" id="apartar-producto" class="btn btn-outline-dark rounded-0 w-100 mb-2" data-url="{{ route('apartados.store') }}" data-destino="{{ route('apartados.index') }}" data-csrf="{{ csrf_token() }}">Apartar por 48 horas</button>
        <p id="alerta-apartado" class="small text-muted" aria-live="polite"></p>
    @endif
@else
    <a class="btn btn-outline-dark rounded-0 w-100 mb-2" href="{{ route('login') }}">Inicia sesión para apartar</a>
@endauth
