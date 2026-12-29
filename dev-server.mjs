/*
 * SERVIDOR LOCAL DE PRUEBA (solo para ver la pagina en tu PC)
 *   npm start   ->  compila y abre http://localhost:3000
 *
 * Imita las reglas del .htaccess:
 *   /                 -> index.html
 *   /nosotros         -> views/nosotros.html
 *   /servicios/...    -> views/servicios/....html
 *   /contacto         -> vista del formulario (solo se ve; NO envia: eso requiere PHP)
 *   /assets/...       -> archivos estaticos
 * No se sube al hosting.
 */
import http from 'node:http'
import fs from 'node:fs'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const root = path.dirname(fileURLToPath(import.meta.url))
const port = Number(process.env.PORT) || 3000

const types = {
    '.html': 'text/html; charset=utf-8', '.css': 'text/css; charset=utf-8',
    '.js': 'text/javascript; charset=utf-8', '.json': 'application/json',
    '.svg': 'image/svg+xml', '.png': 'image/png', '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg',
    '.webp': 'image/webp', '.gif': 'image/gif', '.ico': 'image/x-icon', '.mp4': 'video/mp4',
    '.woff': 'font/woff', '.woff2': 'font/woff2', '.ttf': 'font/ttf',
}

const isFile = p => fs.existsSync(p) && fs.statSync(p).isFile()
const inside = p => p.startsWith(root + path.sep)

function send(res, code, body, type = 'text/plain; charset=utf-8') {
    res.writeHead(code, { 'Content-Type': type })
    res.end(body)
}

http.createServer((req, res) => {
    let url = decodeURIComponent(req.url.split('?')[0])
    const clean = url.replace(/\/+$/, '') || '/'

    // 0) carpetas internas: bloqueadas (igual que el .htaccess)
    // if (/^\/(views|controllers|models|vendor|storage|config|security|src|node_modules)(\/|$)/i.test(url)) return send(res, 403, '403 Prohibido')
    if (/^\/(controllers|models|vendor|storage|config|security|src|node_modules)(\/|$)/i.test(url)) return send(res, 403, '403 Prohibido')
    if (/^\/views\/(?!partials\/|sections\/)/i.test(url)) return send(res, 403, '403 Prohibido')

    // 1) /index y /index.html -> /   |   *.html -> URL limpia
    if (/^\/index(\.html)?$/i.test(clean)) { res.writeHead(301, { Location: '/' }); return res.end() }
    if (/\.html$/i.test(clean) && isFile(path.join(root, 'views', clean))) {
        res.writeHead(301, { Location: clean.replace(/\.html$/i, '') }); return res.end()
    }

    // 2) inicio
    if (clean === '/') return send(res, 200, fs.readFileSync(path.join(root, 'index.html')), types['.html'])

    // 3) contacto: se muestra el formulario sin las partes PHP
    if (clean === '/contacto') {
        let html = fs.readFileSync(path.join(root, 'views', 'contacto.php'), 'utf8')
            // quita los bloques <?php if (...) : ?> ... <?php endif; ?> completos (con su HTML) y luego el resto de etiquetas PHP
            .replace(/<\?php\s+if\s*\([^?]*?\)\s*:\s*\?>[\s\S]*?<\?php\s+endif;\s*\?>/g, '')
            .replace(/<\?php[\s\S]*?\?>/g, '')
        if (req.method === 'POST') {
            // Node no ejecuta PHP: se vuelve a mostrar el formulario con un aviso de modo desarrollo
            const note = '<div class="alert success">Modo desarrollo (Node): el formulario pasó las validaciones. El envío real solo funciona en el hosting con PHP.</div><br>'
            html = html.replace('<div id="contact__response">', () => '<div id="contact__response">' + note)
        }
        return send(res, 200, html, types['.html'])
    }

    // 4) archivos estaticos (assets/...)
    const file = path.normalize(path.join(root, clean))
    if (inside(file) && isFile(file) && !/\.(php|mjs)$/i.test(file) && !/package(-lock)?\.json$/i.test(file)) {
        return send(res, 200, fs.readFileSync(file), types[path.extname(file).toLowerCase()] || 'application/octet-stream')
    }

    // 5) paginas: /nosotros -> views/nosotros.html
    const page = path.join(root, 'views', clean + '.html')
    if (inside(page) && isFile(page)) return send(res, 200, fs.readFileSync(page), types['.html'])

    send(res, 404, '404 No encontrado')
}).listen(port, () => {
    console.log(`\n  Sitio local listo ->  http://localhost:${port}\n  (Ctrl+C para detener)\n`)
})
