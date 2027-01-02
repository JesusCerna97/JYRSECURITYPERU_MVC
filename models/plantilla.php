<?php
/*
 * SERVICIO: plantillas HTML
 * Lee un archivo de views/emails/<nombre>.html y reemplaza sus variables.
 *
 *   {{variable}}    -> se inserta ESCAPADA (texto seguro: evita que alguien meta HTML en el correo)
 *   {{{variable}}}  -> se inserta TAL CUAL (solo para HTML que el codigo ya preparo y escapo)
 *   {{! ... }}      -> comentario de la plantilla: se elimina y no llega al correo
 *
 * Una variable que no se entrega queda vacia.
 */

function renderizarPlantilla(string $nombre, array $variables): string
{
    if (!preg_match('/^[a-z0-9_-]+$/i', $nombre)) {
        throw new InvalidArgumentException('Nombre de plantilla no valido.');
    }
    $archivo = __DIR__ . '/../views/emails/' . $nombre . '.html';
    $html = is_file($archivo) ? file_get_contents($archivo) : false;
    if ($html === false) {
        throw new RuntimeException('No se encontro la plantilla views/emails/' . $nombre . '.html');
    }

    $html = preg_replace('/\{\{!.*?\}\}\R?/s', '', $html);      // comentarios de la plantilla

    return preg_replace_callback(
        '/\{\{\{(?<html>\w+)\}\}\}|\{\{(?<texto>\w+)\}\}/',
        function (array $m) use ($variables): string {
            if (($m['html'] ?? '') !== '') {
                return (string) ($variables[$m['html']] ?? '');
            }
            return esc((string) ($variables[$m['texto']] ?? ''));
        },
        $html
    );
}