"""Merender file model menjadi PNG untuk diperiksa. Dijalankan oleh server.js."""
import json
import math
import os
import sys
import traceback

import bpy
from mathutils import Vector

RESULT = '@@RESULT@@'


def load(path):
    ext = os.path.splitext(path)[1].lower()
    if ext == '.blend':
        bpy.ops.wm.open_mainfile(filepath=path)
        return
    bpy.ops.wm.read_factory_settings(use_empty=True)
    if ext in ('.glb', '.gltf'):
        bpy.ops.import_scene.gltf(filepath=path)
    elif ext == '.obj':
        bpy.ops.wm.obj_import(filepath=path)
    elif ext == '.fbx':
        bpy.ops.import_scene.fbx(filepath=path)
    else:
        raise ValueError(f'Format tidak didukung: {ext}')


def bounds():
    lo = Vector((1e9, 1e9, 1e9))
    hi = -lo
    for obj in bpy.context.scene.objects:
        if obj.type == 'MESH':
            for corner in obj.bound_box:
                w = obj.matrix_world @ Vector(corner)
                lo = Vector(map(min, lo, w))
                hi = Vector(map(max, hi, w))
    return lo, hi


def main():
    opts = json.loads(sys.argv[sys.argv.index('--') + 1])
    if not os.path.exists(opts['input']):
        raise FileNotFoundError(opts['input'])
    load(opts['input'])
    scene = bpy.context.scene

    for obj in [o for o in scene.objects if o.type in ('CAMERA', 'LIGHT')]:
        bpy.data.objects.remove(obj)

    lo, hi = bounds()
    center = (lo + hi) / 2
    height = max((hi - lo).z, 0.1)

    cam_data = bpy.data.cameras.new('Kamera')
    cam_data.lens = 70
    cam = bpy.data.objects.new('Kamera', cam_data)
    scene.collection.objects.link(cam)
    angle = math.radians(opts.get('angle', 25))
    aspect = opts['width'] / opts['height']
    # Sensor AUTO: lebar sensor dipakai untuk sisi gambar yang terpanjang.
    half = math.atan(cam_data.sensor_width / (2 * cam_data.lens))
    half_v = half if aspect < 1 else math.atan(math.tan(half) / aspect)
    half_h = math.atan(math.tan(half) * aspect) if aspect < 1 else half
    size = hi - lo
    zoom = max(1.0, float(opts.get('zoom', 1)))
    if zoom > 1:
        # perbesar bagian tertentu: focus 0 = kaki, 0.5 = tengah badan, 1 = kepala
        center.z = lo.z + size.z * float(opts.get('focus', 0.5))
        size = Vector((size.x / zoom, size.y, size.z / zoom))
    dist = max(size.z * 0.56 / math.tan(half_v), max(size.x, size.y) * 0.56 / math.tan(half_h)) + (hi - lo).y / 2
    cam.location = center + Vector((math.sin(angle) * dist, -math.cos(angle) * dist, height * 0.06))
    cam.rotation_euler = (center - cam.location).to_track_quat('-Z', 'Y').to_euler()
    scene.camera = cam

    for name, energy, rot in (('Utama', 3.0, (50, 0, 30)), ('Pengisi', 1.0, (60, 0, -60)), ('Tepi', 2.0, (120, 0, 180))):
        light = bpy.data.objects.new(name, bpy.data.lights.new(name, 'SUN'))
        light.data.energy = energy
        light.rotation_euler = [math.radians(x) for x in rot]
        scene.collection.objects.link(light)

    world = scene.world or bpy.data.worlds.new('Dunia')
    scene.world = world
    world.use_nodes = True
    bg = world.node_tree.nodes.get('Background')
    if bg:
        bg.inputs['Color'].default_value = (0.86, 0.87, 0.9, 1)
        bg.inputs['Strength'].default_value = 0.6

    if opts.get('engine') == 'eevee':
        engines = [e.identifier for e in bpy.types.RenderSettings.bl_rna.properties['engine'].enum_items]
        scene.render.engine = 'BLENDER_EEVEE_NEXT' if 'BLENDER_EEVEE_NEXT' in engines else 'BLENDER_EEVEE'
    else:
        scene.render.engine = 'BLENDER_WORKBENCH'
        shading = scene.display.shading
        shading.light = 'STUDIO'
        shading.color_type = 'MATERIAL'
        shading.show_specular_highlight = True
        shading.show_cavity = True
        shading.cavity_type = 'BOTH'
        shading.show_shadows = True
        scene.display.shadow_focus = 0.6

    scene.render.resolution_x = opts['width']
    scene.render.resolution_y = opts['height']
    scene.render.resolution_percentage = 100
    scene.render.film_transparent = False
    scene.render.image_settings.file_format = 'PNG'
    scene.render.filepath = opts['output']
    os.makedirs(os.path.dirname(opts['output']), exist_ok=True)
    bpy.ops.render.render(write_still=True)

    print(RESULT + json.dumps({'ok': True, 'engine': scene.render.engine, 'output': opts['output']}))


try:
    main()
except Exception as exc:
    print(RESULT + json.dumps({'ok': False, 'error': f'{exc}\n{traceback.format_exc()}'}))
    sys.exit(1)
