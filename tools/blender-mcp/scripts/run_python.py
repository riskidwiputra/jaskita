"""Menjalankan kode bpy bebas dari server.js (tool run_python)."""
import contextlib
import io
import json
import os
import sys
import traceback

import bmesh
import bpy
import mathutils

RESULT = '@@RESULT@@'


def open_file(path):
    ext = os.path.splitext(path)[1].lower()
    if ext == '.blend':
        bpy.ops.wm.open_mainfile(filepath=path)
        return
    bpy.ops.wm.read_factory_settings(use_empty=True)
    importers = {
        '.glb': lambda: bpy.ops.import_scene.gltf(filepath=path),
        '.gltf': lambda: bpy.ops.import_scene.gltf(filepath=path),
        '.obj': lambda: bpy.ops.wm.obj_import(filepath=path),
        '.fbx': lambda: bpy.ops.import_scene.fbx(filepath=path),
    }
    if ext not in importers:
        raise ValueError(f'Format tidak didukung: {ext}')
    importers[ext]()


def main():
    opts = json.loads(sys.argv[sys.argv.index('--') + 1])
    if opts.get('open'):
        open_file(opts['open'])
    else:
        bpy.ops.wm.read_factory_settings(use_empty=True)

    code = open(opts['code_file'], encoding='utf-8').read()
    buffer = io.StringIO()
    error = None
    with contextlib.redirect_stdout(buffer):
        try:
            exec(compile(code, 'kode-mcp.py', 'exec'), {'bpy': bpy, 'bmesh': bmesh, 'mathutils': mathutils, '__name__': '__main__'})
        except Exception:
            error = traceback.format_exc()

    result = {'ok': error is None, 'stdout': buffer.getvalue()[-20000:]}
    if error:
        result['error'] = error
    else:
        for key in ('save_blend', 'export_glb'):
            path = opts.get(key)
            if not path:
                continue
            os.makedirs(os.path.dirname(path), exist_ok=True)
            if key == 'save_blend':
                bpy.ops.wm.save_as_mainfile(filepath=path)
            else:
                bpy.ops.export_scene.gltf(filepath=path, export_format='GLB', export_apply=True)
            result[key] = path
        result['objects'] = [o.name for o in bpy.context.scene.objects][:200]
    print(RESULT + json.dumps(result))
    if error:
        sys.exit(1)


try:
    main()
except Exception as exc:
    print(RESULT + json.dumps({'ok': False, 'error': f'{exc}\n{traceback.format_exc()}'}))
    sys.exit(1)
