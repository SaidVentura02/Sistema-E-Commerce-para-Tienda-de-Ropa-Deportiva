<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <title>Demo 3D | Tienda deportiva</title>
        <meta name="description" content="Prototipo Three.js: tenis interactivo con despiece de componentes.">
        <link rel="stylesheet" href="{{ asset('css/home.css') }}">
        <script type="importmap">{"imports":{"three":"https://cdn.jsdelivr.net/npm/three@0.168.0/build/three.module.js","three/addons/":"https://cdn.jsdelivr.net/npm/three@0.168.0/examples/jsm/"}}</script>
        <script type="module" src="{{ asset('js/home.js') }}"></script>
    </head>
    <body>
        <header class="shell header">
            <a class="brand" href="#inicio">
                <span class="brand-mark">↗</span>
                <span>TIENDA DEPORTIVA<small>PERFORMANCE STUDIO</small></span>
            </a>
            <nav class="nav" aria-label="Navegación principal">
                <a href="#inicio">Inicio</a><a href="#explorador">Explorador 3D</a>
                <a href="#categorias">Disciplinas</a>
            </nav>
            <div class="nav-tools">
                <span class="nav-tag">
                    <span id="etiquetaTecnica">MODELO GLB · THREE.JS</span>
                </span>
                <button class="cart-button" type="button" id="abrirCarrito">◫ Carrito<span aria-hidden="true">(0)</span></button>
            </div></header>
        <main id="inicio">
            <section class="shell hero" id="explorador">
                <div class="hero-copy">
                    <div class="eyebrow">EXPLORA EL RENDIMIENTO · EN 3D</div>
                    <h1>DESCUBRE<br><span>CADA CAPA.</span></h1>
                    <p>Una forma distinta de conocer el producto: gira el modelo, separa sus componentes y explora su diseño desde cualquier ángulo.</p>
                    <button type="button" class="primary-btn" id="btnDespiece" aria-pressed="false">Separar componentes <span aria-hidden="true">↗</span></button>
                    <p style="font-size:11px;margin-top:19px;color:#879ab2"><span id="origenModelo">Cargando modelo 3D... </span></p>
                </div>
                <div class="view-wrap">
                    <div class="viewer" id="visorTenis">
                        <div class="viewer-status" id="mensajeVisor">Cargando escena 3D…</div>
                    </div>
                    <div class="badge-3d">● THREE.JS LIVE</div>
                    <div class="orbit-label">↔ Arrastra para girar · Rueda para acercar</div>
                </div>
                <aside class="right-panel">
                    <div class="panel-kicker">LABORATORIO 3D / 01</div>
                    <h2 id="tituloParte">Explora cada capa</h2>
                    <p class="panel-text" id="descripcionParte">Gira el modelo y activa el despiece para conocer los componentes del calzado. <span id="advertenciaCapas">Las separaciones se representan de forma visual.</span></p>
                    <div class="part-buttons">
                        <button type="button" class="part-button active" data-parte="todo" aria-pressed="true">Modelo completo <span>↗</span></button>
                        <button type="button" class="part-button" data-parte="suela" aria-pressed="false">01 · Suela exterior <span>↗</span></button>
                        <button type="button" class="part-button" data-parte="media" aria-pressed="false">02 · Entresuela <span>↗</span></button>
                        <button type="button" class="part-button" data-parte="corte" aria-pressed="false">03 · Corte superior <span>↗</span></button>
                        <button type="button" class="part-button" data-parte="cordones" aria-pressed="false">04 · Cordones <span>↗</span></button>
                    </div>
                    <div class="controls">
                        <button type="button" class="control-btn" id="btnGiro" aria-pressed="true">Pausar rotación</button>
                        <button type="button" class="control-btn" id="btnReiniciar">Restablecer</button>
                    </div>
                </aside>
            </section>
            <div class="featurebar">
                <div class="shell features">
                    <div class="feature">
                        <div class="feature-icon">◉</div>
                        <div><strong>Exploración 360°</strong><small>Mouse y pantalla táctil</small></div>
                    </div>
                    <div class="feature">
                        <div class="feature-icon">▤</div>
                        <div><strong>Despiece interactivo</strong><small>Capas de demostración</small></div>
                    </div>
                    <div class="feature">
                        <div class="feature-icon">◈</div>
                        <div><strong>Diseño responsivo</strong><small>Escritorio, tablet y móvil</small></div>
                    </div>
                </div>
            </div>
            <section id="categorias" class="shell next-section">
                <div class="next-head">
                    <div>
                        <div class="eyebrow">PARA CADA DISCIPLINA</div>
                        <h2>Encuentra tu siguiente meta.</h2>
                    </div>
                    <p>Secciones ilustrativas para la futura landing del equipo.</p>
                </div>
                <div class="cards">
                    <article class="card">
                        <span>01 / DISCIPLINA</span>
                        <div>
                            <strong>RUNNING</strong>
                            <p>Movimiento, velocidad y resistencia.</p>
                        </div>
                    </article>
                    <article class="card">
                        <span>02 / DISCIPLINA</span>
                        <div>
                            <strong>ENTRENAMIENTO</strong>
                            <p>Equipamiento para cada sesión.</p>
                        </div>
                    </article>
                    <article class="card">
                        <span>03 / DISCIPLINA</span>
                        <div>
                            <strong>BASKETBALL</strong>
                            <p>Rendimiento dentro y fuera de la cancha.</p>
                        </div>
                    </article>
                </div>
            </section>
        </main>
        <footer class="footer">
            <div class="shell">Sistema E-Commerce para Tienda de Ropa Deportiva · Prototipo visual académico · Sin conexión a MySQL</div>
        </footer>
        <div class="modal-cart" id="carritoDemo" aria-hidden="true">
            <aside class="cart-panel" role="dialog" aria-modal="true" aria-label="Carrito de demostración">
                <button type="button" class="cart-close" id="cerrarCarrito">Cerrar ✕</button>
                <h2>Tu carrito</h2>
                <div class="demo-note">El carrito real se integrará en una etapa posterior. Esta landing solo prueba la interacción visual de Three.js.</div>
                <div class="cart-line">No hay productos añadidos.</div>
                <p class="cart-muted">La conexión con el Offcanvas existente se realizará sin sustituirlo.</p>
            </aside>
        </div>
    </body>
</html>
