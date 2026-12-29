/*==================== FORMULARIO DE CONTACTO (reCAPTCHA) ====================*/
// Antes de enviar, pide el token de Google reCAPTCHA y lo agrega al formulario.
// El servidor (controllers/contacto.php) verifica ese token.
export function initContactForm() {
    const form = document.getElementById('form_contact')
    if (!form) return

    // Los avisos los mostramos nosotros (mismos textos que el servidor), no el navegador
    form.noValidate = true

    const response = document.getElementById('contact__response')
    const fields = {
        email: form.elements.email,
        subject: form.elements.subject,
        message: form.elements.message,
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

    // Validaciones en el navegador (el servidor las vuelve a hacer: controllers/contacto.php)
    function validate() {
        const values = {
            email: fields.email.value.trim(),
            subject: fields.subject.value.trim(),
            message: fields.message.value.trim(),
        }
        const errors = []   // { field, text }

        if (!values.email && !values.subject && !values.message) {
            errors.push({ field: 'email', text: 'Por favor complete todos los campos.' })
            return { errors, invalid: ['email', 'subject', 'message'] }
        }
        if (!values.email) errors.push({ field: 'email', text: 'Por favor ingresa su correo.' })
        else if (!emailRegex.test(values.email)) errors.push({ field: 'email', text: 'Por favor ingresa un correo válido.' })
        if (!values.subject) errors.push({ field: 'subject', text: 'Por favor ingrese su asunto.' })
        if (!values.message) errors.push({ field: 'message', text: 'Por favor ingrese su mensaje.' })

        return { errors, invalid: errors.map(error => error.field) }
    }

    function showErrors({ errors, invalid }) {
        Object.values(fields).forEach(field => field.classList.remove('error'))
        invalid.forEach(name => fields[name].classList.add('error'))
        if (response) {
            response.innerHTML = `<div class="alert error">${errors.map(error => error.text + ' <br>').join('')}</div><br>`
        }
        fields[invalid[0]].focus()
    }

    // Al escribir, se quita el borde rojo de ese campo
    Object.values(fields).forEach(field => field.addEventListener('input', () => field.classList.remove('error')))

    const siteKey = form.dataset.recaptchaSitekey
    const button = document.getElementById('send')
    const buttonHtml = button ? button.innerHTML : ''
    const ERROR_GENERICO = 'No pudimos conectar con el servidor para enviar tu mensaje. Inténtalo de nuevo en unos minutos o escríbenos a ventas@jyrsecurityperu.com'

    if (response) response.setAttribute('aria-live', 'polite')

    // Muestra un aviso (success | error) dentro de #contact__response, sin recargar la página
    function showAlert(type, lines) {
        if (!response) return
        const box = document.createElement('div')
        box.className = `alert ${type}`
        lines.forEach(text => {
            const p = document.createElement('p')
            p.style.cssText = 'margin: 0; line-height: 1.5em;'
            p.textContent = text
            box.appendChild(p)
        })
        response.replaceChildren(box, document.createElement('br'))
        response.scrollIntoView({ behavior: 'smooth', block: 'center' })
    }

    function setSending(sending) {
        if (!button) return
        button.disabled = sending
        button.innerHTML = sending ? 'Enviando...' : buttonHtml
    }

    // Envía el formulario en segundo plano (fetch) y muestra la respuesta del servidor
    async function sendForm(token) {
        const data = new FormData(form)
        data.append('token', token)
        data.append('action', 'submit')
        data.append('send', '1')

        let res
        try {
            res = await fetch(form.action, {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            })
            const result = await res.json()
            if (result.csrf && form.elements.csrf) form.elements.csrf.value = result.csrf   // token nuevo para otro envío

            if (result.ok) {
                Object.values(fields).forEach(field => { field.value = ''; field.classList.remove('error') })
                showAlert('success', ['¡Gracias por enviar tu mensaje!', 'Nuestro equipo se contactará pronto.'])
            } else {
                showAlert('error', result.errors && result.errors.length ? result.errors : [ERROR_GENERICO])
            }
        } catch (err) {
            // Para diagnosticar: F12 > Consola muestra el estado HTTP y si hubo redirección
            console.error('Contacto: respuesta inesperada del servidor', res ? res.status : 'sin conexión', res && res.redirected ? 'redirigido a ' + res.url : '', err)
            showAlert('error', [ERROR_GENERICO])      // sin conexión o respuesta inesperada
        } finally {
            setSending(false)
        }
    }

    form.addEventListener('submit', (event) => {
        event.preventDefault()

        const result = validate()
        if (result.errors.length) {
            showErrors(result)
            return                            // no se envía nada si hay errores
        }
        if (response) response.innerHTML = ''
        setSending(true)                      // evita doble clic

        const g = window.grecaptcha && (window.grecaptcha.enterprise || window.grecaptcha)
        if (!g || !siteKey) {
            sendForm('')                      // sin reCAPTCHA: el servidor decide
            return
        }
        g.ready(() => {
            g.execute(siteKey, { action: 'submit' })
                .then(sendForm)
                .catch(() => sendForm(''))
        })
    })
}