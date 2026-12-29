<?php
/*
 * CONTROLADOR: contacto
 * Ruta: /contacto  (ver .htaccess)
 *
 * Flujo (la logica de validacion y los mensajes son los de siempre):
 *   1. Protecciones anti-bot: token CSRF, campo trampa (honeypot), tiempo minimo
 *      de llenado y limite de envios por IP        -> security/seguridad.php
 *   2. Verificacion de reCAPTCHA en el servidor   -> security/recaptcha.php
 *   3. Validacion de los campos (igual que antes)
 *   4. Guardar en la BD                            -> models/contacto.php
 *   5. Enviar el correo                            -> models/correo.php
 *   6. Mostrar la vista                            -> views/contacto.php
 */
// Protege las cabeceras y la sesion: si algun archivo incluido imprime algo por error
// (un espacio, una linea en blanco o un BOM antes de <?php), no se rompe session_start().
ob_start();

ini_set('display_errors', '0');            // nunca mostrar errores tecnicos al visitante
header('Cache-Control: no-store');         // la pagina lleva un token de seguridad

$config = require __DIR__ . '/../config/config.php';

require __DIR__ . '/../security/seguridad.php';
require __DIR__ . '/../security/recaptcha.php';
require __DIR__ . '/../models/database.php';
require __DIR__ . '/../models/contacto.php';
require __DIR__ . '/../models/correo.php';

iniciarSesionSegura();

$sent = "";
$errors = "";
$sec = $config['security'];

// Tras un envio correcto se redirige aqui (asi recargar la pagina no reenvia el formulario)
if (!empty($_SESSION['flash_sent'])) {
    $sent = true;
    unset($_SESSION['flash_sent']);
}

if (isset($_POST['send'])) {
    $email = (string) ($_POST['email'] ?? '');
    $subject = (string) ($_POST['subject'] ?? '');
    $message = (string) ($_POST['message'] ?? '');

    $token = (string) ($_POST['token'] ?? '');
    $action = (string) ($_POST['action'] ?? '');

    if (!csrfValido($_POST['csrf'] ?? null)) {
        // Formulario enviado desde otro sitio, o la sesion expiro
        $errors .= 'Tu sesión expiró. Recarga la página e inténtalo de nuevo. <br>';
        registrarSeguridad('csrf_invalido');
    } elseif (!empty($_POST['website'])) {
        // Campo trampa: solo un bot lo rellena. Se simula exito y no se envia nada.
        registrarSeguridad('honeypot');
        redirigirConExito();
    } elseif (formularioMuyRapido((int) $sec['min_seconds'])) {
        $errors .= 'Por favor revisa tu mensaje e inténtalo nuevamente. <br>';
        registrarSeguridad('envio_muy_rapido');
    } elseif (!limitarPorIp('contacto', (int) $sec['rate_max'], (int) $sec['rate_window'])) {
        $errors .= 'Has enviado varios mensajes seguidos. Inténtalo nuevamente más tarde. <br>';
        registrarSeguridad('limite_excedido');
    } else {
        if (empty($email) && empty($subject) && empty($message)) {
            $errors .= 'Por favor complete todos los campos. <br>';
        } else {
            if (!empty($email)) {
                $email = filter_var($email, FILTER_SANITIZE_EMAIL);

                if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
                    $errors .= 'Por favor ingresa un correo válido. <br>';
                }
            } else {
                $errors .= 'Por favor ingresa su correo. <br>';
            }
            if (!empty($subject)) {
                $subject = trim($subject);
                if (strlen($subject) > 150) {
                    $errors .= 'El asunto es demasiado largo (máximo 150 caracteres). <br>';
                }
            } else {
                $errors .= 'Por favor ingrese su asunto. <br>';
            }
            if (!empty($message)) {
                $message = trim($message);
                if (strlen($message) > 3000) {
                    $errors .= 'El mensaje es demasiado largo (máximo 3000 caracteres). <br>';
                }
                if (preg_match_all('~https?://|www\.~i', $message) > (int) $sec['max_links']) {
                    $errors .= 'Tu mensaje contiene demasiados enlaces. <br>';
                    registrarSeguridad('exceso_de_enlaces');
                }
            } else {
                $errors .= 'Por favor ingrese su mensaje. <br>';
            }

            // reCAPTCHA (verificacion en el servidor)
            if (!$errors) {
                $arrResponse = verificarRecaptcha($config['recaptcha'], $token, 'submit');
                $esHumano = is_array($arrResponse)
                    && !empty($arrResponse['success'])
                    && ($arrResponse['action'] ?? '') === 'submit'
                    && ($arrResponse['score'] ?? 0) >= (float) $config['recaptcha']['min_score'];

                if (!$esHumano) {
                    // Motivo exacto en storage/logs/seguridad.log (sin claves ni tokens)
                    if ($token === '') {
                        $detalle = 'sin_token (el navegador no obtuvo token: dominio no permitido en la clave o script bloqueado)';
                    } elseif (!is_array($arrResponse)) {
                        $detalle = 'google_sin_respuesta (el servidor no pudo consultar a Google: curl/firewall)';
                    } else {
                        $codigos = implode(',', (array) ($arrResponse['error-codes'] ?? []));
                        $detalle = ($codigos !== '' ? $codigos : 'rechazado_por_puntaje_o_accion')
                            . ' score:' . (int) round(((float) ($arrResponse['score'] ?? 0)) * 100)
                            . ' accion:' . (string) ($arrResponse['action'] ?? 'ninguna');
                        $razones = implode(',', (array) ($arrResponse['reasons'] ?? []));
                        if ($razones !== '') {
                            $detalle .= ' razones:' . $razones;   // ej.: AUTOMATION, UNEXPECTED_ENVIRONMENT
                        }
                    }
                    registrarSeguridad('recaptcha_fallido:' . $detalle);
                    if ($config['recaptcha']['enforce']) {
                        $errors .= 'No pudimos verificar que eres una persona. Inténtalo nuevamente o escríbenos a cotizaciones@jyrsecurityperu.com <br>';
                    }
                }
            }
        }

        if (!$errors) {
            try {
                // Conectar a MySQL únicamente al enviar el formulario.
                $connection = conectarBaseDatos($config);

                // Guardar el mensaje.
                guardarMensaje(
                    $connection,
                    $email,
                    $subject,
                    $message
                );

                $connection->close();

                // Enviar correo.
                if (enviarCorreoContacto(
                    $config,
                    $email,
                    $subject,
                    $message
                )) {
                    // Confirmacion automatica al cliente (no afecta al envio principal si falla)
                    if ($config['mail']['auto_reply'] ?? true) {
                        enviarRespuestaAutomatica($config, $email, $subject);
                    }
                    redirigirConExito();
                } else {
                    $errors .= 'No se pudo enviar el mensaje en este momento. Inténtalo más tarde o escríbenos a cotizaciones@jyrsecurityperu.com <br>';
                }
            } catch (Throwable $e) {
                error_log(
                    'Error en formulario de contacto: ' . $e->getMessage()
                );
                // Causa exacta en storage/logs/seguridad.log (el mensaje de MySQL no incluye claves)
                registrarSeguridad(
                    'error_interno:' . get_class($e) . ' '
                        . substr(strtr($e->getMessage(), ['.' => '_', "'" => '']), 0, 160)
                );

                $errors .= 'No se pudo procesar tu solicitud en este momento. Inténtalo más tarde. <br>';
            }
        }
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    // Al abrir el formulario se marca la hora (para el tiempo minimo de llenado)
    $_SESSION['form_start'] = time();
}

// Envio por AJAX (fetch): si llegamos aqui hubo errores. Se responden en JSON y la pagina no se recarga.
// (Cuando el envio es correcto, redirigirConExito() ya respondio y termino.)
if (esPeticionAjax() && isset($_POST['send'])) {
    if (!isset($_SESSION['form_start'])) {
        $_SESSION['form_start'] = time();          // sesion nueva: permite reintentar
    }
    $lista = array_values(array_filter(array_map('trim', explode('<br>', (string) $errors))));
    if (!$lista) {
        $lista = ['No se pudo procesar tu solicitud en este momento. Inténtalo más tarde.'];
    }
    $csrf = csrfToken();
    session_write_close();
    responderJson(['ok' => false, 'errors' => $lista, 'csrf' => $csrf]);
}

// Vista: muestra el formulario con $sent, $errors, $email, $subject y $message
require __DIR__ . '/../views/contacto.php';
