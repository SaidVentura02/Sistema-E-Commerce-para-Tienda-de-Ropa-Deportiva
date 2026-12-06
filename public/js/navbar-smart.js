(function () {
    document.addEventListener('DOMContentLoaded', () => {
        const header =
            document.querySelector('[data-smart-header]') ||
            document.querySelector('header.sc-header, header.navbar, header, nav.navbar');

        if (!header) return;

        header.classList.add('sc-smart-header');
        document.body.classList.add('sc-has-fixed-header');

        const actualizarAltura = () => {
            const alto = Math.ceil(header.getBoundingClientRect().height) || 96;
            document.documentElement.style.setProperty('--sc-header-height', `${alto}px`);
        };

        actualizarAltura();
        window.addEventListener('resize', actualizarAltura);

        let ultimoScrollY = window.scrollY || window.pageYOffset || 0;
        let ocultadoPorScroll = false;
        let mouseEnZonaSuperior = false;
        const umbralOcultar = 120;
        const deltaMinimo = 8;
        const zonaSuperiorPx = 70;

        const mostrarMenu = (conSombra = true) => {
            header.classList.remove('is-hidden');
            header.classList.toggle('is-revealed', conSombra && window.scrollY > 20);
        };

        const ocultarMenu = () => {
            if (header.contains(document.activeElement) && document.activeElement !== document.body) {
                return;
            }
            if (header.querySelector('.show, .dropdown-menu.show, .offcanvas.show')) {
                return;
            }
            header.classList.add('is-hidden');
            header.classList.remove('is-revealed');
            ocultadoPorScroll = true;
        };

        window.addEventListener(
            'scroll',
            () => {
                const actualY = window.scrollY || window.pageYOffset || 0;
                const diferencia = actualY - ultimoScrollY;

                if (actualY <= 20) {
                    ocultadoPorScroll = false;
                    mostrarMenu(false);
                    ultimoScrollY = actualY;
                    return;
                }

                if (Math.abs(diferencia) < deltaMinimo) {
                    return;
                }

                if (diferencia > 0 && actualY > umbralOcultar && !mouseEnZonaSuperior) {
                    ocultarMenu();
                } else if (diferencia < 0) {
                    ocultadoPorScroll = false;
                    mostrarMenu(true);
                }

                ultimoScrollY = actualY;
            },
            { passive: true }
        );

        document.addEventListener('mousemove', (e) => {
            const cercaDeArriba = e.clientY <= zonaSuperiorPx;

            if (cercaDeArriba && !mouseEnZonaSuperior) {
                mouseEnZonaSuperior = true;
                mostrarMenu(true);
            } else if (!cercaDeArriba && mouseEnZonaSuperior) {
                mouseEnZonaSuperior = false;
                if (ocultadoPorScroll && window.scrollY > umbralOcultar) {
                    ocultarMenu();
                }
            }
        });
    });
})();