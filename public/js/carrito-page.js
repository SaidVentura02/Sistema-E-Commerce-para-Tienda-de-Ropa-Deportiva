document.addEventListener('DOMContentLoaded', () => {
    const app = document.getElementById('appCarritoPage');
    if (!app) return;

    const $ = id => document.getElementById(id);
    const csrf = app.dataset.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '';
    const urlActualizar = app.dataset.urlActualizar || '/carrito/actualizar';
    const urlVaciar = app.dataset.urlVaciar || '/carrito/vaciar';
    const moneda = valor => 'L ' + Number(valor || 0).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
    let procesando = false;

    function texto(id, valor) {
        if ($(id)) $(id).textContent = valor;
    }

    function aviso(mensaje, tipo = 'danger') {
        let alerta = $('cart-alerta');

        if (!alerta) {
            alerta = document.createElement('div');
            alerta.id = 'cart-alerta';
            alerta.setAttribute('role', 'alert');
            app.prepend(alerta);
        }

        alerta.className = `alert alert-${tipo} rounded-0`;
        alerta.textContent = mensaje;
        alerta.scrollIntoView({behavior: 'smooth', block: 'center'});
    }

    async function solicitar(url, metodo, datos = null) {
        const opciones = {method: metodo, headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf}};

        if (datos !== null) opciones.body = JSON.stringify(datos);

        const respuesta = await fetch(url, opciones);
        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.ok) throw new Error(resultado.mensaje || resultado.message || 'No se pudo actualizar el carrito.');

        return resultado;
    }

    function actualizarVista(data) {
        const items = Array.isArray(data.carrito) ? data.carrito : Object.values(data.carrito || {});
        const resumen = data.resumen;

        texto('cart-total-unidades', resumen.unidades);
        texto('cart-total-superior', moneda(resumen.total));
        texto('item-label', resumen.unidades);
        texto('cart-resumen-unidades', resumen.unidades);
        texto('cart-resumen-subtotal', moneda(resumen.subtotal));
        texto('cart-resumen-isv', moneda(resumen.isv));
        texto('cart-resumen-total', moneda(resumen.total));

        document.querySelectorAll('#cart-list [data-variante]').forEach(fila => {
            const item = items.find(i => String(i.variante_id) === fila.dataset.variante);

            if (!item) {
                fila.remove();
                return;
            }

            fila.querySelector('output').textContent = item.cantidad;
            fila.querySelector('.minus').dataset.qty = Number(item.cantidad) - 1;
            fila.querySelector('.plus').dataset.qty = Number(item.cantidad) + 1;

            const total = fila.querySelector('.cart-item-total');
            const original = fila.querySelector('.cart-item-original');

            if (total) total.textContent = moneda(Number(item.precio) * item.cantidad);
            if (original) original.textContent = moneda(Number(item.precio_original) * item.cantidad);
        });

        if (typeof window.sincronizarCarritoUI === 'function') {
            window.sincronizarCarritoUI(items, resumen);
        } else if (typeof window.sincronizarCarritoOffcanvas === 'function') {
            window.sincronizarCarritoOffcanvas({carrito: items, resumen}, false);
        }
        window.actualizarContadorCarrito?.(resumen.unidades);

        if (items.length === 0) location.reload();
    }

    async function ejecutar(url, metodo, datos = null) {
        if (procesando) return;
        procesando = true;
        $('cart-alerta')?.remove();

        const botones = [...app.querySelectorAll('.minus, .plus, .remove-item, #clear-cart')].filter(b => !b.disabled);
        botones.forEach(b => b.disabled = true);

        try {
            actualizarVista(await solicitar(url, metodo, datos));
        } catch (error) {
            aviso(error.message);
        } finally {
            procesando = false;
            botones.forEach(b => b.disabled = false);
        }
    }

    app.addEventListener('click', evento => {
        const cantidad = evento.target.closest('button.minus, button.plus');
        const eliminar = evento.target.closest('button.remove-item');
        const vaciar = evento.target.closest('#clear-cart');

        if (cantidad) {
            const id = cantidad.dataset.id, qty = Number(cantidad.dataset.qty);

            if (qty <= 0) ejecutar(`/carrito/eliminar/${id}`, 'DELETE');
            else ejecutar(urlActualizar, 'PATCH', {variante_id: id, cantidad: qty});
        } else if (eliminar) {
            ejecutar(`/carrito/eliminar/${eliminar.dataset.id}`, 'DELETE');
        } else if (vaciar) {
            ejecutar(urlVaciar, 'DELETE');
        }
    });

    document.addEventListener('carrito:actualizado', evento => actualizarVista(evento.detail));
});