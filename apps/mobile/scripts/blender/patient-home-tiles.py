"""
Icônes 3D des tuiles de l'accueil patient (prise de sang, infirmier, pharmacie, résultats, carnet, proches,
documents, assistant).

Style des illustrations de soins existantes (src/assets/care-art) : objets lisses façon pâte à modeler,
blanc cassé, turquoise Cary, bleu marine, ombre douce sur fond transparent.

Rendu : D:\\blender\\blender.exe -b -P scripts/blender/patient-home-tiles.py -- <dossier de sortie>
Sortie : un PNG transparent 512 × 512 par icône (nom = clé de la tuile).
"""
import math
import os
import sys

import bpy
from mathutils import Vector

OUT = sys.argv[sys.argv.index('--') + 1] if '--' in sys.argv else os.path.join(os.getcwd(), 'tiles')
SIZE = 512

# Palette Cary (src/theme/colors.ts).
HEX = {
    'teal': '#1CC7B5',
    'teal_dark': '#149E90',
    'teal_light': '#A8EFE8',
    'navy': '#1E3354',
    'white': '#EEF1F0',
    'paper': '#FFFFFF',
    'line': '#9AA9BC',
    'blood': '#B3122E',
    'lavender': '#B9A6E8',
    'metal': '#C9D1D9',
    'glass': '#D5ECE9',
}


def srgb_to_linear(c):
    return c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4


def rgba(hex_color, alpha=1.0):
    h = hex_color.lstrip('#')
    return tuple(srgb_to_linear(int(h[i:i + 2], 16) / 255) for i in (0, 2, 4)) + (alpha,)


_materials = {}


def material(key, rough=0.42, glass=False, coat=0.0):
    name = f'{key}{"_glass" if glass else ""}'
    if name in _materials:
        return _materials[name]
    m = bpy.data.materials.new(name)
    m.use_nodes = True
    bsdf = m.node_tree.nodes.get('Principled BSDF')
    bsdf.inputs['Base Color'].default_value = rgba(HEX[key])
    bsdf.inputs['Roughness'].default_value = 0.06 if glass else rough
    if glass:
        bsdf.inputs['Transmission Weight'].default_value = 1.0
        bsdf.inputs['IOR'].default_value = 1.25
    if coat:
        bsdf.inputs['Coat Weight'].default_value = coat
        bsdf.inputs['Coat Roughness'].default_value = 0.2
    _materials[name] = m
    return m


def finish(obj, mat, bevel=0.0, segments=6):
    """Matériau, arrondi des arêtes et ombrage lisse sans artefacts sur les grandes faces."""
    obj.data.materials.append(mat)
    if bevel:
        b = obj.modifiers.new('bevel', 'BEVEL')
        b.width = bevel
        b.segments = segments
        b.limit_method = 'ANGLE'
    obj.data.shade_smooth()
    obj.modifiers.new('normals', 'WEIGHTED_NORMAL').keep_sharp = True
    return obj


def box(name, size, loc, mat, bevel=0.06, rot=(0, 0, 0), segments=6):
    bpy.ops.mesh.primitive_cube_add(size=1, location=loc, rotation=rot)
    o = bpy.context.active_object
    o.name = name
    o.scale = size
    bpy.ops.object.transform_apply(scale=True)
    return finish(o, mat, bevel, segments)


def cyl(name, r, h, loc, mat, bevel=0.03, rot=(0, 0, 0), verts=96):
    bpy.ops.mesh.primitive_cylinder_add(vertices=verts, radius=r, depth=h, location=loc, rotation=rot)
    o = bpy.context.active_object
    o.name = name
    return finish(o, mat, bevel)


def sphere(name, r, loc, mat, scale=(1, 1, 1)):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=64, ring_count=32, radius=r, location=loc)
    o = bpy.context.active_object
    o.name = name
    o.scale = scale
    return finish(o, mat)


def cross(name, center, size, thick, depth, mat, rot=(0, 0, 0)):
    """Croix médicale en deux barres arrondies, orientée par `rot` (face avant = -Y avant rotation)."""
    parts = [
        box(f'{name}_h', (size, depth, thick), (0, 0, 0), mat, bevel=thick * 0.3),
        box(f'{name}_v', (thick, depth, size), (0, 0, 0), mat, bevel=thick * 0.3),
    ]
    pivot = bpy.data.objects.new(name, None)
    bpy.context.collection.objects.link(pivot)
    pivot.location = center
    pivot.rotation_euler = rot
    for p in parts:
        p.parent = pivot
    return parts


# --- Icônes -------------------------------------------------------------------------------------------


def mesh_obj(name, verts, faces, mat, bevel=0.0):
    me = bpy.data.meshes.new(name)
    me.from_pydata(verts, [], faces)
    me.update()
    o = bpy.data.objects.new(name, me)
    bpy.context.collection.objects.link(o)
    return finish(o, mat, bevel)


def icon_prise_de_sang():
    box('rack', (2.3, 0.95, 0.6), (0, 0, 0.3), material('white'), bevel=0.16)
    caps = ['teal', 'lavender', 'navy']
    for i, x in enumerate((-0.68, 0, 0.68)):
        fill = 1.15 - i * 0.12
        # Tube : sang en bas, verre dépoli au-dessus, étiquette blanche, bouchon de couleur.
        cyl(f'blood{i}', 0.2, fill, (x, 0, 0.2 + fill / 2), material('blood', rough=0.22, coat=0.6), bevel=0.02)
        top = 1.85 - (0.2 + fill)
        cyl(f'glass{i}', 0.2, top, (x, 0, 0.2 + fill + top / 2), material('glass', rough=0.15, coat=0.8), bevel=0.0)
        cyl(f'cap{i}', 0.25, 0.38, (x, 0, 2.2), material(caps[i], coat=0.4), bevel=0.08)
    drop = sphere('drop', 0.27, (1.05, -1.0, 0.27), material('blood', rough=0.18, coat=0.7))
    bpy.ops.mesh.primitive_cone_add(vertices=64, radius1=0.255, depth=0.46, location=(1.05, -1.0, 0.6))
    finish(bpy.context.active_object, material('blood', rough=0.18, coat=0.7))


def icon_pharmacie():
    teal, white = material('teal', coat=0.4), material('white')
    cyl('bottle', 0.62, 1.45, (-0.2, 0.15, 0.725), teal, bevel=0.14)
    cyl('lid', 0.66, 0.34, (-0.2, 0.15, 1.62), material('navy', coat=0.4), bevel=0.1)
    for k in range(24):
        ang = k / 24 * 2 * math.pi
        box(f'rib{k}', (0.05, 0.05, 0.22), (-0.2 + math.cos(ang) * 0.66, 0.15 + math.sin(ang) * 0.66, 1.62), material('navy', coat=0.4), bevel=0.02, rot=(0, 0, ang))
    cyl('label', 0.628, 0.62, (-0.2, 0.15, 0.72), material('paper'), bevel=0.0)
    # Croix sur l'étiquette, tournée vers la caméra.
    face = math.radians(28)
    cx, cy = -0.2 + math.sin(face) * 0.64, 0.15 - math.cos(face) * 0.64
    cross('cross', (cx, cy, 0.72), 0.34, 0.11, 0.05, teal, rot=(0, 0, face))
    for i, (x, y, rz) in enumerate(((0.95, -0.45, 0.6), (0.45, -0.98, -0.25))):
        rot = (0, math.pi / 2, rz)
        half = 0.26
        ux, uy = math.cos(rz) * half, math.sin(rz) * half
        for side, mat in ((1, material('paper')), (-1, material('teal_dark', coat=0.4))):
            cyl(f'caps{i}{side}', 0.19, half, (x + ux * side * 0.5, y + uy * side * 0.5, 0.19), mat, bevel=0.0, rot=rot, verts=64)
            sphere(f'end{i}{side}', 0.19, (x + ux * side, y + uy * side, 0.19), mat)


def icon_resultats():
    pivot = bpy.data.objects.new('board_pivot', None)
    bpy.context.collection.objects.link(pivot)
    pivot.location = (0, 0.35, 0.02)
    pivot.rotation_euler = (math.radians(62), 0, 0)
    # Dans le repère du pivot, la planche est dans le plan XY, face avant vers +Z.
    parts = [
        box('board', (1.6, 2.1, 0.12), (0, 1.05, 0.06), material('teal', coat=0.35), bevel=0.12),
        box('paper', (1.36, 1.72, 0.04), (0, 0.98, 0.14), material('paper'), bevel=0.02),
        box('clip', (0.66, 0.34, 0.18), (0, 1.98, 0.21), material('navy', coat=0.3), bevel=0.07),
    ]
    for i, (w, key) in enumerate(((0.9, 'navy'), (0.7, 'line'), (0.85, 'line'), (0.5, 'line'))):
        parts.append(box(f'line{i}', (w, 0.09, 0.05), (-0.48 + w / 2, 1.55 - i * 0.27, 0.17), material(key), bevel=0.02))
    parts.append(cyl('badge', 0.3, 0.1, (0.3, 0.42, 0.2), material('teal_dark', coat=0.4), bevel=0.04))
    check = bpy.data.objects.new('check', None)
    bpy.context.collection.objects.link(check)
    check.parent = pivot
    check.location = (0.3, 0.42, 0.27)
    check.location = (0.33, 0.36, 0.27)
    check.rotation_euler = (0, 0, math.radians(45))
    # « L » tourné d'un huitième de tour : bras court à gauche, bras long à droite = coche.
    for o in (
        box('check_short', (0.075, 0.2, 0.05), (-0.085, 0.065, 0), material('paper'), bevel=0.025),
        box('check_long', (0.38, 0.075, 0.05), (0.07, 0, 0), material('paper'), bevel=0.025),
    ):
        o.parent = check
    for p in parts:
        p.parent = pivot


def heart(name, center, size, depth, mat):
    """Cœur : deux sphères et un losange arrondi, aplatis, face à la caméra (-Y)."""
    cx, cy, cz = center
    s = size
    parts = [
        sphere(f'{name}_l', 0.25 * s, (cx - 0.19 * s, cy, cz + 0.1 * s), mat, scale=(1, depth, 1)),
        sphere(f'{name}_r', 0.25 * s, (cx + 0.19 * s, cy, cz + 0.1 * s), mat, scale=(1, depth, 1)),
        box(f'{name}_tip', (0.4 * s, 0.5 * s * depth, 0.4 * s), (cx, cy, cz - 0.08 * s), mat, bevel=0.05 * s, rot=(0, math.radians(45), 0)),
    ]
    return parts


def icon_carnet():
    teal, paper = material('teal', coat=0.35), material('paper')
    box('pages', (1.36, 0.34, 1.78), (0.04, 0, 0.92), paper, bevel=0.04)
    box('front', (1.5, 0.09, 1.92), (0, -0.21, 0.96), teal, bevel=0.06)
    box('back', (1.5, 0.09, 1.92), (0, 0.21, 0.96), teal, bevel=0.06)
    box('spine', (0.14, 0.5, 1.92), (-0.72, 0, 0.96), teal, bevel=0.07)
    box('band', (1.52, 0.1, 0.16), (0, -0.215, 0.35), material('navy', coat=0.3), bevel=0.03)
    heart('heart', (0.05, -0.29, 1.1), 1.35, 0.35, material('paper'))


def person(name, x, y, scale, body_key):
    s = scale
    cyl(f'{name}_body', 0.42 * s, 0.95 * s, (x, y, 0.475 * s), material(body_key, coat=0.35), bevel=0.32 * s)
    sphere(f'{name}_head', 0.3 * s, (x, y, 1.27 * s), material('white'))


def icon_proches():
    person('a', -0.5, 0.2, 1.0, 'teal')
    person('b', 0.5, 0.25, 1.05, 'navy')
    person('c', 0.02, -0.55, 0.68, 'teal_light')


def icon_documents():
    navy, teal = material('navy', coat=0.3), material('teal', coat=0.35)
    box('back', (2.0, 0.1, 1.45), (0, 0.15, 0.73), navy, bevel=0.07)
    box('tab', (0.7, 0.1, 0.3), (-0.62, 0.15, 1.5), navy, bevel=0.06)
    box('paper1', (1.7, 0.04, 1.35), (0.05, 0.05, 0.86), material('paper'), bevel=0.02)
    box('paper2', (1.6, 0.04, 1.25), (-0.05, 0.0, 0.8), material('white'), bevel=0.02)
    box('front', (2.0, 0.1, 1.12), (0, -0.16, 0.56), teal, bevel=0.07, rot=(math.radians(-10), 0, 0))
    box('label', (0.62, 0.03, 0.12), (0, -0.24, 0.82), material('paper'), bevel=0.02, rot=(math.radians(-10), 0, 0))


def icon_assistant():
    teal, paper = material('teal', coat=0.4), material('paper')
    box('bubble', (2.0, 0.5, 1.4), (0, 0, 1.1), teal, bevel=0.42, segments=10)
    # Pointe : prisme triangulaire de l'épaisseur de la bulle, sa base noyée dans le bas de la bulle.
    tri = [(-0.78, 0.75), (-0.18, 0.75), (-0.88, 0.02)]
    half = 0.2
    verts = [(x, -half, z) for x, z in tri] + [(x, half, z) for x, z in tri]
    faces = [(2, 1, 0), (3, 4, 5), (0, 1, 4, 3), (1, 2, 5, 4), (2, 0, 3, 5)]
    mesh_obj('tail', verts, faces, teal, bevel=0.07)
    for i, x in enumerate((-0.48, 0, 0.48)):
        sphere(f'dot{i}', 0.15, (x, -0.24, 1.1), paper, scale=(1, 0.6, 1))
    # Étincelle à quatre branches, en haut à droite.
    r, k = 0.36, 0.09
    pts = [(0, r), (k, k), (r, 0), (k, -k), (0, -r), (-k, -k), (-r, 0), (-k, k)]
    verts = [(x, -0.08, z) for x, z in pts] + [(x, 0.08, z) for x, z in pts]
    faces = [tuple(range(8))[::-1], tuple(range(8, 16))] + [(i, (i + 1) % 8, (i + 1) % 8 + 8, i + 8) for i in range(8)]
    star = mesh_obj('spark', verts, faces, material('navy', coat=0.4), bevel=0.03)
    star.location = (1.05, -0.1, 2.0)


def icon_infirmier():
    """Seringue et pansement : les gestes de l'infirmier à domicile."""
    along = (0, math.pi / 2, 0)  # axe des cylindres et cônes le long de +X
    pivot = bpy.data.objects.new('syringe', None)
    bpy.context.collection.objects.link(pivot)
    pivot.location = (-0.1, 0.15, 0.98)
    pivot.rotation_euler = (0, math.radians(-36), math.radians(24))
    white, teal, navy = material('white', rough=0.3, coat=0.5), material('teal', coat=0.5), material('navy', coat=0.4)
    parts = [
        # Corps blanc opaque, liquide turquoise sur la partie avant.
        cyl('barrel', 0.27, 1.5, (0, 0, 0), white, bevel=0.03, rot=along),
        cyl('liquid', 0.275, 0.85, (0.3, 0, 0), teal, bevel=0.02, rot=along),
        box('flange', (0.1, 0.9, 0.22), (-0.78, 0, 0), navy, bevel=0.05),
        box('rod', (0.55, 0.12, 0.12), (-1.08, 0, 0), white, bevel=0.04),
        cyl('thumb', 0.26, 0.1, (-1.38, 0, 0), navy, bevel=0.04, rot=along),
        cyl('needle', 0.04, 0.7, (1.2, 0, 0), material('metal', rough=0.25), bevel=0.0, rot=along, verts=32),
    ]
    bpy.ops.mesh.primitive_cone_add(vertices=64, radius1=0.27, radius2=0.08, depth=0.26, location=(0.88, 0, 0), rotation=along)
    parts.append(finish(bpy.context.active_object, teal, bevel=0.03))
    for p in parts:
        p.parent = pivot
    # Pansement posé devant, compresse turquoise.
    turn = math.radians(-14)
    box('plaster', (1.25, 0.5, 0.08), (0.35, -0.85, 0.06), material('paper'), bevel=0.07, rot=(0, 0, turn))
    box('pad', (0.46, 0.36, 0.05), (0.35, -0.85, 0.12), material('teal_light'), bevel=0.03, rot=(0, 0, turn))


ICONS = {
    'prise-de-sang': icon_prise_de_sang,
    'infirmier': icon_infirmier,
    'pharmacie': icon_pharmacie,
    'resultats': icon_resultats,
    'carnet': icon_carnet,
    'proches': icon_proches,
    'documents': icon_documents,
    'assistant': icon_assistant,
}


# --- Scène ---------------------------------------------------------------------------------------------


def setup_scene():
    bpy.ops.wm.read_factory_settings(use_empty=True)
    _materials.clear()
    scene = bpy.context.scene
    scene.render.engine = 'CYCLES'
    scene.cycles.samples = 160
    scene.cycles.use_denoising = True
    try:
        prefs = bpy.context.preferences.addons['cycles'].preferences
        for kind in ('OPTIX', 'CUDA'):
            try:
                prefs.compute_device_type = kind
                prefs.get_devices()
                if any(d.type == kind for d in prefs.devices):
                    for d in prefs.devices:
                        d.use = True
                    scene.cycles.device = 'GPU'
                    break
            except TypeError:
                continue
    except KeyError:
        pass
    scene.render.resolution_x = scene.render.resolution_y = SIZE
    scene.render.film_transparent = True
    scene.render.image_settings.file_format = 'PNG'
    scene.render.image_settings.color_mode = 'RGBA'
    scene.view_settings.view_transform = 'Standard'
    scene.view_settings.look = 'None'

    world = bpy.data.worlds.new('world')
    scene.world = world
    world.use_nodes = True
    world.node_tree.nodes['Background'].inputs['Color'].default_value = rgba('#EEF3F2')
    world.node_tree.nodes['Background'].inputs['Strength'].default_value = 0.7

    def area(name, loc, energy, size, color='#FFFFFF'):
        light = bpy.data.lights.new(name, 'AREA')
        light.energy = energy
        light.size = size
        light.color = rgba(color)[:3]
        obj = bpy.data.objects.new(name, light)
        scene.collection.objects.link(obj)
        obj.location = loc
        direction = Vector((0, 0, 0.8)) - Vector(loc)
        obj.rotation_euler = direction.to_track_quat('-Z', 'Y').to_euler()

    area('key', (-4.5, -5, 5), 560, 5)
    area('fill', (5, -3, 3), 260, 6, '#E8FBF9')
    area('rim', (1, 5, 4), 380, 4)

    bpy.ops.mesh.primitive_plane_add(size=40, location=(0, 0, 0))
    ground = bpy.context.active_object
    ground.name = 'ground'
    ground.is_shadow_catcher = True

    cam_data = bpy.data.cameras.new('cam')
    cam_data.type = 'ORTHO'
    cam = bpy.data.objects.new('cam', cam_data)
    scene.collection.objects.link(cam)
    scene.camera = cam
    # Vue de trois quarts, légèrement plongeante, comme les illustrations de soins.
    cam.rotation_euler = (math.radians(64), 0, math.radians(28))
    return scene, cam


def frame(scene, cam, objects):
    bpy.context.view_layer.update()
    depsgraph = bpy.context.evaluated_depsgraph_get()
    coords = []
    for o in objects:
        if o.type != 'MESH':
            continue
        ev = o.evaluated_get(depsgraph)
        coords.extend(ev.matrix_world @ Vector(c) for c in ev.bound_box)
    flat = [v for c in coords for v in c]
    loc, scale = cam.camera_fit_coords(depsgraph, flat)
    cam.location = loc
    cam.data.ortho_scale = scale * 1.18
    # Recul de la caméra le long de son axe, pour ne pas couper le sol.
    cam.location = Vector(loc) + cam.matrix_world.to_quaternion() @ Vector((0, 0, 30))


def main():
    os.makedirs(OUT, exist_ok=True)
    # Clés facultatives après le dossier : ne rendre que ces icônes.
    only = sys.argv[sys.argv.index('--') + 2:] if '--' in sys.argv else []
    for key, build in ICONS.items():
        if only and key not in only:
            continue
        scene, cam = setup_scene()
        before = set(bpy.data.objects)
        build()
        new = [o for o in bpy.data.objects if o not in before]
        frame(scene, cam, new)
        scene.render.filepath = os.path.join(OUT, f'{key}.png')
        bpy.ops.render.render(write_still=True)
        print('rendu', key)


main()
