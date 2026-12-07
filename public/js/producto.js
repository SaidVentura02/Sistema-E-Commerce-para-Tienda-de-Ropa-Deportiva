
document.addEventListener('DOMContentLoaded', function () {

    const tallas = document.querySelectorAll('input[name="talla"]');
    const colores = document.querySelectorAll('input[name="color"]');
    const informacionstock = document.getElementById('informacionstock');
    const cantidad = document.getElementById('cantidad');
    const restarcantidad = document.getElementById('restarcantidad');
    const sumarcantidad = document.getElementById('sumarcantidad');
    const varianteid = document.getElementById('varianteid');
    const ruta = informacionstock.dataset.ruta;
    let solicitud = 0;
    let stockdisponible = 0;

    function actualizarBotones() {
        restarcantidad.disabled =
            stockdisponible == 0 || Number(cantidad.value) <= 1;
        sumarcantidad.disabled =
            stockdisponible == 0 ||
            Number(cantidad.value) >= stockdisponible;
    }

    function reiniciarCantidad() {

        stockdisponible = 0;
        cantidad.value = 0;
        cantidad.min = 0;
        cantidad.max = 0;
        varianteid.value = '';

        actualizarBotones();
    }

    function consultarStock() {

        const talla = document.querySelector('input[name="talla"]:checked');
        const color = document.querySelector('input[name="color"]:checked');
        if (!talla || !color) {return;}

        const actual = ++solicitud;
        reiniciarCantidad();

        informacionstock.className = 'alert alert-secondary';
        informacionstock.textContent = 'Consultando disponibilidad...';

        fetch(ruta + '?talla_id=' + talla.value + '&color_id=' + color.value, {
            headers: {
                'Accept': 'application/json'
            }
        })
        .then(function (respuesta) {

            if (!respuesta.ok) {
                throw new Error('Error al consultar el stock');
            }
            return respuesta.json();
        })
        .then(function (datos) {
            if (actual !== solicitud) {
                return;
            }
            if (!datos.existe) {

                informacionstock.className = 'alert alert-danger';
                informacionstock.textContent = datos.mensaje;
            } else if (datos.stock == 0) {
                informacionstock.className = 'alert alert-danger';
                informacionstock.textContent = 'Producto agotado.';
            } else if (datos.stock <= 3) {
                informacionstock.className = 'alert alert-warning';
                informacionstock.textContent ='¡Solo quedan ' + datos.stock + ' unidades!';
            } else {
                informacionstock.className = 'alert alert-success';
                informacionstock.textContent ='Disponible: ' + datos.stock + ' unidades.';
            }

            if (datos.existe && datos.stock > 0) {
                stockdisponible = Number(datos.stock);
                cantidad.value = 1;
                cantidad.min = 1;
                cantidad.max = stockdisponible;
                varianteid.value = datos.variante_id;
            }
            actualizarBotones();
        })
        .catch(function () {
            if (actual !== solicitud) {
                return;
            }
            reiniciarCantidad();
            informacionstock.className = 'alert alert-danger';
            informacionstock.textContent ='No se pudo consultar el stock. Intenta nuevamente.';
        });
    }

    tallas.forEach(function (talla) {
        talla.addEventListener('change', consultarStock);
    });
    colores.forEach(function (color) {
        color.addEventListener('change', consultarStock);
    });

    sumarcantidad.addEventListener('click', function () {
        if (Number(cantidad.value) < stockdisponible) {
            cantidad.value = Number(cantidad.value) + 1;
        }
        actualizarBotones();
    });

    restarcantidad.addEventListener('click', function () {
        if (Number(cantidad.value) > 1) {
            cantidad.value = Number(cantidad.value) - 1;
        }
        actualizarBotones();
    });

});