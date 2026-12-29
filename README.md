# J & R Security Perú — Sitio web corporativo

Sitio web de **J & R Security Perú**, empresa de seguridad electrónica, electricidad y servicios digitales.
En producción: **https://jyrsecurityperu.com**

Páginas estáticas en HTML con un formulario de contacto seguro en PHP, correos con diseño propio,
páginas de error personalizadas y una arquitectura MVC ligera.

## Qué incluye

- **Sitio multipágina** con URLs limpias (`/nosotros`, `/servicios/alarmas`, `/contacto`): inicio, nosotros, servicios, marcas y páginas legales.
- **Formulario de contacto sin recarga** (`fetch`): guarda el mensaje en MySQL, avisa al equipo por correo y envía una confirmación automática al cliente.
- **Correos HTML con diseño propio**: plantillas con estilos en línea, adaptables a celular y modo oscuro, con logo incrustado.
- **Páginas de error personalizadas** (400, 403, 404, 500 y 503) con el diseño del sitio.
- **Protección contra bots y spam**: reCAPTCHA Enterprise, token CSRF, campo trampa, tiempo mínimo de llenado y límite por IP.
- **Seguridad en el servidor** (`.htaccess`): cabeceras de seguridad (CSP, HSTS...), bloqueo de escáneres y rutas de ataque, carpetas internas inaccesibles.
- **Responsive**, animaciones al hacer scroll, carrusel de servicios, aviso de cookies y botón de WhatsApp.

## Tecnologías

| Capa | Tecnología |
|---|---|
| Front-end | HTML5, CSS3 modular, JavaScript (módulos ES) |
| Compilación | esbuild (CSS y JS minificados) |
| Back-end | PHP, MySQL, PHPMailer |
| Seguridad | Google reCAPTCHA Enterprise, CSRF, rate limiting por IP |
| Servidor | Apache (`.htaccess`) en cPanel |

## Arquitectura

MVC ligero: las páginas siguen siendo HTML y solo el contacto usa PHP.

```
views/         vistas (HTML) y partials reutilizables
controllers/   contacto.php: valida, verifica reCAPTCHA, guarda y envía
models/        acceso a MySQL y envío de correos
security/      CSRF, sesión, límites por IP, verificación de reCAPTCHA
errores/       páginas de error
assets/        CSS y JS modulares (fuente) y assets/dist (compilado)
```

La documentación completa está en [`ARQUITECTURA.txt`](ARQUITECTURA.txt).

## Ejecutar en local

Requiere [Node.js](https://nodejs.org).

```bash
npm install
npm start        # compila y abre http://localhost:3000
```

El servidor local (`dev-server.mjs`) imita las URLs limpias del `.htaccess` y **simula** el envío del
formulario, porque Node no ejecuta PHP. Sirve para probar el diseño y el comportamiento del navegador.

Para probar el envío real se necesita Apache + PHP + MySQL:

1. Copia `config/config.example.php` a `config/config.php`.
2. Completa tus datos (base de datos, SMTP y reCAPTCHA).
3. Crea la tabla `mail` en MySQL (columnas `email`, `subject` y `message`).

Otros comandos: `npm run build` (compila una vez) y `npm run watch` (recompila al guardar).

## Notas

- Las credenciales **no están en el repositorio**: viven en `config/config.php`, que está en el `.gitignore`.
- El nombre, el logo, las imágenes y los textos pertenecen a J & R Security Perú. El código se publica como muestra de trabajo.