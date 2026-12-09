"""
Membuat manekin berjas hitam JasKita sesuai ukuran, lalu mengekspor .glb.

Dijalankan oleh server.js:  blender -b --factory-startup --python build_suit.py -- '<json>'
Satuan meter, sumbu Z ke atas, model menghadap -Y (exporter glTF mengubahnya ke Y-up).
"""
import json
import math
import os
import sys
import traceback

import bmesh
import bpy
from mathutils import Vector

RESULT = '@@RESULT@@'

# Tabel ukuran JasKita: (lebar dada cm, panjang badan cm) = titik tengah rentang.
CHART = {
    'pria': {'S': (94, 69), 'M': (99.5, 71), 'L': (105.5, 73), 'XL': (111.5, 75), 'XXL': (117.5, 77), 'XXXL': (123.5, 79)},
    'wanita': {'S': (86, 59), 'M': (91.5, 61), 'L': (97.5, 63), 'XL': (103.5, 65), 'XXL': (109.5, 67), 'XXXL': (115.5, 69)},
}

# Proporsi badan (meter dari lantai).
BODY = {
    'pria': dict(neck=1.52, shoulder=1.46, chest=1.32, waist=1.10, hip=0.98, crotch=0.80, wrist=0.86,
                 shoulder_w=1.20, waist_taper=0.90, neck_r=0.056, head=1.665),
    'wanita': dict(neck=1.43, shoulder=1.375, chest=1.25, waist=1.05, hip=0.93, crotch=0.76, wrist=0.82,
                   shoulder_w=1.12, waist_taper=0.80, neck_r=0.048, head=1.575),
}

SEGMENTS = 40


# ---------------------------------------------------------------- bahan

def srgb_to_linear(c):
    return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4


def material(name, hex_color, roughness=0.8, metallic=0.0, sheen=0.0):
    mat = bpy.data.materials.new(name)
    mat.use_nodes = True
    bsdf = mat.node_tree.nodes.get('Principled BSDF')
    rgb = [srgb_to_linear(int(hex_color[i:i + 2], 16) / 255) for i in (1, 3, 5)]
    bsdf.inputs['Base Color'].default_value = (*rgb, 1)
    bsdf.inputs['Roughness'].default_value = roughness
    bsdf.inputs['Metallic'].default_value = metallic
    if sheen and 'Sheen Weight' in bsdf.inputs:
        bsdf.inputs['Sheen Weight'].default_value = sheen
    mat.diffuse_color = (*rgb, 1)  # dipakai pratinjau workbench
    return mat


# ---------------------------------------------------------------- bentuk dasar

def new_object(name, bm, mat, parent, smooth=True, subdiv=0):
    mesh = bpy.data.meshes.new(name)
    bm.to_mesh(mesh)
    bm.free()
    if smooth:
        for poly in mesh.polygons:
            poly.use_smooth = True
    mesh.materials.append(mat)
    obj = bpy.data.objects.new(name, mesh)
    bpy.context.scene.collection.objects.link(obj)
    obj.parent = parent
    if subdiv:
        mod = obj.modifiers.new('Halus', 'SUBSURF')
        mod.levels = mod.render_levels = subdiv
    return obj


def loft(rings, cap_bottom=True, cap_top=True, segments=SEGMENTS, support=0.006):
    """Tabung dari cincin elips. rings: [(center Vector, axis Vector, rx, ry)], rx ke arah X lokal, ry ke arah depan.
    Cincin penahan tipis di kedua ujung menjaga tepi tetap tegas setelah subdivision."""
    if support and len(rings) >= 2:
        def near(r0, r1):
            c0, ax, rx, ry = r0
            step = (r1[0] - c0)
            step = step.normalized() * min(support, step.length * 0.3)
            return (c0 + step, ax, rx, ry)
        rings = [rings[0], near(rings[0], rings[1]), *rings[1:-1], near(rings[-1], rings[-2]), rings[-1]]
    bm = bmesh.new()
    loops = []
    for i, (center, axis, rx, ry) in enumerate(rings):
        axis = axis.normalized()
        side = Vector((1, 0, 0)) if abs(axis.x) < 0.9 else Vector((0, 0, 1))
        u = (side - axis * side.dot(axis)).normalized()
        v = axis.cross(u).normalized()
        loop = []
        for s in range(segments):
            a = 2 * math.pi * s / segments
            loop.append(bm.verts.new(center + u * (math.cos(a) * rx) + v * (math.sin(a) * ry)))
        loops.append(loop)
    for a, b in zip(loops, loops[1:]):
        for s in range(segments):
            bm.faces.new((a[s], a[(s + 1) % segments], b[(s + 1) % segments], b[s]))
    caps = []
    if cap_bottom:
        caps.append(bm.faces.new(list(reversed(loops[0]))))
    if cap_top:
        caps.append(bm.faces.new(loops[-1]))
    if caps:
        bmesh.ops.poke(bm, faces=caps)
    bmesh.ops.recalc_face_normals(bm, faces=bm.faces)
    return bm


def ellipsoid(center, radii, segments=24, rings=16):
    bm = bmesh.new()
    bmesh.ops.create_uvsphere(bm, u_segments=segments, v_segments=rings, radius=1)
    for v in bm.verts:
        v.co = Vector((v.co.x * radii[0], v.co.y * radii[1], v.co.z * radii[2])) + center
    return bm


def box(center, size):
    bm = bmesh.new()
    bmesh.ops.create_cube(bm, size=1)
    for v in bm.verts:
        v.co = Vector((v.co.x * size[0], v.co.y * size[1], v.co.z * size[2])) + center
    return bm


def cylinder(center, radius, depth, axis='Y', segments=20):
    bm = bmesh.new()
    bmesh.ops.create_cone(bm, cap_ends=True, segments=segments, radius1=radius, radius2=radius, depth=depth)
    for v in bm.verts:
        x, y, z = v.co
        if axis == 'Y':
            x, y, z = x, z, y
        v.co = Vector((x, y, z)) + center
    return bm


def lerp_table(table, z):
    """Interpolasi linier nilai dari [(z, *values)] yang diurutkan naik."""
    if z <= table[0][0]:
        return table[0][1:]
    for (z0, *a), (z1, *b) in zip(table, table[1:]):
        if z <= z1:
            t = (z - z0) / (z1 - z0)
            return tuple(x + (y - x) * t for x, y in zip(a, b))
    return table[-1][1:]


# ---------------------------------------------------------------- jas

def build(opts):
    gender = opts['gender']
    size = opts.get('size', 'M')
    dada, panjang = CHART[gender][size]
    dada = float(opts.get('lebar_dada') or dada)
    panjang = float(opts.get('panjang_badan') or panjang)
    bottom = opts.get('bottom') or ('celana' if gender == 'pria' else 'rok')
    tie = opts['tie'] if opts.get('tie') is not None else gender == 'pria'
    subdiv = int(opts.get('detail', 1))
    B = BODY[gender]

    # Keliling dada -> setengah lebar (a) dan setengah tebal (b) elips, rasio b = 0.65a, rumus Ramanujan.
    a = dada / 100 / 5.242
    b = a * 0.65
    hem = B['neck'] - panjang / 100
    sh_a = a * B['shoulder_w']

    black = material('Jas Hitam', '#17181b', 0.82, sheen=0.3)
    satin = material('Kerah Satin', '#0f1012', 0.42)
    white = material('Kemeja Putih', '#f4f2ee', 0.6)
    skin = material('Manekin', '#ece7df', 0.5)
    tie_mat = material('Dasi', '#141416', 0.35)
    shoe = material('Sepatu', '#0b0b0c', 0.25)
    button = material('Kancing', '#1e1e20', 0.3, metallic=0.2)

    def group(name):
        empty = bpy.data.objects.new(name, None)
        bpy.context.scene.collection.objects.link(empty)
        return empty

    root = group('Model Jas')
    g_manekin, g_jas, g_kemeja, g_bawah, g_sepatu = (group(n) for n in ('Manekin', 'Jas', 'Kemeja', 'Bawahan', 'Sepatu'))
    for g in (g_manekin, g_jas, g_kemeja, g_bawah, g_sepatu):
        g.parent = root

    # Profil badan jas: (z, setengah lebar, setengah tebal)
    torso = [
        (hem, a * (0.95 if gender == 'pria' else 0.94), b * 1.0),
        (B['hip'], a * (0.94 if gender == 'pria' else 0.92), b * 1.0),
        (B['waist'], a * B['waist_taper'], b * 0.96),
        (B['chest'], a, b),
        (B['chest'] + 0.07, a * 1.03, b * 0.98),
        (B['shoulder'] - 0.01, sh_a, b * 0.78),
        (B['shoulder'] + 0.03, a * 0.62, b * 0.62),
        (B['neck'] - 0.005, B['neck_r'] * 1.35, B['neck_r'] * 1.3),
    ]
    up = Vector((0, 0, 1))
    new_object('Badan Jas', loft([(Vector((0, 0, z)), up, ra, rb) for z, ra, rb in torso]), black, g_jas, subdiv=subdiv)

    def surface(x, z, lift):
        """Titik di permukaan depan jas pada (x, z), diangkat 'lift' meter ke depan."""
        ra, rb = lerp_table(torso, z)
        t = min(abs(x) / ra, 0.999)
        return Vector((x, -rb * math.sqrt(1 - t * t) - lift, z))

    def strip(name, rows, mat, parent, lift, thickness=0.0, cols=6):
        """Lembaran yang menempel di depan jas. rows: [(z, x_kiri, x_kanan)] dari bawah ke atas."""
        bm = bmesh.new()
        grid = []
        for z, x0, x1 in rows:
            grid.append([bm.verts.new(surface(x0 + (x1 - x0) * c / cols, z, lift)) for c in range(cols + 1)])
        for r0, r1 in zip(grid, grid[1:]):
            for c in range(cols):
                bm.faces.new((r0[c], r0[c + 1], r1[c + 1], r1[c]))
        obj = new_object(name, bm, mat, parent)
        if thickness:
            mod = obj.modifiers.new('Tebal', 'SOLIDIFY')
            mod.thickness = thickness
            mod.offset = 1
        return obj

    # Bukaan V kemeja, kerah (lapel) dan dasi
    z_button = B['waist'] + (0.06 if gender == 'pria' else 0.03)
    z_top = B['neck'] - 0.01
    v_half = 0.075 if gender == 'pria' else 0.07
    steps = 48

    def v_width(z):
        return v_half * max(0.0, (z - z_button) / (z_top - z_button))

    lapel_profile = [(0.0, 0.0), (0.12, 0.022), (0.5, 0.058), (0.74, 0.08), (0.755, 0.05), (0.80, 0.058), (1.0, 0.032)]

    def lapel_width(z):
        t = (z - z_button) / (z_top - z_button)
        return lerp_table(lapel_profile, t)[0]

    zs = [z_button + (z_top - z_button) * i / steps for i in range(steps + 1)]
    strip('Kemeja', [(z, -v_width(z) - 0.004, v_width(z) + 0.004) for z in zs], white, g_kemeja, lift=0.002)
    for side, name in ((1, 'Kerah Kiri'), (-1, 'Kerah Kanan')):
        rows = [(z, side * v_width(z), side * (v_width(z) + lapel_width(z))) for z in zs]
        if side < 0:
            rows = [(z, x1, x0) for z, x0, x1 in rows]
        strip(name, rows, satin, g_jas, lift=0.004, thickness=0.004)

    if tie:
        g_dasi = group('Dasi')
        g_dasi.parent = root
        z_knot = z_top - 0.035
        tie_rows = []
        for i in range(13):
            z = z_button + 0.02 + (z_knot - z_button - 0.02) * i / 12
            w = 0.02 + 0.012 * (1 - i / 12)
            tie_rows.append((z, -w, w))
        strip('Dasi', tie_rows, tie_mat, g_dasi, lift=0.005, thickness=0.003)
        new_object('Simpul Dasi', ellipsoid(surface(0, z_knot - 0.004, 0.009), (0.019, 0.01, 0.022), 16, 10), tie_mat, g_dasi)
        silver = material('Penjepit Dasi', '#b9bcc2', 0.25, metallic=1.0)
        new_object('Penjepit Dasi', box(surface(0, B['chest'] - 0.02, 0.011), (0.052, 0.004, 0.006)), silver, g_dasi, smooth=False)

    # Kancing, saku, saku dada
    for i in range(1):
        z = z_button
        new_object(f'Kancing {i + 1}', cylinder(surface(0, z, 0.009), 0.011, 0.006), button, g_jas)
    for side in (1, -1):
        x = side * a * 0.62
        new_object('Tutup Saku', box(surface(x, B['hip'] + 0.05, 0.006), (0.12, 0.007, 0.042)), black, g_jas, smooth=False)
    sq = surface(a * 0.55, B['chest'] + 0.035, 0.008)
    new_object('Saku Dada', box(sq, (0.085, 0.005, 0.012)), black, g_jas, smooth=False)
    new_object('Sapu Tangan', box(sq + Vector((0, -0.002, 0.011)), (0.055, 0.004, 0.014)), white, g_kemeja, smooth=False)

    # Lengan: dari bahu, sedikit menjauh dari badan, sampai pergelangan
    for side, name in ((1, 'Lengan Kiri'), (-1, 'Lengan Kanan')):
        r = 0.054 * (a / 0.19) ** 0.6
        top = Vector((side * (sh_a - r * 0.75), 0.0, B['shoulder'] - 0.04))
        elbow = Vector((side * (sh_a - r * 0.35), 0.02, (B['shoulder'] + B['wrist']) / 2 + 0.02))
        wrist = Vector((side * (sh_a - r * 0.2), -0.005, B['wrist']))
        pts = [(top + Vector((0, 0, 0.035)), r * 0.82), (top, r), (top.lerp(elbow, 0.5), r * 0.95), (elbow, r * 0.86),
               (elbow.lerp(wrist, 0.5), r * 0.8), (wrist, r * 0.74)]
        rings = []
        for i, (c, rad) in enumerate(pts):
            prev_c = pts[max(i - 1, 0)][0]
            next_c = pts[min(i + 1, len(pts) - 1)][0]
            rings.append((c, next_c - prev_c, rad, rad * 0.95))
        new_object(name, loft(rings), black, g_jas, subdiv=subdiv)
        new_object(f'Manset {name[7:]}', loft([(wrist + Vector((0, 0, 0.005)), Vector((0, 0, 1)), r * 0.62, r * 0.6),
                                               (wrist - Vector((0, 0, 0.012)), Vector((0, 0, 1)), r * 0.6, r * 0.58)]), white, g_kemeja)
        new_object(f'Tangan {name[7:]}', ellipsoid(wrist - Vector((0, 0, 0.085)), (0.024, 0.042, 0.085), 18, 12), skin, g_manekin, subdiv=1)

    # Leher dan kepala manekin (tanpa wajah)
    neck_r = B['neck_r']
    new_object('Leher', loft([(Vector((0, 0, B['shoulder'])), up, neck_r * 1.05, neck_r),
                               (Vector((0, 0, B['head'] - 0.07)), up, neck_r * 0.95, neck_r * 0.92)]), skin, g_manekin, subdiv=1)
    new_object('Kerah Kemeja', loft([(Vector((0, 0, B['neck'] - 0.01)), up, neck_r * 1.18, neck_r * 1.14),
                                     (Vector((0, 0, B['neck'] + 0.03)), up, neck_r * 1.12, neck_r * 1.08)], False, False), white, g_kemeja)
    head_scale = 1.0 if gender == 'pria' else 0.93
    new_object('Kepala', ellipsoid(Vector((0, -0.005, B['head'])), (0.082 * head_scale, 0.096 * head_scale, 0.112 * head_scale), 32, 20), skin, g_manekin, subdiv=1)

    # Bawahan
    waist_a = a * B['waist_taper'] * 0.95
    leg_x = waist_a * 0.48
    if bottom == 'celana':
        new_object('Pinggul Celana', loft([(Vector((0, 0, B['crotch'] - 0.02)), up, waist_a * 0.98, b * 0.9),
                                           (Vector((0, 0, B['hip'])), up, waist_a * 1.0, b * 0.95),
                                           (Vector((0, 0, B['waist'] + 0.01)), up, waist_a * 0.95, b * 0.9)]), black, g_bawah, subdiv=subdiv)
        for side, name in ((1, 'Kaki Celana Kiri'), (-1, 'Kaki Celana Kanan')):
            rings = [(Vector((side * leg_x * (1.0 if z > 0.5 else 0.96), 0, z)), up, r, r * 0.92) for z, r in
                     ((0.045, 0.05), (0.28, 0.054), (0.50, 0.062), (B['crotch'] - 0.04, 0.08), (B['crotch'] + 0.06, 0.088))]
            new_object(name, loft(rings), black, g_bawah, subdiv=subdiv)
    else:
        knee = 0.50 if gender == 'wanita' else 0.55
        new_object('Rok', loft([(Vector((0, 0, knee)), up, waist_a * 1.18, b * 1.25),
                                (Vector((0, 0, B['hip'] - 0.05)), up, waist_a * 1.1, b * 1.12),
                                (Vector((0, 0, B['waist'] + 0.01)), up, waist_a * 0.95, b * 0.9)]), black, g_bawah, subdiv=subdiv)
        for side in (1, -1):
            rings = [(Vector((side * leg_x * 0.85, 0, z)), up, r, r * 0.95) for z, r in ((0.04, 0.03), (0.30, 0.042), (knee + 0.05, 0.05))]
            new_object('Kaki', loft(rings), skin, g_manekin, subdiv=1)

    for side in (1, -1):
        x = side * (leg_x if bottom == 'celana' else leg_x * 0.85)
        new_object('Sepatu', ellipsoid(Vector((x, -0.035, 0.03)), (0.045, 0.125, 0.034), 20, 12), shoe, g_sepatu, subdiv=1)

    return {'gender': gender, 'size': size, 'lebar_dada': dada, 'panjang_badan': panjang, 'bottom': bottom, 'tie': tie}


def stats():
    deps = bpy.context.evaluated_depsgraph_get()
    verts = tris = 0
    lo = Vector((1e9, 1e9, 1e9))
    hi = -lo
    for obj in bpy.context.scene.objects:
        if obj.type != 'MESH':
            continue
        mesh = obj.evaluated_get(deps).to_mesh()
        verts += len(mesh.vertices)
        mesh.calc_loop_triangles()
        tris += len(mesh.loop_triangles)
        for v in mesh.vertices:
            w = obj.matrix_world @ v.co
            lo = Vector(map(min, lo, w))
            hi = Vector(map(max, hi, w))
        obj.evaluated_get(deps).to_mesh_clear()
    return {'vertices': verts, 'triangles': tris, 'dimensions_m': [round(x, 3) for x in (hi - lo)]}


def main():
    opts = json.loads(sys.argv[sys.argv.index('--') + 1])
    bpy.ops.wm.read_factory_settings(use_empty=True)
    info = build(opts)
    info.update(stats())

    out = opts['output']
    os.makedirs(os.path.dirname(out), exist_ok=True)
    bpy.ops.export_scene.gltf(
        filepath=out,
        export_format='GLB',
        export_apply=True,
        export_yup=True,
        export_cameras=False,
        export_lights=False,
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
except Exception as exc:  # kirim pesan error ke server.js
    print(RESULT + json.dumps({'ok': False, 'error': f'{exc}\n{traceback.format_exc()}'}))
    sys.exit(1)
