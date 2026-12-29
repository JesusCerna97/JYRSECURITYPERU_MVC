/*==================== COOKIE ====================*/
// El aviso se muestra una sola vez: al pulsar "Aceptar" se guarda la cookie
// "cookieBy" y en las siguientes visitas/recargas ya no vuelve a aparecer.
const COOKIE_NAME = "cookieBy";
const COOKIE_DAYS = 365; // cuánto tiempo se recuerda la aceptación

function hasAcceptedCookies() {
    return document.cookie.split(";").some(c => c.trim().startsWith(COOKIE_NAME + "="));
}

export function initCookie() {
    // Solo la página de inicio tiene el aviso de cookies
    if (!document.querySelector(".wrapper")) return;

    // Si ya aceptó antes, no se muestra
    if (hasAcceptedCookies()) return;

    const cookieBox = document.querySelector(".wrapper"),
        buttons = document.querySelectorAll(".button-cookie");

    const executeCodes = () => {
        cookieBox.classList.add("show");

        buttons.forEach(button => {
            button.addEventListener("click", () => {
                cookieBox.classList.remove("show");

                // Si el botón tiene una identificación acceptBtn
                if (button.id == "acceptBtn") {
                    // Guardar la aceptación (path=/ para que valga en todo el sitio)
                    document.cookie = COOKIE_NAME + "=codedisgn; max-age=" + 60 * 60 * 24 * COOKIE_DAYS + "; path=/; SameSite=Lax";
                }
            });
        });
    };

    // Se llamará a la función executeCodes en la carga de la página web
    window.addEventListener("load", executeCodes);
}
