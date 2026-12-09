#!/usr/bin/env node
/**
 * MCP server Blender untuk JasKita.
 *
 * Menjalankan Blender tanpa jendela (mode background) untuk:
 *  - build_character : karakter manusia realistis (MPFB/MakeHuman CC0) berjas hitam, diekspor .glb
 *  - build_suit      : manekin sederhana berjas hitam per ukuran (tanpa add-on, file kecil)
 *  - render_preview  : membuat gambar PNG dari file .glb supaya hasilnya bisa diperiksa
 *  - run_python      : menjalankan skrip bpy bebas (opsional membuka/menyimpan file)
 *  - blender_status  : mengecek lokasi dan versi Blender
 *
 * Lokasi Blender: env BLENDER_PATH, /Applications/Blender.app, ~/Applications/Blender.app, atau `blender` di PATH.
 * Path relatif dihitung dari PROJECT_ROOT (default: dua folder di atas folder ini, yaitu root project Laravel).
 */
import { McpServer } from '@modelcontextprotocol/sdk/server/mcp.js';
import { StdioServerTransport } from '@modelcontextprotocol/sdk/server/stdio.js';
import { z } from 'zod';
import { spawn, execFileSync } from 'node:child_process';
import { existsSync, mkdtempSync, readFileSync, rmSync, statSync, writeFileSync } from 'node:fs';
import { homedir, tmpdir } from 'node:os';
import { dirname, isAbsolute, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const HERE = dirname(fileURLToPath(import.meta.url));
const PROJECT_ROOT = resolve(process.env.PROJECT_ROOT || join(HERE, '..', '..'));
const SCRIPTS = join(HERE, 'scripts');
const RESULT_MARK = '@@RESULT@@';
const SIZES = ['S', 'M', 'L', 'XL', 'XXL', 'XXXL'];

function findBlender() {
    const candidates = [
        process.env.BLENDER_PATH,
        '/Applications/Blender.app/Contents/MacOS/Blender',
        join(homedir(), 'Applications/Blender.app/Contents/MacOS/Blender'),
    ].filter(Boolean);
    for (const path of candidates) if (existsSync(path)) return path;
    try {
        return execFileSync('/usr/bin/which', ['blender'], { encoding: 'utf8' }).trim() || null;
    } catch {
        return null;
    }
}

const NOT_FOUND =
    'Blender tidak ditemukan. Pasang Blender 4.5 LTS (Mac Intel: versi macOS Intel/x64) ke /Applications, ' +
    'atau set env BLENDER_PATH ke file Blender.app/Contents/MacOS/Blender.';

const projectPath = (path) => (isAbsolute(path) ? path : join(PROJECT_ROOT, path));

/** Jalankan Blender di background dengan skrip Python; argumen dikirim sebagai JSON setelah "--". */
function runBlender(script, args = {}, timeoutSec = 300, { factory = true } = {}) {
    const blender = findBlender();
    if (!blender) return Promise.reject(new Error(NOT_FOUND));

    return new Promise((resolvePromise, reject) => {
        // factory=false memuat add-on pengguna (MPFB) dan preferensi Blender.
        const flags = factory ? ['-b', '--factory-startup'] : ['-b'];
        const child = spawn(blender, [...flags, '-noaudio', '--python-exit-code', '1', '--python', script, '--', JSON.stringify(args)], {
            cwd: PROJECT_ROOT,
            stdio: ['ignore', 'pipe', 'pipe'],
        });
        let out = '';
        let err = '';
        child.stdout.on('data', (d) => (out += d));
        child.stderr.on('data', (d) => (err += d));
        const timer = setTimeout(() => {
            child.kill('SIGKILL');
            reject(new Error(`Blender berhenti paksa setelah ${timeoutSec} detik.\n${tail(out + err)}`));
        }, timeoutSec * 1000);
        child.on('error', (e) => {
            clearTimeout(timer);
            reject(e);
        });
        child.on('close', (code) => {
            clearTimeout(timer);
            const line = out.split('\n').reverse().find((l) => l.startsWith(RESULT_MARK));
            const result = line ? JSON.parse(line.slice(RESULT_MARK.length)) : null;
            const log = out
                .split('\n')
                .filter((l) => !l.startsWith(RESULT_MARK))
                .join('\n');
            if (code !== 0 || !result || result.ok === false) {
                reject(new Error(`Blender gagal (kode ${code}).\n${result?.error ? result.error + '\n' : ''}${tail(log + '\n' + err)}`));
            } else {
                resolvePromise({ result, log });
            }
        });
    });
}

const tail = (text, lines = 40) => text.trim().split('\n').slice(-lines).join('\n');
const text = (value) => ({ type: 'text', text: typeof value === 'string' ? value : JSON.stringify(value, null, 2) });
const fail = (error) => ({ isError: true, content: [text(error.message || String(error))] });

const server = new McpServer({ name: 'jaskita-blender', version: '1.0.0' });

server.registerTool(
    'blender_status',
    {
        title: 'Status Blender',
        description: 'Cek apakah Blender terpasang, lokasinya, versinya, dan folder project yang dipakai.',
        inputSchema: {},
    },
    async () => {
        const blender = findBlender();
        if (!blender) return { content: [text({ installed: false, message: NOT_FOUND, projectRoot: PROJECT_ROOT })] };
        let version = 'tidak diketahui';
        try {
            version = execFileSync(blender, ['-b', '--factory-startup', '--version'], { encoding: 'utf8', timeout: 60000 }).split('\n').find((l) => l.startsWith('Blender')) || version;
        } catch {}
        return { content: [text({ installed: true, path: blender, version, projectRoot: PROJECT_ROOT })] };
    },
);

server.registerTool(
    'build_character',
    {
        title: 'Buat karakter berjas',
        description:
            'Membuat karakter manusia realistis (add-on MPFB + aset MakeHuman CC0) memakai jas hitam, kemeja putih, ' +
            'dasi hitam (pria), celana hitam, dan sepatu hitam, berdiri dengan tangan di samping badan. Karakter umum, ' +
            'tidak meniru wajah orang sungguhan. Bentuk badan mengikuti ukuran jas. Diekspor .glb dengan tekstur WebP. ' +
            'Objek: Badan, Jas, Sepatu, Mata, Alis, BuluMata, Rambut.',
        inputSchema: {
            gender: z.enum(['pria', 'wanita']),
            size: z.enum(SIZES).default('M').describe('Ukuran jas; menentukan berat/tinggi badan karakter'),
            texture: z.number().int().min(256).max(2048).default(1024).describe('Ukuran maksimum tekstur (px)'),
            finger_curl: z.number().min(0).max(45).default(14).describe('Lengkung jari tambahan (derajat per ruas)'),
            draco: z.boolean().default(false).describe('Kompres Draco (three.js perlu DRACOLoader)'),
            output: z.string().optional().describe('Path .glb; default public/models/karakter-<gender>-<size>.glb'),
            blend: z.string().optional().describe('Opsional: simpan juga .blend'),
        },
    },
    async (args) => {
        try {
            const output = projectPath(args.output || `public/models/karakter-${args.gender}-${args.size.toLowerCase()}.glb`);
            const { result } = await runBlender(
                join(SCRIPTS, 'build_character.py'),
                { ...args, output, blend: args.blend ? projectPath(args.blend) : null },
                900,
                { factory: false },
            );
            return { content: [text(result)] };
        } catch (error) {
            return fail(error);
        }
    },
);

server.registerTool(
    'build_suit',
    {
        title: 'Buat model jas',
        description:
            'Membuat model 3D manekin berjas hitam sesuai ukuran JasKita lalu mengekspor .glb (glTF biner) untuk landing page. ' +
            'Ukuran mengikuti tabel jas pria/wanita (lebar dada & panjang badan); boleh diganti angka sendiri. ' +
            'Objek di file: Manekin, Jas, Kemeja, Dasi (hanya pria), Bawahan (celana/rok), Sepatu — supaya bisa disembunyikan di three.js.',
        inputSchema: {
            gender: z.enum(['pria', 'wanita']).describe('Jas pria atau jas wanita'),
            size: z.enum(SIZES).default('M').describe('Ukuran dari tabel'),
            lebar_dada: z.number().min(60).max(160).optional().describe('Lebar dada (cm), mengganti angka tabel'),
            panjang_badan: z.number().min(40).max(110).optional().describe('Panjang jas (cm), mengganti angka tabel'),
            bottom: z.enum(['celana', 'rok']).optional().describe('Bawahan; default celana untuk pria, rok untuk wanita'),
            tie: z.boolean().optional().describe('Pakai dasi; default ya untuk pria, tidak untuk wanita'),
            detail: z.number().int().min(0).max(2).default(1).describe('Tingkat kehalusan (subdivision). 0 paling ringan'),
            draco: z.boolean().default(false).describe('Kompres Draco (file lebih kecil, tapi three.js perlu DRACOLoader)'),
            output: z.string().optional().describe('Path .glb; default public/models/jas-<gender>-<size>.glb'),
            blend: z.string().optional().describe('Opsional: simpan juga file .blend di path ini untuk diedit manual'),
        },
    },
    async (args) => {
        try {
            const output = projectPath(args.output || `public/models/jas-${args.gender}-${args.size.toLowerCase()}.glb`);
            const { result } = await runBlender(join(SCRIPTS, 'build_suit.py'), {
                ...args,
                output,
                blend: args.blend ? projectPath(args.blend) : null,
            });
            return { content: [text(result)] };
        } catch (error) {
            return fail(error);
        }
    },
);

server.registerTool(
    'render_preview',
    {
        title: 'Gambar pratinjau',
        description:
            'Merender file .glb/.gltf/.blend menjadi PNG dan mengembalikan gambarnya. engine "workbench" cepat (warna rata), ' +
            '"eevee" lebih realistis tapi lebih lama.',
        inputSchema: {
            input: z.string().describe('Path file model (.glb, .gltf, atau .blend)'),
            output: z.string().optional().describe('Path PNG; default di folder sementara'),
            angle: z.number().default(25).describe('Sudut kamera mengelilingi model (derajat, 0 = depan)'),
            zoom: z.number().min(1).max(10).default(1).describe('Perbesaran (1 = seluruh model)'),
            focus: z.number().min(0).max(1).default(0.5).describe('Titik fokus saat zoom: 0 = kaki, 1 = kepala'),
            engine: z.enum(['workbench', 'eevee']).default('workbench'),
            width: z.number().int().min(128).max(2048).default(640),
            height: z.number().int().min(128).max(2048).default(900),
        },
    },
    async (args) => {
        const tempDir = args.output ? null : mkdtempSync(join(tmpdir(), 'jaskita-render-'));
        try {
            const output = args.output ? projectPath(args.output) : join(tempDir, 'preview.png');
            const { result } = await runBlender(join(SCRIPTS, 'render_preview.py'), { ...args, input: projectPath(args.input), output });
            const data = readFileSync(output).toString('base64');
            return {
                content: [{ type: 'image', data, mimeType: 'image/png' }, text({ ...result, output: args.output ? output : '(sementara, sudah dihapus)' })],
            };
        } catch (error) {
            return fail(error);
        } finally {
            if (tempDir) rmSync(tempDir, { recursive: true, force: true });
        }
    },
);

server.registerTool(
    'run_python',
    {
        title: 'Jalankan skrip Blender',
        description:
            'Menjalankan kode Python (bpy) di Blender background. Bisa membuka file dulu (open: .blend/.glb/.gltf/.obj/.fbx), ' +
            'lalu menyimpan (.blend) dan/atau mengekspor .glb. Teks yang di-print dikembalikan. Kode berjalan dengan akses penuh ke komputer.',
        inputSchema: {
            code: z.string().describe('Kode Python; modul bpy, bmesh, mathutils sudah diimpor'),
            open: z.string().optional().describe('File yang dibuka/diimpor sebelum kode dijalankan'),
            save_blend: z.string().optional().describe('Simpan hasil ke .blend'),
            export_glb: z.string().optional().describe('Ekspor hasil ke .glb'),
            timeout: z.number().int().min(10).max(1800).default(300).describe('Batas waktu (detik)'),
        },
    },
    async (args) => {
        const tempDir = mkdtempSync(join(tmpdir(), 'jaskita-py-'));
        try {
            const codeFile = join(tempDir, 'code.py');
            writeFileSync(codeFile, args.code);
            const { result, log } = await runBlender(
                join(SCRIPTS, 'run_python.py'),
                {
                    code_file: codeFile,
                    open: args.open ? projectPath(args.open) : null,
                    save_blend: args.save_blend ? projectPath(args.save_blend) : null,
                    export_glb: args.export_glb ? projectPath(args.export_glb) : null,
                },
                args.timeout,
            );
            return { content: [text(result), text(`Output:\n${tail(result.stdout || log, 200) || '(kosong)'}`)] };
        } catch (error) {
            return fail(error);
        } finally {
            rmSync(tempDir, { recursive: true, force: true });
        }
    },
);

server.registerTool(
    'model_info',
    {
        title: 'Info file model',
        description: 'Ukuran file .glb di disk tanpa membuka Blender (untuk mengecek apakah terlalu berat untuk website).',
        inputSchema: { path: z.string() },
    },
    async ({ path }) => {
        const full = projectPath(path);
        if (!existsSync(full)) return fail(new Error(`File tidak ada: ${full}`));
        const bytes = statSync(full).size;
        return { content: [text({ path: full, bytes, kb: Math.round(bytes / 102.4) / 10 })] };
    },
);

await server.connect(new StdioServerTransport());
