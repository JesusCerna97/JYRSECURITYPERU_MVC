/*==================== CHANGE BACKGROUND HEADER ====================*/
export function initHeaderScroll() {
    function scrollHeader() {
        const header = document.getElementById('header')

        // Cuando el desplazamiento es mayor que 100 de altura de ventana gráfica, agregue la clase de encabezado de desplazamiento a la etiqueta del encabezado
        if (this.scrollY >= 100) header.classList.add('scroll-header'); else header.classList.remove('scroll-header')
    }
    window.addEventListener('scroll', scrollHeader)
}
