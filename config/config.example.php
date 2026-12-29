<?php
/*
 * CONFIGURACION PRIVADA - J & R Security Peru
 * ------------------------------------------------------------------------
 * Aqui estan las claves (base de datos, correo y reCAPTCHA).
 *  - Esta carpeta esta bloqueada desde la web (config/.htaccess).
 *  - NO compartir este archivo ni subirlo a repositorios (esta en .gitignore).
 *  - Si lo prefieres, puedes moverlo FUERA de public_html y cambiar la ruta
 *    en controllers/contacto.php y models/database.php.
 */
return [
    'db' => [
        'host' => 'CAMBIAR',
        'user' => 'CAMBIAR',
        'pass' => 'CAMBIAR',
        'name' => 'nombre_de_tu_base_de_datos',
    ],
    'mail' => [
        'host' => 'CAMBIAR',
        'port' => 465,
        'user' => 'CAMBIAR',
        'pass' => 'CAMBIAR',
        'from' => 'no-reply@jyrsecurityperu.com',
        'from_name' => 'No Reply',
        'auto_reply' => true,   // true = el cliente recibe un correo de confirmacion ("Recibimos tu mensaje")
        'to' => [
            ['cotizaciones@jyrsecurityperu.com', 'Cotizacion'],
            ['ventas@jyrsecurityperu.com', 'Ventas']
        ],
    ],
    'recaptcha' => [
        'site_key' => 'TU_SITE_KEY',                 // clave publica (va en el HTML)
        'secret'   => 'CAMBIAR',            // solo se usa con reCAPTCHA clasico (method distinto de 'assessment')
        'method'     => 'assessment',       // 'assessment' = reCAPTCHA Enterprise
        'project_id' => 'ID-DE-TU-PROYECTO-EN-GOOGLE-CLOUD',
        'api_key'    => 'CLAVE-DE-API-DE-GOOGLE-CLOUD',   // restringela a la API de reCAPTCHA Enterprise
        'enforce'  => true,   // true = si reCAPTCHA falla, NO se envia el mensaje
        'min_score' => 0.5,
    ],
    'security' => [
        'rate_max'     => 5,      // maximo de envios por IP...
        'rate_window'  => 3600,   // ...en esta ventana (segundos) = 1 hora
        'min_seconds'  => 3,      // segundos minimos entre abrir y enviar el formulario
        'max_links'    => 2,      // maximo de enlaces permitidos en el mensaje
        'proxy_header' => '',     // si usas Cloudflare: 'HTTP_CF_CONNECTING_IP'
    ],
];