<?php
/*
 * SEGURIDAD - funciones de proteccion del formulario de contacto
 * ------------------------------------------------------------------------
 *  - Sesion segura (cookie HttpOnly, SameSite, Secure en HTTPS)
 *  - Token CSRF (evita envios desde otros sitios)
 *  - Tiempo minimo de llenado (los bots envian al instante)
 *  - Limite de envios por IP (anti-spam / fuerza bruta)
 *  - Registro de eventos sospechosos en storage/logs/seguridad.log
 *  - Limpieza de datos para correo y HTML
 */

/** Inicia la sesion con cookies seguras. */
function iniciarSesionSegura(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('JYRSESSID');
    session_start();
}

/** Token CSRF de la sesion (se crea la primera vez). */
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Comprueba el token CSRF recibido. */
function csrfValido($token): bool
{
    return isset($_SESSION['csrf']) && is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

/** true si el formulario se envio en menos de $minimo segundos desde que se abrio. */
function formularioMuyRapido(int $minimo = 3): bool
{
    if (!isset($_SESSION['form_start'])) {
        return true;
    }
    return (time() - (int) $_SESSION['form_start']) < $minimo;
}

/** IP del visitante. Solo se confia en una cabecera de proxy si se configura (p. ej. Cloudflare). */
function ipCliente(): string
{
    $cabecera = $GLOBALS['config']['security']['proxy_header'] ?? '';
    if ($cabecera !== '' && !empty($_SERVER[$cabecera])) {
        $ip = trim(explode(',', (string) $_SERVER[$cabecera])[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Limita las acciones por IP. Devuelve true si se permite (y la registra),
 * false si ya llego al maximo dentro de la ventana de tiempo.
 */
function limitarPorIp(string $accion, int $maximo, int $ventanaSegundos): bool
{
    $dir = __DIR__ . '/../storage/ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $archivo = $dir . '/' . preg_replace('/[^a-z0-9_]/i', '', $accion) . '_' . hash('sha256', ipCliente()) . '.json';
    $ahora = time();

    $fh = @fopen($archivo, 'c+');
    if (!$fh) {
        return true; // si no se puede escribir, no se bloquea a personas reales
    }
    flock($fh, LOCK_EX);
    $datos = json_decode((string) stream_get_contents($fh), true);
    $intentos = [];
    if (is_array($datos)) {
        foreach ($datos as $t) {
            if (is_int($t) && $t > $ahora - $ventanaSegundos) {
                $intentos[] = $t;
            }
        }
    }
    $permitido = count($intentos) < $maximo;
    if ($permitido) {
        $intentos[] = $ahora;
    }
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, json_encode($intentos));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    // limpieza ocasional de registros viejos (> 1 dia)
    if (random_int(1, 50) === 1) {
        foreach (glob($dir . '/*.json') ?: [] as $f) {
            if (@filemtime($f) < $ahora - 86400) {
                @unlink($f);
            }
        }
    }
    return $permitido;
}

/** Guarda un evento sospechoso (sin datos personales del mensaje). */
function registrarSeguridad(string $evento): void
{
    $dir = __DIR__ . '/../storage/logs';
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $evento = preg_replace('/[^\w:,\- ]/u', '', $evento);
    $ua = substr(preg_replace('/[^\x20-\x7E]/', '', $_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 120);
    $linea = date('Y-m-d H:i:s') . ' | ' . ipCliente() . ' | ' . $evento . ' | ' . $ua . PHP_EOL;
    @file_put_contents($dir . '/seguridad.log', $linea, FILE_APPEND | LOCK_EX);
}

/** Quita saltos de linea y caracteres de control (evita inyeccion de cabeceras en el correo). */
function limpiarCabecera(string $texto): string
{
    return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $texto));
}

/** Escapa texto para mostrarlo en HTML. */
function esc($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

/** true si el formulario se envia con fetch/AJAX (assets/js/modules/contact-form.js). */
function esPeticionAjax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest';
}

/** Responde en JSON y termina. Siempre HTTP 200: el resultado va en el campo "ok". */
function responderJson(array $datos): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();                    // el controlador usa ob_start()
    }
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Redirige a /contacto con el mensaje de exito (evita reenviar el formulario al recargar). */
function redirigirConExito(): void
{
    // Envio por AJAX (fetch): se responde JSON y la pagina NO se recarga.
    if (esPeticionAjax()) {
        // Sesion de formulario nueva, para poder enviar otro mensaje sin recargar
        unset($_SESSION['csrf']);
        $_SESSION['form_start'] = time();
        $csrf = csrfToken();
        session_write_close();
        responderJson(['ok' => true, 'csrf' => $csrf]);
    }

    $_SESSION['flash_sent'] = 1;
    unset($_SESSION['csrf'], $_SESSION['form_start']);
    session_write_close();
    header('Location: /contacto', true, 303);
    exit;
}