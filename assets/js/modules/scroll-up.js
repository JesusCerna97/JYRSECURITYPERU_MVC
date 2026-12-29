/*==================== SHOW SCROLL UP ====================*/
export function initScrollUp() {
    const $btnUp = document.getElementById('scroll-up');

    window.addEventListener("scroll", (e) => {
        let y = document.documentElement.scrollTop;
        if (y === 0) {
            $btnUp.classList.add("scroll-up");
            $btnUp.classList.remove("show-scroll")
        } else if (y >= 200) {
            $btnUp.classList.add("show-scroll")
            $btnUp.classList.remove("scroll-up")
        }
    });

    document.addEventListener("click", (e) => {
        if (e.target == $btnUp || e.target.matches(".scrollup__icon")) {
            window.scrollTo({
                behavior: "smooth",
                top: 0
            });
        }
    });
}
