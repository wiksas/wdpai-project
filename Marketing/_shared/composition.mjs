// Wspólne dla still.mjs i render.mjs: strona HTML zestawu podana przez lokalny serwer, przeglądarka i ffmpeg.
import { createRequire } from 'node:module';
import { createServer } from 'node:http';
import { createReadStream } from 'node:fs';
import { stat } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const repo = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const require = createRequire(path.join(repo, 'Marketing/_tools/package.json'));
export const { chromium } = require('playwright');
export const ffmpeg = require('ffmpeg-static');

const MIME = {
    '.html': 'text/html; charset=utf-8', '.js': 'text/javascript; charset=utf-8', '.mjs': 'text/javascript; charset=utf-8',
    '.css': 'text/css; charset=utf-8', '.json': 'application/json', '.svg': 'image/svg+xml', '.png': 'image/png',
    '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg', '.webp': 'image/webp', '.woff2': 'font/woff2', '.wav': 'audio/wav', '.mp3': 'audio/mpeg',
};

/** `target`: katalog z index.html albo plik HTML. Zwraca jego katalog, adres na lokalnym serwerze i sam serwer (do zamknięcia). */
export async function serve(target) {
    if (!target) {
        console.error('Podaj katalog z index.html albo plik HTML.');
        process.exit(1);
    }
    const absolute = path.resolve(target);
    const html = (await stat(absolute)).isDirectory() ? path.join(absolute, 'index.html') : absolute;

    // Serwer plików tylko dla Marketing/ i public/ (reszta repozytorium, w tym .env, zostaje niedostępna).
    const server = createServer(async (request, response) => {
        const file = path.join(repo, decodeURIComponent(new URL(request.url, 'http://x').pathname));
        const allowed = [path.join(repo, 'Marketing'), path.join(repo, 'public')].some((root) => file.startsWith(root + path.sep));
        try {
            if (!allowed || !(await stat(file)).isFile()) throw new Error('not found');
            response.writeHead(200, { 'Content-Type': MIME[path.extname(file).toLowerCase()] ?? 'application/octet-stream', 'Cache-Control': 'no-store' });
            createReadStream(file).pipe(response);
        } catch {
            response.writeHead(404).end('404');
        }
    });
    server.listen(0, '127.0.0.1');
    await once(server, 'listening');

    return { server, dir: path.dirname(html), url: `http://127.0.0.1:${server.address().port}/${path.relative(repo, html).split(path.sep).join('/')}` };
}

export const runFfmpeg = (argv) => new Promise((resolve, reject) => {
    const child = spawn(ffmpeg, argv, { stdio: ['ignore', 'ignore', 'pipe'] });
    let log = '';
    child.stderr.on('data', (chunk) => { log += chunk; });
    child.on('close', (code) => (code === 0 ? resolve() : reject(new Error(log.slice(-2000)))));
});
