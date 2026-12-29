/*==================== SCROLL REVEAL ANIMATION ====================*/
// Requiere la librería ScrollReveal (assets/js/vendor/scrollreveal.min.js) cargada antes.
export function initScrollReveal() {
    const sr = ScrollReveal({
        distance: '60px',
        duration: 2800,
        // reset: true,
    })


    sr.reveal(`.home__data, .home__social-link, .home__info,
               .service__container, .details__content,
               .experience__data, .experience__overlay,
               .place__container, .steps__container`, {
        origin: 'top',
        interval: 100,
    })

    sr.reveal(`.about__data, 
               .video__description,
               .steps__data, .contact__container`, {
        origin: 'left',
    })

    sr.reveal(`.about__img-overlay,
               .video__content,
               .question__container,
               .maps__container,
               .contact-us__bg,
               .place__banner`, {
        origin: 'right',
        interval: 100,
    })

    sr.reveal(`.place__banner, .footer__data,
               .footer__rights, .sponsor__content`, {
        origin: 'bottom',
    })
}
