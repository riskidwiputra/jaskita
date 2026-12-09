"""
Karakter manusia realistis (MPFB/MakeHuman, aset CC0) berjas hitam JasKita, diekspor ke .glb.

Dijalankan oleh server.js TANPA --factory-startup, karena add-on MPFB harus aktif:
  blender -b --python build_character.py -- '<json>'

Karakter dibuat umum (tidak meniru wajah orang sungguhan). Jas, kemeja, dasi, dan sepatu diwarnai ulang
menjadi hitam/putih, pose tangan diturunkan ke samping badan, tekstur diperkecil supaya ringan di web.
"""
import json
import math
import os
import sys
import traceback

import addon_utils
import bpy
import numpy as np
from mathutils import Matrix, Vector

RESULT = '@@RESULT@@'
MPFB = 'bl_ext.user_default.mpfb'

# Ukuran jas -> bentuk badan (macro MakeHuman 0..1). Badan makin besar untuk ukuran besar.
BUILD = {'S': (0.40, 0.55), 'M': (0.48, 0.58), 'L': (0.56, 0.60), 'XL': (0.64, 0.60), 'XXL': (0.72, 0.58), 'XXXL': (0.80, 0.55)}
HEIGHT = {'pria': {'S': 0.45, 'M': 0.52, 'L': 0.58, 'XL': 0.64, 'XXL': 0.68, 'XXXL': 0.72},
          'wanita': {'S': 0.40, 'M': 0.46, 'L': 0.52, 'XL': 0.56, 'XXL': 0.60, 'XXXL': 0.64}}

LOOK = {
    'pria': dict(gender=1.0, skin='young_asian_male/young_asian_male.mhmat', hair='short02/short02.mhclo',
                 eyebrows='eyebrow001/eyebrow001.mhclo', suit='male_elegantsuit01/male_elegantsuit01.mhclo',
                 shoes='shoes06/shoes06.mhclo'),
    'wanita': dict(gender=0.0, skin='young_asian_female/young_asian_female.mhmat', hair='ponytail01/ponytail01.mhclo',
                   eyebrows='eyebrow009/eyebrow009.mhclo', suit='female_elegantsuit01/female_elegantsuit01.mhclo',
                   shoes='shoes03/shoes03.mhclo'),
}


def log(*args):
    print('[karakter]', *args, flush=True)


def clear_scene():
    for obj in list(bpy.data.objects):
        bpy.data.objects.remove(obj)


def create_human(opts):
    from bl_ext.user_default.mpfb.services.humanservice import HumanService

    gender = opts['gender']
    size = opts.get('size', 'M')
    look = LOOK[gender]
    weight, muscle = BUILD[size]
    info = {
        'name': 'Karakter',
        'phenotype': {
            'gender': look['gender'], 'age': 0.5, 'muscle': muscle, 'weight': weight,
            'proportions': 0.65, 'height': HEIGHT[gender][size], 'cupsize': 0.5, 'firmness': 0.5,
            'race': {'asian': 0.85, 'caucasian': 0.1, 'african': 0.05},
        },
        'rig': 'default',
        'eyes': 'low-poly/low-poly.mhclo',
        'eyebrows': look['eyebrows'],
        'eyelashes': 'eyelashes01/eyelashes01.mhclo',
        'hair': look['hair'],
        'teeth': '', 'tongue': '', 'proxy': '',
        'clothes': [look['suit'], look['shoes']],
        'skin_mhmat': look['skin'],
        'skin_material_type': 'MAKESKIN',
        'eyes_material_type': 'MAKESKIN',
        'clothes_material_type': 'MAKESKIN',
        'eyes_material_settings': {}, 'skin_material_settings': {},
        'targets': [], 'alternative_materials': {}, 'color_adjustments': {},
    }
    settings = HumanService.get_default_deserialization_settings()
    settings.update(subdiv_levels=0, override_clothes_model='MAKESKIN', override_eyes_model='MAKESKIN')
    return HumanService.deserialize_from_dict(info, settings)


# ---------------------------------------------------------------- pose

def _world(armature, bone):
    return armature.matrix_world @ bone.matrix


def _apply_world_rotation(armature, bone, rotation, pivot):
    """Putar pose bone dengan rotasi (Matrix 3x3) di ruang dunia, berporos di titik pivot."""
    m = Matrix.Translation(pivot) @ rotation.to_4x4() @ Matrix.Translation(-pivot) @ _world(armature, bone)
    bone.matrix = armature.matrix_world.inverted() @ m
    bpy.context.view_layer.update()


def _aim(armature, name, direction):
    """Arahkan sumbu panjang (Y) tulang ke arah dunia tertentu."""
    bone = armature.pose.bones.get(name)
    if bone is None:
        return None
    m = _world(armature, bone)
    current = m.col[1].xyz.normalized()
    _apply_world_rotation(armature, bone, current.rotation_difference(Vector(direction).normalized()).to_matrix(), m.translation.copy())
    return bone


def pose_arms(armature, finger_curl=14.0):
    """Pose berdiri santai seperti foto katalog: lengan lurus di samping badan, siku sedikit menekuk,
    telapak menghadap paha (ibu jari ke depan), jari melengkung santai.
    Rig default MPFB: lengan bawah di pose dasarnya menekuk ke depan, jadi setiap ruas diarahkan ulang."""
    bpy.context.view_layer.update()
    for side, sx in (('L', 1), ('R', -1)):
        _aim(armature, f'upperarm01.{side}', (0.10 * sx, 0.02, -1))
        _aim(armature, f'lowerarm01.{side}', (0.03 * sx, -0.14, -1))
        _aim(armature, f'wrist.{side}', (0.0, -0.08, -1))

        # Putar lengan bawah pada sumbunya sampai garis kelingking->telunjuk mengarah ke depan (-Y):
        # telapak menghadap paha, punggung tangan menghadap ke luar.
        fore = armature.pose.bones.get(f'lowerarm01.{side}')
        index = armature.pose.bones.get(f'finger2-1.{side}')
        pinky = armature.pose.bones.get(f'finger5-1.{side}')
        if fore and index and pinky:
            for _ in range(3):  # beberapa iterasi kecil supaya tepat walau sumbunya miring
                axis = _world(armature, fore).col[1].xyz.normalized()
                across = _world(armature, index).translation - _world(armature, pinky).translation
                across -= axis * across.dot(axis)
                target = Vector((0, -1, 0)) - axis * Vector((0, -1, 0)).dot(axis)
                if across.length < 1e-6 or target.length < 1e-6:
                    break
                angle = across.normalized().angle(target.normalized())
                sign = 1 if across.cross(target).dot(axis) > 0 else -1
                _apply_world_rotation(armature, fore, Matrix.Rotation(sign * angle, 3, axis), _world(armature, fore).translation.copy())

        # Jari melengkung santai ke arah telapak, ibu jari sedikit saja.
        palm_in = Vector((-sx, 0, 0))  # arah telapak (ke paha)
        for finger in range(1, 6):
            for joint in range(1, 4):
                bone = armature.pose.bones.get(f'finger{finger}-{joint}.{side}')
                if bone is None:
                    continue
                m = _world(armature, bone)
                along = m.col[1].xyz.normalized()
                axis = along.cross(palm_in)
                if axis.length < 1e-6:
                    continue
                curl = finger_curl * (0.45 if finger == 1 else 1.0) * (1.0 + 0.25 * (joint - 1))
                _apply_world_rotation(armature, bone, Matrix.Rotation(math.radians(curl), 3, axis.normalized()), m.translation.copy())


def bake_pose(armature):
    """Terapkan shape key, mask, dan armature ke mesh lalu hapus rig: hasilnya mesh statis yang ringan."""
    for obj in [o for o in bpy.data.objects if o.type == 'MESH']:
        bpy.context.view_layer.objects.active = obj
        for o in bpy.context.selected_objects:
            o.select_set(False)
        obj.select_set(True)
        if obj.data.shape_keys:
            obj.shape_key_add(name='hasil', from_mix=True)
            keys = obj.data.shape_keys.key_blocks
            final = keys['hasil']
            coords = [v.co.copy() for v in final.data]
            obj.shape_key_clear()
            for v, co in zip(obj.data.vertices, coords):
                v.co = co
        for mod in list(obj.modifiers):
            if mod.type in ('MASK', 'ARMATURE', 'SUBSURF'):
                if mod.type == 'SUBSURF' and mod.levels == 0:
                    obj.modifiers.remove(mod)
                    continue
                try:
                    bpy.ops.object.modifier_apply(modifier=mod.name)
                except RuntimeError as exc:
                    log('modifier gagal diterapkan', obj.name, mod.name, exc)
                    obj.modifiers.remove(mod)
        world = obj.matrix_world.copy()
        obj.parent = None
        obj.matrix_world = world
    bpy.data.objects.remove(armature)


# ---------------------------------------------------------------- warna & tekstur

def principled(mat):
    if not mat or not mat.use_nodes:
        return None
    return next((n for n in mat.node_tree.nodes if n.type == 'BSDF_PRINCIPLED'), None)


def base_image_node(mat):
    bsdf = principled(mat)
    if bsdf is None or not bsdf.inputs['Base Color'].is_linked:
        return None
    node = bsdf.inputs['Base Color'].links[0].from_node
    # cari node gambar di hulu
    stack = [node]
    while stack:
        n = stack.pop()
        if n.type == 'TEX_IMAGE' and n.image:
            return n
        for inp in n.inputs:
            stack.extend(link.from_node for link in inp.links)
    return None


def image_array(img):
    """Piksel gambar sebagai array (tinggi, lebar, 4); baris 0 = bawah gambar."""
    w, h = img.size
    px = np.empty(w * h * 4, dtype=np.float32)
    img.pixels.foreach_get(px)
    return px.reshape(h, w, 4)


def recolor_image(node, fn, name):
    """Salin gambar (file aset di disk tidak diubah), lalu ubah pikselnya dengan fn(array) -> array."""
    src = node.image
    arr = fn(image_array(src))
    h, w = arr.shape[:2]
    # Gambar baru (bukan salinan file) supaya pack() menyimpan piksel hasil ubahan, bukan file aslinya.
    img = bpy.data.images.new(name, w, h, alpha=True)
    img.colorspace_settings.name = src.colorspace_settings.name
    img.pixels.foreach_set(arr.astype(np.float32).ravel())
    img.pack()
    node.image = img


def luminance(arr):
    return arr[..., 0] * 0.2126 + arr[..., 1] * 0.7152 + arr[..., 2] * 0.0722


def to_black(strength=0.18, floor=0.012):
    """Kain hitam: detail terang-gelap kain dipertahankan, warnanya dibuang."""
    def fn(arr):
        out = arr.copy()
        v = floor + luminance(arr) * strength
        out[..., 0] = out[..., 1] = out[..., 2] = v
        return out
    return fn


def suit_colors(arr):
    """Tekstur jas MakeHuman: kain abu-abu -> hitam, kemeja/manset tetap putih, dasi bergaris -> hitam polos."""
    h, w = arr.shape[:2]
    r, g, b = arr[..., 0], arr[..., 1], arr[..., 2]
    lum = luminance(arr)
    sat = arr[..., :3].max(axis=2) - arr[..., :3].min(axis=2)
    white = (lum > 0.45) & (sat < 0.12)

    # Dasi: area kecil di atas tengah tekstur (koordinat untuk tekstur 2048, diskalakan).
    k = w / 2048
    x0, x1, y0, y1 = int(715 * k), int(870 * k), int(150 * k), int(400 * k)
    # Garis dasi miring, jadi batas kiri/kanan diambil dari baris-baris di sekitarnya (jendela +-win baris).
    spans = {}
    for y_top in range(y0, y1):
        row = h - 1 - y_top
        blue = np.nonzero((b[row, x0:x1] > r[row, x0:x1] + 0.04) & (sat[row, x0:x1] > 0.06))[0]
        if blue.size >= 2:
            spans[y_top] = (blue.min(), blue.max())
    tie = np.zeros_like(white)
    win = max(2, int(7 * k))
    for y_top in range(y0, y1):
        near = [spans[y] for y in range(y_top - win, y_top + win + 1) if y in spans]
        if y_top in spans and near:
            lo = min(n[0] for n in near)
            hi = max(n[1] for n in near)
            tie[h - 1 - y_top, x0 + lo: x0 + hi + 1] = True
    white &= ~tie

    out = to_black(0.16)(arr)
    v = 0.8 + lum * 0.18
    out[..., 0] = np.where(white, v, out[..., 0])
    out[..., 1] = np.where(white, v, out[..., 1])
    out[..., 2] = np.where(white, v * 0.985, out[..., 2])
    # dasi sedikit lebih mengkilap-gelap dari kain jas
    for c in range(3):
        out[..., c] = np.where(tie, 0.01 + lum * 0.08, out[..., c])
    return out


def hair_black(arr):
    out = arr.copy()
    v = 0.012 + luminance(arr) * 0.06
    out[..., 0] = out[..., 1] = out[..., 2] = v
    return out


def skin_tone(arr):
    """Kulit sawo matang: sedikit lebih gelap dan hangat dari tekstur dasar."""
    out = arr.copy()
    out[..., 0] *= 0.93
    out[..., 1] *= 0.80
    out[..., 2] *= 0.68
    return out


def set_flat(mat, rgb, roughness=None):
    bsdf = principled(mat)
    if bsdf is None:
        return
    for link in list(bsdf.inputs['Base Color'].links):
        mat.node_tree.links.remove(link)
    bsdf.inputs['Base Color'].default_value = (*rgb, 1)
    if roughness is not None:
        for link in list(bsdf.inputs['Roughness'].links):
            mat.node_tree.links.remove(link)
        bsdf.inputs['Roughness'].default_value = roughness


def restyle(gender):
    """Jas & celana hitam, kemeja putih, dasi hitam polos, sepatu hitam mengkilap, rambut hitam, kulit sawo matang."""
    for obj in [o for o in bpy.data.objects if o.type == 'MESH']:
        kind = obj.name.lower()
        for slot in obj.material_slots:
            mat = slot.material
            node = base_image_node(mat) if mat else None
            bsdf = principled(mat)
            if node is None or bsdf is None:
                continue
            if 'elegantsuit' in kind:
                recolor_image(node, suit_colors if gender == 'pria' else to_black(0.16), f'{mat.name}-hitam')
                bsdf.inputs['Roughness'].default_value = 0.8
            elif 'shoes' in kind:
                recolor_image(node, to_black(0.12, 0.008), f'{mat.name}-hitam')
                bsdf.inputs['Roughness'].default_value = 0.22
            elif kind.endswith('.body'):
                recolor_image(node, skin_tone, f'{mat.name}-kulit')
                bsdf.inputs['Roughness'].default_value = 0.55
            elif any(k in kind for k in ('short', 'ponytail', 'bob', 'long', 'braid', 'eyebrow')):
                recolor_image(node, hair_black, f'{mat.name}-hitam')


CUTOUT = ('short', 'ponytail', 'bob', 'long', 'braid', 'afro', 'eyebrow', 'eyelash')


def prepare_materials():
    """Material MPFB -> material glTF yang bersih: tekstur langsung ke Base Color (tanpa node Mix),
    bagian pejal tanpa alpha, rambut/alis/bulu mata memakai alpha mask (MASK) yang aman di three.js."""
    for obj in [o for o in bpy.data.objects if o.type == 'MESH']:
        cutout = any(k in obj.name.lower() for k in CUTOUT)
        for slot in obj.material_slots:
            mat = slot.material
            bsdf = principled(mat)
            if bsdf is None:
                continue
            tree = mat.node_tree
            tex = base_image_node(mat)
            for link in list(bsdf.inputs['Base Color'].links) + list(bsdf.inputs['Alpha'].links):
                tree.links.remove(link)
            for node in [n for n in tree.nodes if n.type == 'MIX_RGB']:
                tree.nodes.remove(node)
            if tex:
                tree.links.new(tex.outputs['Color'], bsdf.inputs['Base Color'])
            if cutout and tex:
                gt = tree.nodes.new('ShaderNodeMath')
                gt.operation = 'GREATER_THAN'
                gt.inputs[1].default_value = 0.4
                tree.links.new(tex.outputs['Alpha'], gt.inputs[0])
                tree.links.new(gt.outputs[0], bsdf.inputs['Alpha'])
                mat.surface_render_method = 'DITHERED'
                mat.use_backface_culling = False
            else:
                bsdf.inputs['Alpha'].default_value = 1.0
                mat.surface_render_method = 'DITHERED'
                mat.use_backface_culling = True
            if 'Specular IOR Level' in bsdf.inputs and 'body' not in obj.name.lower():
                bsdf.inputs['Specular IOR Level'].default_value = 0.3


def shrink_images(max_size):
    for img in bpy.data.images:
        if img.size[0] > max_size or img.size[1] > max_size:
            scale = max_size / max(img.size)
            img.scale(max(1, int(img.size[0] * scale)), max(1, int(img.size[1] * scale)))
            if img.packed_file is None:
                img.pack()


def stats():
    verts = tris = 0
    for obj in bpy.context.scene.objects:
        if obj.type == 'MESH':
            verts += len(obj.data.vertices)
            obj.data.calc_loop_triangles()
            tris += len(obj.data.loop_triangles)
    return {'vertices': verts, 'triangles': tris}


def rename_parts():
    """Nama objek yang mudah dipakai di three.js."""
    names = {'body': 'Badan', 'elegantsuit': 'Jas', 'shoes': 'Sepatu', 'low-poly': 'Mata', 'eyebrow': 'Alis', 'eyelashes': 'BuluMata'}
    for obj in list(bpy.data.objects):
        low = obj.name.lower()
        for key, name in names.items():
            if key in low:
                obj.name = name
                break
        else:
            if obj.type == 'MESH':
                obj.name = 'Rambut'


def main():
    opts = json.loads(sys.argv[sys.argv.index('--') + 1])
    addon_utils.enable(MPFB, default_set=True)
    clear_scene()

    body = create_human(opts)
    armature = body.parent if body.parent and body.parent.type == 'ARMATURE' else next(
        (o for o in bpy.data.objects if o.type == 'ARMATURE'), None)
    if armature:
        pose_arms(armature, float(opts.get('finger_curl', 14)))
        bake_pose(armature)

    restyle(opts['gender'])
    prepare_materials()
    shrink_images(int(opts.get('texture', 1024)))
    rename_parts()

    info = {'gender': opts['gender'], 'size': opts.get('size', 'M'), **stats()}
    out = opts['output']
    os.makedirs(os.path.dirname(out), exist_ok=True)
    bpy.ops.export_scene.gltf(
        filepath=out,
        export_format='GLB',
        export_apply=True,
        export_yup=True,
        export_cameras=False,
        export_lights=False,
        export_image_format=opts.get('image_format', 'WEBP'),
        export_jpeg_quality=80,
        export_draco_mesh_compression_enable=bool(opts.get('draco')),
    )
    info['output'] = out
    info['kb'] = round(os.path.getsize(out) / 1024, 1)
    if opts.get('blend'):
        os.makedirs(os.path.dirname(opts['blend']), exist_ok=True)
        bpy.ops.wm.save_as_mainfile(filepath=opts['blend'])
        info['blend'] = opts['blend']
    print(RESULT + json.dumps({'ok': True, **info}))


try:
    main()
except Exception as exc:
    print(RESULT + json.dumps({'ok': False, 'error': f'{exc}\n{traceback.format_exc()}'}))
    sys.exit(1)
