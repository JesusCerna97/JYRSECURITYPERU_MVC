<?php
/*
 * SEGURIDAD - verificacion de Google reCAPTCHA en el servidor
 *
 * Dos modos, segun config/config.php -> 'recaptcha' -> 'method':
 *   'assessment' -> reCAPTCHA Enterprise (API de evaluaciones: project_id + api_key + site_key)
 *   cualquier otro -> reCAPTCHA clasico (siteverify con 'secret')
 *
 * En ambos casos devuelve un arreglo con la MISMA forma, para que el controlador no cambie:
 *   ['success' => bool, 'score' => float, 'action' => string, 'error-codes' => [..], 'reasons' => [..]]
 * o null si no se pudo consultar a Google (sin token, sin curl, sin red).
 */
function verificarRecaptcha(array $cfg, string $token, string $accionEsperada = 'submit'): ?array
{
    if ($token === '' || !function_exists('curl_init')) {
        return null;
    }
    if (($cfg['method'] ?? 'siteverify') === 'assessment') {
        return verificarRecaptchaEnterprise($cfg, $token, $accionEsperada);
    }
    return verificarRecaptchaClasico((string) ($cfg['secret'] ?? ''), $token);
}

/** reCAPTCHA clasico (v3 con clave de google.com/recaptcha/admin). */
function verificarRecaptchaClasico(string $secreto, string $token): ?array
{
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'secret'   => $secreto,
        'response' => $token,
        'remoteip' => ipCliente(),
    ]));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    $respuesta = curl_exec($ch);
    curl_close($ch);

    $datos = json_decode((string) $respuesta, true);
    return is_array($datos) ? $datos : null;
}

/** reCAPTCHA Enterprise: crea una evaluacion (assessment) en tu proyecto de Google Cloud. */
function verificarRecaptchaEnterprise(array $cfg, string $token, string $accionEsperada): ?array
{
    $proyecto = (string) ($cfg['project_id'] ?? '');
    $apiKey   = (string) ($cfg['api_key'] ?? '');
    $siteKey  = (string) ($cfg['site_key'] ?? '');
    if ($proyecto === '' || $apiKey === '' || $siteKey === '') {
        return ['success' => false, 'score' => 0.0, 'action' => '', 'reasons' => [],
                'error-codes' => ['config_incompleta (falta project_id, api_key o site_key en config.php)']];
    }

    $cuerpo = json_encode(['event' => [
        'token'          => $token,
        'siteKey'        => $siteKey,
        'expectedAction' => $accionEsperada,
        'userIpAddress'  => ipCliente(),
    ]]);

    $ch = curl_init('https://recaptchaenterprise.googleapis.com/v1/projects/' . rawurlencode($proyecto) . '/assessments');
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $cuerpo);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'X-Goog-Api-Key: ' . $apiKey,          // en cabecera: asi la clave no queda en logs de URLs
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 8);
    $respuesta = curl_exec($ch);
    curl_close($ch);

    $datos = json_decode((string) $respuesta, true);
    return is_array($datos) ? interpretarAssessment($datos) : null;
}

/** Convierte la respuesta de la API de evaluaciones a la forma que usa el controlador. */
function interpretarAssessment(array $d): array
{
    // Error de la API (clave sin permiso, API desactivada, proyecto incorrecto...)
    if (isset($d['error'])) {
        $estado = (string) ($d['error']['status'] ?? $d['error']['code'] ?? 'desconocido');
        $motivo = (string) ($d['error']['details'][0]['reason'] ?? '');
        return ['success' => false, 'score' => 0.0, 'action' => '', 'reasons' => [],
                'error-codes' => ['api_' . $estado . ($motivo !== '' ? ':' . $motivo : '')]];
    }

    $tp     = (array) ($d['tokenProperties'] ?? []);
    $valido = !empty($tp['valid']);

    return [
        'success'     => $valido,
        'score'       => (float) ($d['riskAnalysis']['score'] ?? 0),
        'action'      => (string) ($tp['action'] ?? ''),
        'reasons'     => (array) ($d['riskAnalysis']['reasons'] ?? []),
        'error-codes' => $valido ? [] : ['token_' . strtolower((string) ($tp['invalidReason'] ?? 'invalido'))],
    ];
}