(() => {
    function mostrarTiempos() {
        document.querySelectorAll('[data-expira]').forEach(el => {
            const segundos = Math.max(0, Math.floor(Number(el.dataset.expira) - Date.now() / 1000));
            const horas = Math.floor(segundos / 3600);
            const minutos = Math.floor(segundos % 3600 / 60);
            const resto = segundos % 60;
            el.textContent = segundos > 0 ? `${horas} h ${minutos} min ${resto} s` : 'Reserva vencida';
        });
    }
    mostrarTiempos();
    if (document.querySelector('[data-expira]')) setInterval(mostrarTiempos, 1000);
    const boton = document.getElementById('apartar-producto');
    if (!boton) return;
    const variante = document.getElementById('varianteid');
    const cantidad = document.getElementById('cantidad');
    const alerta = document.getElementById('alerta-apartado');
    boton.addEventListener('click', async () => {
        if (!variante?.value || !(Number(cantidad?.value) >= 1)) {
            alerta.textContent = 'Selecciona una talla, color y cantidad disponibles.';
            return;
        }
        boton.disabled = true;
        alerta.textContent = 'Verificando disponibilidad…';
        try {
            const respuesta = await fetch(boton.dataset.url, {
                method: 'POST', headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': boton.dataset.csrf},
                body: JSON.stringify({variante_id: Number(variante.value), cantidad: Number(cantidad.value)})
            });
            const datos = await respuesta.json();
            if (!respuesta.ok || !datos.ok) throw new Error(datos.errors ? Object.values(datos.errors).flat()[0] : (datos.message || 'No se pudo apartar.'));
            window.location.assign(boton.dataset.destino);
        } catch (error) {
            alerta.textContent = error.message || 'No se pudo apartar el producto.';
        } finally { boton.disabled = false; }
    });
})();
