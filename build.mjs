/*
 * COMPILACION - J & R Security Peru
 *
 *   CSS   assets/css/styles.css (+ modulos)  -> assets/dist/styles.min.css
 *   JS    assets/js/main.js (+ modulos)      -> assets/dist/main.min.js
 *
 * Uso:   npm install        (solo la primera vez)
 *        npm run build      (compila todo)
 *        npm run watch      (recompila cuando guardas cambios)
 *        npm start          (compila + servidor local)
 */
import * as esbuild from 'esbuild'
import path from 'node:path'
import { fileURLToPath } from 'node:url'

const root = path.dirname(fileURLToPath(import.meta.url))
const watch = process.argv.includes('--watch')

/* ------------------------------ CSS y JS ------------------------------ */
const css = {
    entryPoints: ['assets/css/styles.css'],
    outfile: 'assets/dist/styles.min.css',
    bundle: true,
    minify: true,
    legalComments: 'none',
    logLevel: 'info',
}

const js = {
    entryPoints: ['assets/js/main.js'],
    outfile: 'assets/dist/main.min.js',
    bundle: true,
    minify: true,
    format: 'iife',
    target: ['es2017'],
    legalComments: 'none',
    logLevel: 'info',
}

/* ------------------------------ Ejecutar ------------------------------ */
if (watch) {
    const ctxs = await Promise.all([esbuild.context(css), esbuild.context(js)])
    await Promise.all(ctxs.map(c => c.watch()))

    console.log('Vigilando cambios en assets/css y assets/js ... (Ctrl+C para salir)')
} else {
    await Promise.all([esbuild.build(css), esbuild.build(js)])
    console.log('Compilacion lista -> assets/dist/')
}