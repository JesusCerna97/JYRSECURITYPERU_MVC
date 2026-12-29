<?php
/*
 * MODELO/SERVICIO: correo
 * Envia el mensaje del formulario por SMTP con PHPMailer (datos leidos desde
 * config/config.php). Devuelve true si se envio.
 *
 * El correo que reciben cotizaciones@ y ventas@ usa una plantilla HTML con estilos en
 * linea (compatible con Gmail, Outlook y moviles) y una version en texto plano.
 */

use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/../vendor/PHPMailer/src/Exception.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../vendor/PHPMailer/src/SMTP.php';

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

/** Construye el HTML del correo. Todo el contenido variable se escapa con esc(). */
function plantillaCorreoContacto(string $email, string $subject, string $message, string $fecha, string $ip, string $logoSrc): string
{
    $emailH   = esc($email);
    $subjectH = esc($subject);
    $mensajeH = nl2br(esc($message));
    $mensajeH = preg_replace_callback('~https?://[^\s<]+~i', function (array $m): string {
        $url = $m[0];
        $fin = '';
        while ($url !== '' && strpbrk(substr($url, -1), '.,;:!?)') !== false) {
            $fin = substr($url, -1) . $fin;
            $url = substr($url, 0, -1);
        }
        return '<a href="' . $url . '" style="color:#B45309;text-decoration:underline;">' . $url . '</a>' . $fin;
    }, $mensajeH);
    $fechaH   = esc($fecha);
    $ipH      = esc($ip);
    $logoH    = esc($logoSrc);
    $inicialH = esc(mb_strtoupper(mb_substr($email, 0, 1, 'UTF-8'), 'UTF-8'));

    $mailto = esc('mailto:' . $email . '?subject=' . rawurlencode('Re: ' . $subject));

    // Colores de la marca (amarillo/ambar del sitio + grafito)
    $ambar   = '#FFC21A';
    $grafito = '#1F2329';
    $texto   = '#2B2F36';
    $suave   = '#6B7280';
    $borde   = '#E5E7EB';
    $fondo   = '#EEF0F3';

    $fuente = "font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;";

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Nuevo mensaje de contacto</title>
    <style>
        @media only screen and (max-width:480px){
            .px{padding-left:18px!important;padding-right:18px!important;}
            .col{display:block!important;width:100%!important;border-left:0!important;border-top:1px solid #E5E7EB!important;}
            .col-first{border-top:0!important;}
            .btn-full{display:block!important;text-align:center!important;}
            .h1{font-size:21px!important;}
        }
        @media (prefers-color-scheme:dark){
            .dm-outer{background-color:#0E1115!important;}
            .dm-card{background-color:#171B21!important;}
            .dm-text{color:#E5E7EB!important;}
            .dm-soft{color:#9CA3AF!important;}
            .dm-msg{background-color:#1E242C!important;border-color:#2D333B!important;}
            .dm-strip{background-color:#1E242C!important;border-color:#2D333B!important;}
            .dm-line{border-color:#2D333B!important;}
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:{$fondo};">

    <!-- Texto de vista previa (se ve junto al asunto en la bandeja de entrada) -->
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:{$fondo};font-size:1px;line-height:1px;">
        {$emailH} te escribió: {$subjectH}
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-outer" bgcolor="{$fondo}" style="background-color:{$fondo};">
        <tr>
            <td align="center" style="padding:32px 12px;">

                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">

                    <!-- Encabezado -->
                    <tr>
                        <td bgcolor="{$grafito}" style="background-color:{$grafito};padding:18px 28px;border-radius:14px 14px 0 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <img src="{$logoH}" width="150" height="69" alt="J &amp; R Security Perú" style="display:block;border:0;outline:none;text-decoration:none;width:150px;height:auto;{$fuente}font-size:14px;font-weight:700;color:#FFFFFF;">
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="{$fuente}display:inline-block;padding:6px 12px;border:1px solid #4B5563;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:1px;color:{$ambar};text-transform:uppercase;white-space:nowrap;">Nuevo mensaje</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td height="4" bgcolor="{$ambar}" style="background-color:{$ambar};font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    <!-- Cuerpo -->
                    <tr>
                        <td class="dm-card px" bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:32px 28px 28px 28px;">

                            <!-- Quien escribe -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="52" valign="middle">
                                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td width="52" height="52" align="center" valign="middle" bgcolor="{$grafito}" style="background-color:{$grafito};border-radius:50%;{$fuente}font-size:22px;font-weight:700;color:{$ambar};">{$inicialH}</td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td valign="middle" style="padding-left:14px;">
                                        <div style="{$fuente}font-size:16px;font-weight:700;color:{$texto};word-break:break-all;">
                                            <a href="{$mailto}" class="dm-text" style="color:{$texto};text-decoration:none;">{$emailH}</a>
                                        </div>
                                        <div class="dm-soft" style="{$fuente}font-size:13px;color:{$suave};margin-top:3px;">te escribió el {$fechaH}</div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Asunto -->
                            <div class="dm-soft" style="{$fuente}margin:28px 0 6px 0;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:{$suave};">Asunto</div>
                            <h1 class="dm-text h1" style="{$fuente}margin:0;font-size:24px;line-height:1.3;font-weight:700;color:{$texto};">{$subjectH}</h1>
                            <div style="width:44px;height:4px;background-color:{$ambar};border-radius:2px;margin-top:14px;font-size:0;line-height:0;">&nbsp;</div>

                            <!-- Mensaje -->
                            <div class="dm-soft" style="{$fuente}margin:26px 0 8px 0;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:{$suave};">Mensaje</div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="dm-msg dm-text" bgcolor="#FAFAF7" style="{$fuente}background-color:#FAFAF7;border:1px solid {$borde};border-left:4px solid {$ambar};border-radius:10px;padding:20px 22px;font-size:15px;line-height:1.75;color:{$texto};">
                                        <div style="font-family:Georgia,serif;font-size:56px;line-height:34px;height:30px;color:{$ambar};">&ldquo;</div>
                                        {$mensajeH}
                                    </td>
                                </tr>
                            </table>

                            <!-- Boton responder -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:28px;">
                                <tr>
                                    <td align="center" bgcolor="{$ambar}" style="background-color:{$ambar};border-radius:10px;">
                                        <a href="{$mailto}" class="btn-full" style="{$fuente}display:inline-block;padding:14px 30px;font-size:15px;font-weight:700;color:{$grafito};text-decoration:none;border-radius:10px;">Responder ahora &rarr;</a>
                                    </td>
                                </tr>
                            </table>
                            <p class="dm-soft" style="{$fuente}margin:12px 0 0 0;font-size:12px;color:{$suave};">También puedes responder directamente a este correo: llegará al visitante.</p>

                            <!-- Datos tecnicos -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-strip" bgcolor="#F9FAFB" style="margin-top:28px;background-color:#F9FAFB;border:1px solid {$borde};border-radius:10px;">
                                <tr>
                                    <td width="33%" valign="top" class="col col-first dm-line" style="padding:14px 16px;">
                                        <div class="dm-soft" style="{$fuente}font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:{$suave};">Canal</div>
                                        <div class="dm-text" style="{$fuente}font-size:13px;font-weight:600;color:{$texto};margin-top:4px;">Formulario web</div>
                                    </td>
                                        <td width="34%" valign="top" class="col dm-line" style="padding:14px 16px;border-left:1px solid {$borde};">
                                        <div class="dm-soft" style="{$fuente}font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:{$suave};">Enviado a</div>
                                        <div class="dm-text" style="{$fuente}font-size:13px;font-weight:600;color:{$texto};margin-top:4px;">Cotizaciones y Ventas</div>
                                    </td>
                                    <td width="33%" valign="top" class="col dm-line" style="padding:14px 16px;border-left:1px solid {$borde};">
                                        <div class="dm-soft" style="{$fuente}font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:{$suave};">IP del remitente</div>
                                        <div class="dm-text" style="{$fuente}font-size:13px;font-weight:600;color:{$texto};margin-top:4px;word-break:break-all;">{$ipH}</div>
                                    </td>
                                </tr>
                            </table>

                        </td>
                    </tr>

                    <!-- Pie -->
                    <tr>
                        <td bgcolor="{$grafito}" align="center" style="background-color:{$grafito};padding:22px 28px;border-radius:0 0 14px 14px;">
                            <div style="{$fuente}font-size:13px;font-weight:700;letter-spacing:1px;color:#FFFFFF;">J &amp; R <span style="color:{$ambar};">SECURITY</span> PERÚ</div>
                            <div style="{$fuente}font-size:12px;margin-top:6px;"><a href="https://jyrsecurityperu.com" style="color:{$ambar};text-decoration:none;">jyrsecurityperu.com</a></div>
                            <div style="{$fuente}font-size:11px;line-height:1.6;color:#9CA3AF;margin-top:10px;">Mensaje automático generado por el formulario de contacto de tu sitio web.</div>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
HTML;
}

function enviarCorreoContacto(array $config, string $email, string $subject, string $message): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $config['mail']['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['mail']['user'];
        $mail->Password   = $config['mail']['pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = (int) $config['mail']['port'];
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom($config['mail']['from'], $config['mail']['from_name']);
        foreach ($config['mail']['to'] as $destino) {
            $mail->addAddress($destino[0], $destino[1]);
        }
        $mail->addReplyTo($email);          // ya validado con FILTER_VALIDATE_EMAIL

        $fecha = fechaLimaEspanol();
        $ip    = ipCliente();

        $mail->isHTML(true);
        $mail->Subject = '[Web] ' . limpiarCabecera($subject);
        // Logo: se incrusta dentro del correo (cid), asi se ve aunque el cliente bloquee imagenes remotas.
        // Debe ser PNG/JPG (los SVG no se ven en Gmail/Outlook). Si el archivo no existe, usa la URL publica.
        $logoArchivo = __DIR__ . '/../assets/img/email/logo-email.png';
        $logoSrc     = 'https://jyrsecurityperu.com/assets/img/email/logo-email.png';
        try {
            if (
                is_file($logoArchivo)
                && $mail->addEmbeddedImage($logoArchivo, 'logo_jyr', 'logo-email.png', 'base64', 'image/png')
            ) {
                $logoSrc = 'cid:logo_jyr';
            }
        } catch (Throwable $e) {
            // Archivo sin permiso de lectura u otro problema: el correo se envia igual, con el logo por URL
            registrarSeguridad('logo_no_incrustado');
        }

        $mail->Body    = plantillaCorreoContacto($email, $subject, $message, $fecha, $ip, $logoSrc);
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


/** Correo de confirmacion para el cliente ("Recibimos tu mensaje"), con el mismo diseno. */
function plantillaRespuestaAutomatica(string $subject, string $fecha, string $logoSrc): string
{
    $subjectH = esc($subject);
    $fechaH   = esc($fecha);
    $logoH    = esc($logoSrc);

    $ambar   = '#FFC21A';
    $grafito = '#1F2329';
    $texto   = '#2B2F36';
    $suave   = '#6B7280';
    $borde   = '#E5E7EB';
    $fondo   = '#EEF0F3';
    $fuente  = "font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;";

    return <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Recibimos tu mensaje</title>
    <style>
        @media only screen and (max-width:480px){
            .px{padding-left:18px!important;padding-right:18px!important;}
            .btn-full{display:block!important;text-align:center!important;}
            .h1{font-size:23px!important;}
        }
        @media (prefers-color-scheme:dark){
            .dm-outer{background-color:#0E1115!important;}
            .dm-card{background-color:#171B21!important;}
            .dm-text{color:#E5E7EB!important;}
            .dm-soft{color:#9CA3AF!important;}
            .dm-box{background-color:#1E242C!important;border-color:#2D333B!important;}
            .dm-line{border-color:#2D333B!important;}
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:{$fondo};">

    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:{$fondo};font-size:1px;line-height:1px;">
        Gracias por escribirnos. Tu mensaje ya llegó a nuestro equipo y te responderemos pronto.
    </div>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-outer" bgcolor="{$fondo}" style="background-color:{$fondo};">
        <tr>
            <td align="center" style="padding:32px 12px;">

                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;">

                    <!-- Encabezado -->
                    <tr>
                        <td bgcolor="{$grafito}" style="background-color:{$grafito};padding:18px 28px;border-radius:14px 14px 0 0;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td valign="middle">
                                        <img src="{$logoH}" width="150" height="69" alt="J &amp; R Security Perú" style="display:block;border:0;outline:none;text-decoration:none;width:150px;height:auto;{$fuente}font-size:14px;font-weight:700;color:#FFFFFF;">
                                    </td>
                                    <td align="right" valign="middle">
                                        <span style="{$fuente}display:inline-block;padding:6px 12px;border:1px solid #4B5563;border-radius:999px;font-size:11px;font-weight:700;letter-spacing:1px;color:{$ambar};text-transform:uppercase;white-space:nowrap;">Confirmación</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td height="4" bgcolor="{$ambar}" style="background-color:{$ambar};font-size:0;line-height:0;">&nbsp;</td>
                    </tr>

                    <!-- Cuerpo -->
                    <tr>
                        <td class="dm-card px" bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:36px 28px 30px 28px;">

                            <!-- Check -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="56" height="56" align="center" valign="middle" bgcolor="{$grafito}" style="background-color:{$grafito};border-radius:50%;{$fuente}font-size:28px;font-weight:700;color:{$ambar};">&#10003;</td>
                                </tr>
                            </table>

                            <h1 class="dm-text h1" style="{$fuente}margin:22px 0 10px 0;font-size:26px;line-height:1.25;font-weight:700;color:{$texto};">Recibimos tu mensaje</h1>
                            <p class="dm-soft" style="{$fuente}margin:0;font-size:16px;line-height:1.7;color:{$suave};">
                                Gracias por escribirnos. Tu consulta ya llegó a nuestro equipo y te responderemos <strong class="dm-text" style="color:{$texto};">pronto, a este mismo correo</strong>.
                            </p>

                            <!-- Resumen -->
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="dm-box" bgcolor="#FAFAF7" style="margin-top:26px;background-color:#FAFAF7;border:1px solid {$borde};border-left:4px solid {$ambar};border-radius:10px;">
                                <tr>
                                    <td style="padding:16px 20px;">
                                        <div class="dm-soft" style="{$fuente}font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:{$suave};">Asunto de tu consulta</div>
                                        <div class="dm-text" style="{$fuente}font-size:16px;font-weight:600;color:{$texto};margin-top:4px;word-break:break-word;">{$subjectH}</div>
                                        <div class="dm-soft" style="{$fuente}font-size:12px;color:{$suave};margin-top:8px;">Recibido el {$fechaH}</div>
                                    </td>
                                </tr>
                            </table>

                            <!-- Que sigue -->
                            <div class="dm-soft" style="{$fuente}margin:30px 0 14px 0;font-size:11px;font-weight:700;letter-spacing:1px;text-transform:uppercase;color:{$suave};">¿Qué sigue?</div>
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td width="36" valign="top" style="padding-bottom:14px;"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="26" height="26" align="center" valign="middle" bgcolor="{$ambar}" style="background-color:{$ambar};border-radius:50%;{$fuente}font-size:13px;font-weight:700;color:{$grafito};">1</td></tr></table></td>
                                    <td class="dm-text" valign="top" style="{$fuente}padding-bottom:14px;font-size:15px;line-height:1.5;color:{$texto};"><strong>Revisamos tu consulta</strong><br><span class="dm-soft" style="color:{$suave};font-size:14px;">Nuestro equipo la analiza con atención.</span></td>
                                </tr>
                                <tr>
                                    <td width="36" valign="top" style="padding-bottom:14px;"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="26" height="26" align="center" valign="middle" bgcolor="{$ambar}" style="background-color:{$ambar};border-radius:50%;{$fuente}font-size:13px;font-weight:700;color:{$grafito};">2</td></tr></table></td>
                                    <td class="dm-text" valign="top" style="{$fuente}padding-bottom:14px;font-size:15px;line-height:1.5;color:{$texto};"><strong>Te escribimos</strong><br><span class="dm-soft" style="color:{$suave};font-size:14px;">Recibirás nuestra respuesta en el correo que nos indicaste.</span></td>
                                </tr>
                                <tr>
                                    <td width="36" valign="top"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="26" height="26" align="center" valign="middle" bgcolor="{$ambar}" style="background-color:{$ambar};border-radius:50%;{$fuente}font-size:13px;font-weight:700;color:{$grafito};">3</td></tr></table></td>
                                    <td class="dm-text" valign="top" style="{$fuente}font-size:15px;line-height:1.5;color:{$texto};"><strong>Te damos la información que necesitas</strong><br><span class="dm-soft" style="color:{$suave};font-size:14px;">Resolvemos tus dudas y coordinamos los siguientes pasos.</span></td>
                                </tr>
                            </table>

                            <!-- Boton -->
                            <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin-top:30px;">
                                <tr>
                                    <td align="center" bgcolor="{$ambar}" style="background-color:{$ambar};border-radius:10px;">
                                        <a href="https://jyrsecurityperu.com" class="btn-full" style="{$fuente}display:inline-block;padding:14px 30px;font-size:15px;font-weight:700;color:{$grafito};text-decoration:none;border-radius:10px;">Visitar nuestra web &rarr;</a>
                                    </td>
                                </tr>
                            </table>
                            <p class="dm-soft" style="{$fuente}margin:14px 0 0 0;font-size:13px;line-height:1.6;color:{$suave};">¿Quieres agregar algo a tu consulta? Responde directamente a este correo.</p>

                        </td>
                    </tr>

                    <!-- Pie -->
                    <tr>
                        <td bgcolor="{$grafito}" align="center" style="background-color:{$grafito};padding:22px 28px;border-radius:0 0 14px 14px;">
                            <div style="{$fuente}font-size:13px;font-weight:700;letter-spacing:1px;color:#FFFFFF;">J &amp; R <span style="color:{$ambar};">SECURITY</span> PERÚ</div>
                            <div style="{$fuente}font-size:12px;margin-top:6px;"><a href="https://jyrsecurityperu.com" style="color:{$ambar};text-decoration:none;">jyrsecurityperu.com</a></div>
                            <div style="{$fuente}font-size:11px;line-height:1.6;color:#9CA3AF;margin-top:10px;">Recibes este correo porque alguien envió un mensaje desde nuestro formulario de contacto con esta dirección. Si no fuiste tú, puedes ignorarlo.</div>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>
HTML;
}

/**
 * Envia la confirmacion automatica al cliente. Es "best effort": si falla, NO afecta al envio principal
 * (solo deja constancia en storage/logs/seguridad.log). Se desactiva con 'auto_reply' => false en config.php.
 */
function enviarRespuestaAutomatica(array $config, string $email, string $subject): bool
{
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $config['mail']['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['mail']['user'];
        $mail->Password   = $config['mail']['pass'];
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = (int) $config['mail']['port'];
        $mail->CharSet    = 'UTF-8';

        $nombre = (string) ($config['mail']['auto_reply_name'] ?? 'J & R Security Perú');
        $mail->setFrom($config['mail']['from'], $nombre);
        $mail->addAddress($email);                                  // ya validado con FILTER_VALIDATE_EMAIL
        $respuestas = $config['mail']['to'][0] ?? [$config['mail']['user'], $nombre];
        $mail->addReplyTo($respuestas[0], $nombre);                 // si el cliente responde, le llega a cotizaciones@

        // Marca el correo como automatico: evita bucles con autorespondedores y fuera-de-oficina
        $mail->addCustomHeader('Auto-Submitted', 'auto-replied');
        $mail->addCustomHeader('X-Auto-Response-Suppress', 'All');

        $logoArchivo = __DIR__ . '/../assets/img/email/logo-email.png';
        $logoSrc     = 'https://jyrsecurityperu.com/assets/img/email/logo-email.png';
        try {
            if (
                is_file($logoArchivo)
                && $mail->addEmbeddedImage($logoArchivo, 'logo_jyr', 'logo-email.png', 'base64', 'image/png')
            ) {
                $logoSrc = 'cid:logo_jyr';
            }
        } catch (Throwable $e) {
            registrarSeguridad('logo_no_incrustado');
        }

        $fecha = fechaLimaEspanol();
        $mail->isHTML(true);
        $mail->Subject = 'Recibimos tu mensaje | J & R Security Perú';
        $mail->Body    = plantillaRespuestaAutomatica($subject, $fecha, $logoSrc);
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
