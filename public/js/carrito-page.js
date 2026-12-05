document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appCarritoPage');
    if (!app) return;

    const csrf = app.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const urlActualizar = app.dataset.urlActualizar || '/carrito/actualizar';
    const urlVaciar = app.dataset.urlVaciar || '/carrito/vaciar';

    const headersJson = {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json'
    };

    const headersDelete = {
        'X-CSRF-TOKEN': csrf,
        'Accept': 'application/json'
    };

    document.querySelectorAll('.minus, .plus').forEach(btn => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            const qty = parseInt(btn.dataset.qty, 10);

            if (qty <= 0) {
                await fetch(`/carrito/eliminar/${id}`, { method: 'DELETE', headers: headersDelete });
                location.reload();
                return;
            }

            const resp = await fetch(urlActualizar, {
                method: 'PATCH',
                headers: headersJson,
                body: JSON.stringify({ variante_id: id, cantidad: qty })
            });

            const data = await resp.json();
            if (!resp.ok || !data.ok) {
                alert(data.mensaje || 'No se pudo actualizar la cantidad.');
                return;
            }
            location.reload();
        });
    });

    document.querySelectorAll('.remove-item').forEach(btn => {
        btn.addEventListener('click', async () => {
            await fetch(`/carrito/eliminar/${btn.dataset.id}`, { method: 'DELETE', headers: headersDelete });
            location.reload();
        });
    });

    document.getElementById('clear-cart')?.addEventListener('click', async () => {
        await fetch(urlVaciar, { method: 'DELETE', headers: headersDelete });
        location.reload();
    });
});