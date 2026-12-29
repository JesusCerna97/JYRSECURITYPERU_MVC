/*==========================================================================
  J & R SECURITY - main.js (punto de entrada)
  Se carga en las páginas con: <script type="module" src="/assets/js/main.js">
  Cada funcionalidad vive en su propio módulo dentro de assets/js/modules/.
  Librerías externas (Swiper, ScrollReveal) están en assets/js/vendor/ y se
  cargan como scripts normales ANTES de este archivo.
==========================================================================*/
import { initMenu } from './modules/menu.js'
import { initHeaderScroll } from './modules/header-scroll.js'
import { initSwiperService } from './modules/swiper-service.js'
import { initVideo } from './modules/video.js'
import { initActiveLink } from './modules/active-link.js'
import { initExperienceYears } from './modules/experience-years.js'
import { initScrollUp } from './modules/scroll-up.js'
import { initScrollReveal } from './modules/scroll-reveal.js'
import { initCookie } from './modules/cookie.js'
import { initContactForm } from './modules/contact-form.js'

// Mismo orden que tenían los scripts originales (main.js -> scrollup.js -> scroll-reveal-animation.js)
const modules = [
    ['menu', initMenu],
    ['header-scroll', initHeaderScroll],
    ['swiper-service', initSwiperService],
    ['video', initVideo],
    ['active-link', initActiveLink],
    ['experience-years', initExperienceYears],
    ['scroll-up', initScrollUp],
    ['scroll-reveal', initScrollReveal],
    ['cookie', initCookie],
    ['contact-form', initContactForm],
]

// Si un módulo falla (por ejemplo, la página no tiene ese elemento), los demás siguen funcionando.
modules.forEach(([name, init]) => {
    try {
        init()
    } catch (error) {
        console.warn(`[main.js] El módulo "${name}" no se inició en esta página:`, error.message)
    }
})
