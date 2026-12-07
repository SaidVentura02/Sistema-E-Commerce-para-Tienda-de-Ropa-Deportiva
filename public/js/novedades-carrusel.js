(() => {
    const fila = document.querySelector('#novedades .sc-home-grid');
    if (!fila || fila.children.length < 2) return;
    fila.classList.add('sc-carrusel-novedades');
    fila.setAttribute('aria-label','Carrusel de novedades');
    fila.tabIndex = 0;
    const controles = document.createElement('div');
    controles.className = 'd-flex justify-content-end gap-2 mb-3';
    for (const [texto, dir] of [['Anterior',-1],['Siguiente',1]]) {
        const boton = document.createElement('button');
        boton.type = 'button'; boton.className = 'btn btn-outline-dark rounded-0 btn-sm'; boton.textContent = texto;
        boton.addEventListener('click', () => fila.scrollBy({left: dir * fila.clientWidth, behavior:'smooth'}));
        controles.append(boton);
    }
    fila.before(controles);
})();
