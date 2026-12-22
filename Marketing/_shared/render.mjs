// Render kompozycji HTML sterowanej czasem do MP4 (Playwright + ffmpeg, rozmycie ruchu z podklatek).
//
// Kontrakt kompozycji (plik index.html w katalogu filmu):
//   window.COMP = { width: 1920, height: 1080, duration: 15, bpm: 120 };
//   window.seek = (t) => { ... };          // czysta funkcja czasu w sekundach, bez stanu między klatkami
//   window.renderAudio = async () => ...;  // opcjonalnie: AudioBuffer z OfflineAudioContext (cała ścieżka)
//
// Użycie (z katalogu repozytorium):
//   node Marketing/_shared/render.mjs Marketing/<film> --frame 3.25   -> <film>/preview/frame-3.250.png
//   node Marketing/_shared/render.mjs Marketing/<film> --beats        -> <film>/preview/beat-NN.png + beats.png
//   node Marketing/_shared/render.mjs Marketing/<film>                -> <film>/out/<film>.mp4 (+ audio.wav)
// Opcje: --out plik.mp4, --fps 60, --sub 3, --shutter 0.5, --workers 4, --from s, --to s, --every s (dla --beats)
import { mkdir, rm, writeFile } from 'node:fs/promises';
import { spawn } from 'node:child_process';
import { once } from 'node:events';
import path from 'node:path';
import { chromium, ffmpeg, runFfmpeg, serve } from './composition.mjs';

const args = process.argv.slice(2);
const flag = (name, fallback) => {
    const index = args.indexOf(`--${name}`);
    if (index === -1) return fallback;
    const value = args[index + 1];
    return value === undefined || value.startsWith('--') ? true : value;
};
const target = args.find((arg, index) => !arg.startsWith('--') && !(args[index - 1] ?? '').match(/^--(out|fps|sub|shutter|workers|from|to|every|frame)$/));
const { server, dir, url } = await serve(target);
const name = path.basename(dir);
const fps = Number(flag('fps', 60));
const sub = Number(flag('sub', 3));
const shutter = Number(flag('shutter', 0.5));
const workers = Number(flag('workers', 4));

const browser = await chromium.launch({ args: ['--autoplay-policy=no-user-gesture-required', '--force-color-profile=srgb'] });

const open = async (viewport) => {
    const context = await browser.newContext({ viewport, deviceScaleFactor: 1, locale: 'pl-PL' });
    const page = await context.newPage();
    page.on('pageerror', (error) => console.error('[page error]', error.message));
    page.on('console', (message) => { if (message.type() === 'error') console.error('[console]', message.text()); });
    await page.goto(url, { waitUntil: 'networkidle' });
    await page.waitForFunction(() => typeof window.seek === 'function' && window.COMP, null, { timeout: 15000 });
    const cdp = await context.newCDPSession(page);
    return { page, cdp };
};

const probe = await open({ width: 1920, height: 1080 });
const comp = await probe.page.evaluate(() => window.COMP);
await probe.page.context().close();
const viewport = { width: comp.width, height: comp.height };
const beat = 60 / (comp.bpm ?? 120);

const seekTo = (page, t) => page.evaluate(async (time) => {
    window.seek(time);
    await document.fonts.ready;
    await new Promise((resolve) => requestAnimationFrame(() => resolve()));
}, t);
const capture = async ({ page, cdp }, t) => {
    await seekTo(page, t);
    const { data } = await cdp.send('Page.captureScreenshot', { format: 'png', optimizeForSpeed: true });
    return Buffer.from(data, 'base64');
};
// Rozgrzewka: przejście po osi czasu ładuje podzbiory fontów i dekoduje obrazy, zanim zacznie się właściwy zapis.
const warm = async (tab) => {
    for (let t = 0; t <= comp.duration; t += beat / 2) await capture(tab, t);
    await tab.page.evaluate(() => Promise.all([...document.images].map((image) => image.decode().catch(() => null))));
};

const preview = path.join(dir, 'preview');

if (flag('frame') !== undefined) {
    const t = Number(flag('frame'));
    const tab = await open(viewport);
    await warm(tab);
    await mkdir(preview, { recursive: true });
    const file = path.join(preview, `frame-${t.toFixed(3)}.png`);
    await writeFile(file, await capture(tab, t));
    console.log(file);
} else if (flag('beats')) {
    const step = Number(flag('every', beat));
    const tab = await open(viewport);
    await warm(tab);
    await rm(preview, { recursive: true, force: true });
    await mkdir(preview, { recursive: true });
    const count = Math.floor(comp.duration / step + 1e-6) + 1;
    for (let index = 0; index < count; index++) {
        const t = Math.min(index * step, comp.duration - 1 / fps);
        await writeFile(path.join(preview, `beat-${String(index).padStart(2, '0')}.png`), await capture(tab, t));
    }
    // Arkusz stykowy: 4 kolumny w poziomie, 6 w pionie; etykieta = numer taktu i czas.
    const columns = comp.width >= comp.height ? 4 : 6;
    const tileWidth = comp.width >= comp.height ? 640 : 360;
    await runFfmpeg(['-y', '-framerate', '1', '-i', path.join(preview, 'beat-%02d.png'), '-vf',
        `scale=${tileWidth}:-2,drawtext=text='%{n} / %{eif\\:n*${Math.round(step * 1000)}\\:d} ms':x=8:y=8:fontsize=20:fontcolor=white:box=1:boxcolor=black@0.6,tile=${columns}x${Math.ceil(count / columns)}`,
        '-frames:v', '1', path.join(preview, 'beats.png')]);
    console.log(path.join(preview, 'beats.png'), `(${count} klatek co ${step.toFixed(3)} s)`);
} else {
    const out = path.resolve(flag('out', path.join(dir, 'out', `${name}.mp4`)));
    await mkdir(path.dirname(out), { recursive: true });
    const from = Number(flag('from', 0));
    const to = Number(flag('to', comp.duration));
    const frames = Math.round((to - from) * fps);

    const tabs = await Promise.all(Array.from({ length: workers }, () => open(viewport)));
    await warm(tabs[0]);
    await Promise.all(tabs.slice(1).map((tab) => capture(tab, 0)));

    // Ścieżka dźwiękowa: kompozycja renderuje AudioBuffer, tutaj powstaje z niego 16-bitowy WAV.
    let wav = null;
    const hasAudio = await tabs[0].page.evaluate(() => typeof window.renderAudio === 'function');
    if (hasAudio) {
        const base64 = await tabs[0].page.evaluate(async () => {
            const buffer = await window.renderAudio();
            const channels = Math.min(2, buffer.numberOfChannels);
            const data = new DataView(new ArrayBuffer(44 + buffer.length * channels * 2));
            const text = (offset, value) => [...value].forEach((char, index) => data.setUint8(offset + index, char.charCodeAt(0)));
            text(0, 'RIFF'); data.setUint32(4, 36 + buffer.length * channels * 2, true); text(8, 'WAVEfmt ');
            data.setUint32(16, 16, true); data.setUint16(20, 1, true); data.setUint16(22, channels, true);
            data.setUint32(24, buffer.sampleRate, true); data.setUint32(28, buffer.sampleRate * channels * 2, true);
            data.setUint16(32, channels * 2, true); data.setUint16(34, 16, true); text(36, 'data');
            data.setUint32(40, buffer.length * channels * 2, true);
            const samples = Array.from({ length: channels }, (_, channel) => buffer.getChannelData(channel));
            for (let index = 0, offset = 44; index < buffer.length; index++) {
                for (let channel = 0; channel < channels; channel++, offset += 2) {
                    const value = Math.max(-1, Math.min(1, samples[channel][index]));
                    data.setInt16(offset, value < 0 ? value * 0x8000 : value * 0x7fff, true);
                }
            }
            let binary = '';
            const bytes = new Uint8Array(data.buffer);
            for (let index = 0; index < bytes.length; index += 0x8000) binary += String.fromCharCode(...bytes.subarray(index, index + 0x8000));
            return btoa(binary);
        });
        wav = path.join(path.dirname(out), 'audio.wav');
        await writeFile(wav, Buffer.from(base64, 'base64'));
    }

    const filters = [];
    if (sub > 1) filters.push(`tmix=frames=${sub}`, `select='eq(mod(n,${sub}),${sub - 1})'`, `setpts=N/(${fps}*TB)`);
    filters.push('scale=out_color_matrix=bt709:out_range=tv', 'format=yuv420p');
    const argv = ['-y', '-f', 'image2pipe', '-framerate', String(fps * sub), '-c:v', 'png', '-i', '-'];
    if (wav) argv.push('-ss', String(from), '-i', wav);
    argv.push('-vf', filters.join(','), '-r', String(fps), '-c:v', 'libx264', '-preset', 'slow', '-crf', '15',
        '-colorspace', 'bt709', '-color_primaries', 'bt709', '-color_trc', 'bt709', '-movflags', '+faststart');
    if (wav) argv.push('-c:a', 'aac', '-b:a', '256k');
    argv.push('-t', String(to - from), out);

    const encoder = spawn(ffmpeg, argv, { stdio: ['pipe', 'ignore', 'pipe'] });
    let log = '';
    encoder.stderr.on('data', (chunk) => { log += chunk; });
    const done = once(encoder, 'close');

    const total = frames * sub;
    const timeOf = (index) => from + (Math.floor(index / sub) + (shutter * (index % sub)) / sub) / fps;
    const started = Date.now();
    for (let index = 0; index < total; index += tabs.length) {
        const batch = tabs.slice(0, Math.min(tabs.length, total - index));
        const images = await Promise.all(batch.map((tab, offset) => capture(tab, timeOf(index + offset))));
        for (const image of images) {
            if (!encoder.stdin.write(image)) await once(encoder.stdin, 'drain');
        }
        if (index % (fps * sub) < tabs.length) console.log(`${(index / sub / fps).toFixed(0)} / ${(to - from).toFixed(0)} s`);
    }
    encoder.stdin.end();
    const [code] = await done;
    if (code !== 0) {
        console.error(log.slice(-3000));
        process.exitCode = 1;
    } else {
        console.log(out, `(${((Date.now() - started) / 1000).toFixed(0)} s renderu)`);
    }
}

await browser.close();
server.close();
