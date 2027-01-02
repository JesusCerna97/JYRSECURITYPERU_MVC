<?php
/*
 * MODELO/SERVICIO: correo
 * Envia por SMTP (PHPMailer, datos en config/config.php) los dos correos del formulario:
 *   - enviarCorreoContacto()      aviso al equipo (cotizaciones@ y ventas@)
 *   - enviarRespuestaAutomatica() confirmacion para el cliente ("Recibimos tu mensaje")
 *
 * Aqui esta SOLO la logica. El diseno HTML de cada correo vive en views/emails/
 * (contacto-equipo.html y contacto-confirmacion.html): para cambiar colores o textos se editan alli.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/plantilla.php';

const LOGO_ARCHIVO     = __DIR__ . '/../assets/img/email/logo-email.png';
const LOGO_URL_PUBLICA = 'https://jyrsecurityperu.com/assets/img/email/logo-email.png';

// ---------------------------------------------------------------------------------------------
// Utilidades
// ---------------------------------------------------------------------------------------------

/** Fecha y hora en Lima, en espanol (ej.: "sábado 19 de diciembre de 2026, 3:45 p. m."). */
function fechaLimaEspanol(): string
{
    $dias  = ['domingo', 'lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado'];
    $meses = [
        '',
        'enero',
        'febrero',
        'marzo',
        'abril',
        'mayo',
        'junio',
        'julio',
        'agosto',
        'septiembre',
        'octubre',
        'noviembre',
        'diciembre'
    ];

    $ahora = new DateTime('now', new DateTimeZone('America/Lima'));
    $hora  = (int) $ahora->format('g');
    $min   = $ahora->format('i');
    $ampm  = $ahora->format('a') === 'am' ? 'a. m.' : 'p. m.';

    return $dias[(int) $ahora->format('w')] . ' ' . $ahora->format('j')
        . ' de ' . $meses[(int) $ahora->format('n')] . ' de ' . $ahora->format('Y')
        . ', ' . $hora . ':' . $min . ' ' . $ampm;
}

/** Mensaje del visitante listo para el correo: escapado, con saltos de linea y enlaces clicables. */
function mensajeParaCorreo(string $mensaje): string
{
    $html = nl2br(esc($mensaje));
    return preg_replace_callback('~https?://[^\s<]+~i', function (array $m): string {
        $url = $m[0];
        $fin = '';
        while ($url !== '' && strpbrk(substr($url, -1), '.,;:!?)') !== false) {
            $fin = substr($url, -1) . $fin;      // el punto o la coma final no forman parte del enlace
            $url = substr($url, 0, -1);
        }
        return '<a href="' . $url . '" style="color:#B45309;text-decoration:underline;">' . $url . '</a>' . $fin;
    }, $html);
}

/** PHPMailer ya configurado con el servidor SMTP (comun a los dos correos). */
function crearMailer(array $config): PHPMailer
{
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $config['mail']['host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $config['mail']['user'];
    $mail->Password   = $config['mail']['pass'];
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port       = (int) $config['mail']['port'];
    $mail->CharSet    = 'UTF-8';
    return $mail;
}

/**
 * Incrusta el logo dentro del correo (cid), asi se ve aunque el cliente bloquee imagenes remotas.
 * Debe ser PNG/JPG (los SVG no se ven en Gmail/Outlook). Devuelve el "src" que debe usar el HTML:
 * "cid:logo_jyr", o la URL publica si el archivo no existe o no se puede leer (el correo se envia igual).
 */
function incrustarLogo(PHPMailer $mail): string
{
    try {
        if (is_file(LOGO_ARCHIVO) && $mail->addEmbeddedImage(LOGO_ARCHIVO, 'logo_jyr', 'logo-email.png', 'base64', 'image/png')) {
            return 'cid:logo_jyr';
        }
    } catch (Throwable $e) {
        registrarSeguridad('logo_no_incrustado');
    }
    return LOGO_URL_PUBLICA;
}

// ---------------------------------------------------------------------------------------------
// Plantillas (el HTML esta en views/emails/)
// ---------------------------------------------------------------------------------------------

/** HTML del correo para el equipo. */
function plantillaCorreoContacto(string $email, string $subject, string $message, string $fecha, string $ip, string $logoSrc): string
{
    return renderizarPlantilla('contacto-equipo', [
        'email'   => $email,
        'asunto'  => $subject,
        'mensaje' => mensajeParaCorreo($message),       // HTML ya escapado (se inserta con {{{mensaje}}})
        'fecha'   => $fecha,
        'ip'      => $ip,
        'logo'    => $logoSrc,
        'inicial' => mb_strtoupper(mb_substr($email, 0, 1, 'UTF-8'), 'UTF-8'),
        'mailto'  => 'mailto:' . $email . '?subject=' . rawurlencode('Re: ' . $subject),
    ]);
}

/** HTML del correo de confirmacion para el cliente. */
function plantillaRespuestaAutomatica(string $subject, string $fecha, string $logoSrc): string
{
    return renderizarPlantilla('contacto-confirmacion', [
        'asunto' => $subject,
        'fecha'  => $fecha,
        'logo'   => $logoSrc,
    ]);
}

// ---------------------------------------------------------------------------------------------
// Envio
// ---------------------------------------------------------------------------------------------

/** Aviso al equipo (Reply-To = el visitante). Devuelve true si se envio. */
function enviarCorreoContacto(array $config, string $email, string $subject, string $message): bool
{
    $mail = crearMailer($config);
    try {
        $mail->setFrom($config['mail']['from'], $config['mail']['from_name']);
        foreach ($config['mail']['to'] as $destino) {
            $mail->addAddress($destino[0], $destino[1]);
        }
        $mail->addReplyTo($email);          // ya validado con FILTER_VALIDATE_EMAIL

        $fecha = fechaLimaEspanol();
        $ip    = ipCliente();

        $mail->isHTML(true);
        $mail->Subject = '[Web] ' . limpiarCabecera($subject);
        $mail->Body    = plantillaCorreoContacto($email, $subject, $message, $fecha, $ip, incrustarLogo($mail));
        $mail->AltBody = "NUEVO MENSAJE - J & R Security Perú\n"
            . "====================================\n"
            . "Asunto:  $subject\n"
            . "De:      $email\n"
            . "Fecha:   $fecha\n"
            . "IP:      $ip\n"
            . "------------------------------------\n"
            . "$message\n";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Contacto - error de correo: ' . $mail->ErrorInfo);
        // Causa exacta en storage/logs/seguridad.log (el error de PHPMailer no incluye la clave)
        registrarSeguridad('correo_fallido:' . substr(strtr($mail->ErrorInfo, ['.' => '_', "'" => '']), 0, 160));
        return false;
    }
}

/**
 * Confirmacion automatica al cliente. Es "best effort": si falla, NO afecta al envio principal
 * (solo deja constancia en storage/logs/seguridad.log). Se desactiva con 'auto_reply' => false en config.php.
 */
function enviarRespuestaAutomatica(array $config, string $email, string $subject): bool
{
    $mail = crearMailer($config);
    try {
        $nombre = (string) ($config['mail']['auto_reply_name'] ?? 'J & R Security Perú');
        $mail->setFrom($config['mail']['from'], $nombre);
        $mail->addAddress($email);                                  // ya validado con FILTER_VALIDATE_EMAIL
        $respuestas = $config['mail']['to'][0] ?? [$config['mail']['user'], $nombre];
        $mail->addReplyTo($respuestas[0], $nombre);                 // si el cliente responde, le llega a cotizaciones@

        // Marca el correo como automatico: evita bucles con autorespondedores y fuera-de-oficina
        $mail->addCustomHeader('Auto-Submitted', 'auto-replied');
        $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');

        $fecha = fechaLimaEspanol();
        $mail->isHTML(true);
        $mail->Subject = 'Recibimos tu mensaje | J & R Security Perú';
        $mail->Body    = plantillaRespuestaAutomatica($subject, $fecha, incrustarLogo($mail));
        $mail->AltBody = "RECIBIMOS TU MENSAJE\n"
            . "====================\n"
            . "Gracias por escribirnos. Tu consulta ya llegó a nuestro equipo y te responderemos pronto, a este mismo correo.\n\n"
            . "Asunto de tu consulta: $subject\n"
            . "Recibido el: $fecha\n\n"
            . "¿Quieres agregar algo? Responde directamente a este correo.\n\n"
            . "J & R Security Perú - https://jyrsecurityperu.com\n"
            . "Recibes este correo porque alguien envió un mensaje desde nuestro formulario de contacto con esta dirección. Si no fuiste tú, puedes ignorarlo.\n";

        $mail->send();
        return true;
    } catch (Throwable $e) {
        registrarSeguridad('autorespuesta_fallida:' . substr(strtr($e->getMessage(), ['.' => '_', "'" => '']), 0, 140));
        return false;
    }
}
