
document.addEventListener('DOMContentLoaded', function () {

    const tallas = document.querySelectorAll('input[name="talla"]');
    const colores = document.querySelectorAll('input[name="color"]');
    const informacionstock = document.getElementById('informacionstock');
    const ruta = informacionstock.dataset.ruta;
    let solicitud = 0;

    function consultarStock() {

        const talla = document.querySelector('input[name="talla"]:checked');
        const color = document.querySelector('input[name="color"]:checked');

        if (!talla || !color) {
            return;
        }
        const actual = ++solicitud;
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

        })
        .catch(function () {
            if (actual !== solicitud) {
                return;
            }
            informacionstock.className = 'alert alert-danger';
            informacionstock.textContent = 'No se pudo consultar el stock. Intenta nuevamente.';
        });
    }
    tallas.forEach(function (talla) {
        talla.addEventListener('change', consultarStock);
    });
    colores.forEach(function (color) {
        color.addEventListener('change', consultarStock);
    });

});
