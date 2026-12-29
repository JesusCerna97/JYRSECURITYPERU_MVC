/*==================== SWIPER DISCOVER ====================*/
// Requiere la librería Swiper (assets/js/vendor/swiper-bundle.min.js) cargada antes.
export function initSwiperService() {
    const swiper = new Swiper(".service__container", {
        effect: "coverflow",
        grabCursor: true,
        centeredSlides: true,
        slidesPerView: "auto",
        loop: true,
        spaceBetween: 32,
        coverflowEffect: {
            rotate: 0,
        },
    })
    return swiper
}
