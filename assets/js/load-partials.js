/**
 * Carga los partials HTML y los inserta en el DOM.
 * Así el index.html se queda limpio y modular.
 */
(function loadPartials() {
    const partials = [
        { id: 'cookie-banner',              file: '/views/partials/cookie-banner.html' },
        { id: 'header',                     file: '/views/partials/header.html' },
        { id: 'section-home',               file: '/views/sections/home.html' },
        { id: 'section-about',              file: '/views/sections/about.html' },
        { id: 'section-service',            file: '/views/sections/service.html' },
        { id: 'section-experience',         file: '/views/sections/experience.html' },
        { id: 'section-video',              file: '/views/sections/video.html' },
        { id: 'section-sponsors',           file: '/views/partials/sponsors.html' },
        { id: 'section-hero',               file: '/views/partials/page-hero.html' },
        { id: 'section-nosotros-about',     file: '/views/sections/nosotros/about.html' },
        { id: 'section-nosotros-steps',     file: '/views/sections/nosotros/steps.html' },
        { id: 'section-nosotros-question',  file: '/views/sections/nosotros/question.html' },
        { id: 'section-servicio-place',     file: '/views/sections/servicios/place.html' },
        { id: 'section-marcas-brand',       file: '/views/sections/marcas/brand.html' },
        { id: 'footer',                     file: '/views/partials/footer.html' },
        { id: 'scroll-up',                  file: '/views/partials/scroll-up.html' },
        { id: 'whatsapp',                   file: '/views/partials/whatsapp.html' },
    ];

    // Carga síncrona a propósito: el HTML debe existir ANTES de que corran
    // los <script> que vienen después en la página (main.min.js, etc.)
    const loadInto = (container, file) => {
        try {
            const request = new XMLHttpRequest();
            request.open('GET', file, false);
            // Revalida con el servidor en cada carga: evita que el navegador use un partial viejo guardado
            request.setRequestHeader('Cache-Control', 'no-cache');
            request.send();
            if (request.status !== 200) throw new Error(`No se pudo cargar ${file}`);

            // Rellena los {{marcadores}} con los data-* del contenedor (data-title -> {{title}})
            const html = request.responseText.replace(/\{\{(\w+)\}\}/g, (_, key) => container.dataset[key] ?? '');

            // outerHTML reemplaza el <div> vacío, así no quedan id repetidos (header, scroll-up)
            container.outerHTML = html;
        } catch (err) {
            console.error(err);
        }
    };

    // 1) Contenedores por id (index y páginas ya migradas)
    partials.forEach(({ id, file }) => {
        const container = document.getElementById(id);
        if (container) loadInto(container, file);
    });

    // 2) Contenedores genéricos: <div data-partial="/views/sections/algo.html"></div>
    document.querySelectorAll('[data-partial]').forEach(container => loadInto(container, container.dataset.partial));

    // Marca en el menú la página actual (la de href más largo que coincida: /servicios/alarmas -> Servicios)
    const current = location.pathname.replace(/\/+$/, '');
    let activeLink = null;
    document.querySelectorAll('.nav__link').forEach(link => {
        const href = link.getAttribute('href');
        if (href && href.startsWith('/') && current.startsWith(href) &&
            (!activeLink || href.length > activeLink.getAttribute('href').length)) activeLink = link;
    });
    if (activeLink) {
        document.querySelectorAll('.nav__link').forEach(link => link.classList.remove('active-link'));
        activeLink.classList.add('active-link');
    }

    // jQuery y el plugin de WhatsApp cargan después: esperar a que estén listos
    document.addEventListener('DOMContentLoaded', initPageScripts);
})();

function initPageScripts() {
    // Scroll suave del botón "Explora"
    const linkButton = document.getElementById('link-button');
    if (linkButton) {
        linkButton.addEventListener('click', function (event) {
            event.preventDefault();
            // Baja a la sección que indica el href del botón (#about, #place, #brand)
            const element = document.querySelector(linkButton.getAttribute('href'));
            if (element) element.scrollIntoView({ behavior: 'smooth' });
        });
    }

    // WhatsApp chat
    if (window.jQuery && typeof $('#button-w').whatsappChatSupport === 'function') {
        $('#button-w').whatsappChatSupport({ defaultMsg: '' });
    }
}