(function () {
    // 1. Contador de filtros activos en el panel lateral
    const form = document.getElementById('formFiltros');
    const badge = document.getElementById('contadorFiltros');

    if (form && badge) {
        const contarFiltros = () => {
            let total = 0;
            ['q', 'genero', 'marca', 'categoria', 'disciplina', 'talla_id', 'precio_min', 'precio_max'].forEach((id) => {
                const el = document.getElementById(id);
                if (el && el.value.trim() !== '') {
                    total++;
                }
            });

            if (document.getElementById('ofertas')?.checked) {
                total++;
            }

            badge.textContent = total;
            badge.classList.toggle('d-none', total === 0);
        };

        form.addEventListener('input', contarFiltros);
        form.addEventListener('change', contarFiltros);
        document.getElementById('btnLimpiar')?.addEventListener('click', () => setTimeout(contarFiltros, 0));
        document.addEventListener('DOMContentLoaded', () => setTimeout(contarFiltros, 300));
        setTimeout(contarFiltros, 300);
    }

    // 2. Abrir producto al hacer clic en cualquier zona de la tarjeta
    const grid = document.getElementById('gridProductos');
    if (grid) {
        grid.addEventListener('click', (e) => {
            const card = e.target.closest('.card');
            if (!card || !grid.contains(card)) return;

            if (e.target.closest('a, button, input, select, label')) return;

            const link = card.querySelector('a[href]');
            if (!link || !link.href) return;

            if (e.ctrlKey || e.metaKey || e.shiftKey) {
                window.open(link.href, '_blank', 'noopener');
            } else {
                window.location.href = link.href;
            }
        });
    }
})();