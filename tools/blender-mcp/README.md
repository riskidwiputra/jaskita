# Blender MCP JasKita

Server MCP yang menjalankan Blender tanpa jendela untuk membuat model jas hitam JasKita (`.glb`) dan gambar pratinjaunya.

## Persiapan

1. Pasang **Blender 4.5 LTS** ke `/Applications` (Mac Intel: pilih versi *macOS Intel*). Lokasi lain: set `BLENDER_PATH`.
2. `cd tools/blender-mcp && npm install`
3. Server sudah terdaftar di `.mcp.json` (root project). Buka ulang sesi Claude Code lalu setujui server `blender`.

## Tool

| Tool | Fungsi |
| --- | --- |
| `blender_status` | Cek Blender terpasang dan versinya |
| `build_suit` | Model manekin berjas per ukuran (pria/wanita, S–XXXL atau lebar dada & panjang badan sendiri) → `public/models/jas-<gender>-<size>.glb` |
| `render_preview` | Render `.glb`/`.blend` menjadi PNG (workbench cepat, eevee realistis) |
| `run_python` | Jalankan kode `bpy` bebas, opsional buka file lalu simpan `.blend`/ekspor `.glb` |
| `model_info` | Ukuran file model di disk |

Objek di `.glb`: `Manekin`, `Jas`, `Kemeja`, `Dasi` (pria), `Bawahan`, `Sepatu`, sehingga bagian tertentu bisa disembunyikan di three.js dengan `getObjectByName`.
