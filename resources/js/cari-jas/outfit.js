/**
 * Manekin berjas hitam yang dibangun dari kode untuk pemilih jas di landing page.
 * Semua jas JasKita berwarna hitam, jadi warna tidak berubah; hanya dasi yang bisa
 * disembunyikan (jas wanita tanpa dasi).
 *
 * Satuan meter, sumbu y ke atas, manekin menghadap +z.
 */
import * as THREE from 'three';

/* ---------- profil badan (setengah lebar a, setengah tebal b) per tinggi ---------- */

const BODY = [
    [0.86, 0.165, 0.115],
    [0.95, 0.16, 0.11],
    [1.04, 0.15, 0.1],
    [1.15, 0.158, 0.108],
    [1.26, 0.17, 0.118],
    [1.36, 0.18, 0.112],
    [1.415, 0.178, 0.1],
    [1.45, 0.15, 0.085],
    [1.47, 0.095, 0.07],
    [1.48, 0.065, 0.06],
];

const JACKET = [
    [0.76, 0.186, 0.136],
    [0.86, 0.184, 0.134],
    [0.95, 0.18, 0.13],
    [1.04, 0.172, 0.123],
    [1.15, 0.174, 0.123],
    [1.26, 0.183, 0.13],
    [1.36, 0.195, 0.124],
    [1.415, 0.196, 0.112],
    [1.45, 0.165, 0.095],
    [1.47, 0.105, 0.078],
    [1.485, 0.074, 0.068],
];

/** Interpolasi Hermite (Catmull-Rom tak seragam) agar siluet halus tanpa patahan. */
function profileOf(table) {
    const ys = table.map((row) => row[0]);
    const tangents = (col) =>
        table.map((_, i) => {
            const lo = Math.max(i - 1, 0);
            const hi = Math.min(i + 1, table.length - 1);
            return (table[hi][col] - table[lo][col]) / (ys[hi] - ys[lo]);
        });
    const ma = tangents(1);
    const mb = tangents(2);

    return (y) => {
        if (y <= ys[0]) return [table[0][1], table[0][2]];
        const last = table.length - 1;
        if (y >= ys[last]) return [table[last][1], table[last][2]];
        let i = 0;
        while (y > ys[i + 1]) i++;
        const h = ys[i + 1] - ys[i];
        const t = (y - ys[i]) / h;
        const t2 = t * t;
        const t3 = t2 * t;
        const h00 = 2 * t3 - 3 * t2 + 1;
        const h10 = t3 - 2 * t2 + t;
        const h01 = -2 * t3 + 3 * t2;
        const h11 = t3 - t2;
        const at = (col, m) =>
            h00 * table[i][col] + h10 * h * m[i] + h01 * table[i + 1][col] + h11 * h * m[i + 1];
        return [at(1, ma), at(2, mb)];
    };
}

const bodyAt = profileOf(BODY);
const jacketAt = profileOf(JACKET);

/**
 * Permukaan melingkar badan antara y0..y1. range(y) memberi sudut [awal, akhir]
 * (0 = depan), sehingga bukaan V jas dan kerah bisa dibentuk per tinggi.
 */
function bandGeometry({ profile, inflate = 0, y0, y1, range = () => [0, Math.PI * 2], rows = 64, cols = 72 }) {
    const positions = [];
    const uvs = [];
    const indices = [];

    for (let i = 0; i <= rows; i++) {
        const v = i / rows;
        const y = y0 + (y1 - y0) * v;
        const [a, b] = profile(y);
        const [t0, t1] = range(y);
        for (let j = 0; j <= cols; j++) {
            const u = j / cols;
            const t = t0 + (t1 - t0) * u;
            positions.push((a + inflate) * Math.sin(t), y, (b + inflate) * Math.cos(t));
            uvs.push(u, v);
        }
    }

    for (let i = 0; i < rows; i++) {
        for (let j = 0; j < cols; j++) {
            const a = i * (cols + 1) + j;
            const b = a + cols + 1;
            indices.push(a, a + 1, b, a + 1, b + 1, b);
        }
    }

    const geometry = new THREE.BufferGeometry();
    geometry.setAttribute('position', new THREE.Float32BufferAttribute(positions, 3));
    geometry.setAttribute('uv', new THREE.Float32BufferAttribute(uvs, 2));
    geometry.setIndex(indices);
    geometry.computeVertexNormals();
    return geometry;
}

/** Tabung meruncing dari titik `from` ke `to`. */
function limb(from, to, rTop, rBottom, material, segments = 40) {
    const start = new THREE.Vector3(...from);
    const end = new THREE.Vector3(...to);
    const length = start.distanceTo(end);
    const mesh = new THREE.Mesh(new THREE.CylinderGeometry(rTop, rBottom, length, segments, 1, true), material);
    mesh.position.copy(start).add(end).multiplyScalar(0.5);
    mesh.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), start.clone().sub(end).normalize());
    return mesh;
}

/** Titik di permukaan profil pada tinggi y dan sudut t, sedikit menonjol keluar. */
function onSurface(profile, inflate, y, t) {
    const [a, b] = profile(y);
    return new THREE.Vector3((a + inflate) * Math.sin(t), y, (b + inflate) * Math.cos(t));
}

/* ---------- tekstur kain ---------- */

function fabricTexture(kind) {
    const size = 256;
    const canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = size;
    const ctx = canvas.getContext('2d');
    const image = ctx.createImageData(size, size);
    let seed = kind === 'satin' ? 7 : 3;
    const random = () => {
        seed = (seed * 16807) % 2147483647;
        return seed / 2147483647;
    };

    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const twill = kind === 'satin' ? Math.sin(((x - y) * Math.PI * 2) / 10) * 18 : Math.sin(((x + y) * Math.PI * 2) / 4) * 34;
            const value = Math.max(0, Math.min(255, 128 + twill + (random() - 0.5) * 46));
            const k = (y * size + x) * 4;
            image.data[k] = image.data[k + 1] = image.data[k + 2] = value;
            image.data[k + 3] = 255;
        }
    }
    ctx.putImageData(image, 0, 0);

    const texture = new THREE.CanvasTexture(canvas);
    texture.wrapS = texture.wrapT = THREE.RepeatWrapping;
    texture.repeat.set(kind === 'satin' ? 4 : 18, kind === 'satin' ? 6 : 14);
    texture.anisotropy = 4;
    return texture;
}

function fabric(color, bumpMap, { roughness = 0.82, sheen = 0.5 } = {}) {
    return new THREE.MeshPhysicalMaterial({
        color,
        roughness,
        bumpMap,
        bumpScale: 0.35,
        sheen,
        sheenRoughness: 0.75,
        sheenColor: new THREE.Color('#ffffff').multiplyScalar(0.25),
        side: THREE.DoubleSide,
    });
}

const BLACK = '#17181b';

/* ---------- jas ---------- */

const BUTTON_Y = 1.05;

/** Lebar bukaan depan jas (radian) per tinggi: V di dada, potongan melengkung di bawah kancing. */
function jacketGap(y) {
    if (y >= BUTTON_Y) {
        const t = Math.min((y - BUTTON_Y) / (1.4 - BUTTON_Y), 1);
        const top = Math.max(0, (y - 1.4) / 0.085);
        return 0.04 + 0.52 * Math.pow(t, 0.9) + 0.16 * top;
    }
    const t = (BUTTON_Y - y) / (BUTTON_Y - 0.76);
    return 0.04 + 0.3 * Math.pow(t, 1.8);
}

/** Lebar kerah (lapel) model notch per tinggi: [tinggi, lebar radian]. */
const LAPEL = [
    [1.03, 0],
    [1.335, 0.4],
    [1.348, 0.17],
    [1.362, 0.27],
    [1.455, 0.22],
];

function lapelWidth(y) {
    const points = LAPEL;
    if (y <= points[0][0]) return 0;
    for (let i = 0; i < points.length - 1; i++) {
        const [ya, wa] = points[i];
        const [yb, wb] = points[i + 1];
        if (y <= yb) return wa + ((wb - wa) * (y - ya)) / (yb - ya);
    }
    return points[points.length - 1][1];
}

function buildJacket(textures) {
    const group = new THREE.Group();
    group.name = 'jas';
    const body = fabric(BLACK, textures.wool);
    // Kerah sedikit lebih gelap dan mengilap agar terlihat terpisah dari badan jas.
    const lapel = fabric(new THREE.Color(BLACK).multiplyScalar(0.7), textures.wool, { roughness: 0.55, sheen: 0.9 });
    const button = new THREE.MeshStandardMaterial({ color: new THREE.Color(BLACK).multiplyScalar(0.4), roughness: 0.35 });

    const torso = new THREE.Mesh(
        bandGeometry({ profile: jacketAt, y0: 0.76, y1: 1.485, range: (y) => [jacketGap(y), Math.PI * 2 - jacketGap(y)], rows: 90, cols: 96 }),
        body,
    );
    group.add(torso);

    const rows = { profile: jacketAt, inflate: 0.011, y0: 1.03, y1: 1.455, rows: 150, cols: 12 };
    group.add(new THREE.Mesh(bandGeometry({ ...rows, range: (y) => [jacketGap(y), jacketGap(y) + lapelWidth(y)] }), lapel));
    group.add(new THREE.Mesh(bandGeometry({ ...rows, range: (y) => [Math.PI * 2 - jacketGap(y) - lapelWidth(y), Math.PI * 2 - jacketGap(y)] }), lapel));

    for (const side of [-1, 1]) {
        const shoulder = [side * 0.19, 1.405, -0.005];
        const cuff = [side * 0.255, 0.92, 0.03];
        group.add(limb(shoulder, cuff, 0.062, 0.05, body));

        const cap = new THREE.Mesh(new THREE.SphereGeometry(0.062, 32, 20), body);
        cap.position.set(side * 0.186, 1.396, -0.005);
        cap.scale.set(1, 0.78, 0.92);
        group.add(cap);

        const sleeveEnd = new THREE.Mesh(new THREE.RingGeometry(0.0, 0.05, 32), body);
        sleeveEnd.position.set(...cuff);
        sleeveEnd.lookAt(side * 0.27, 0.6, 0.06);
        group.add(sleeveEnd);

        const flapTheta = side * 0.78;
        const flap = new THREE.Mesh(new THREE.BoxGeometry(0.12, 0.038, 0.006), body);
        flap.position.copy(onSurface(jacketAt, 0.004, 0.95, flapTheta));
        flap.rotation.y = flapTheta * 0.92;
        group.add(flap);
    }

    const welt = new THREE.Mesh(new THREE.BoxGeometry(0.085, 0.016, 0.005), body);
    welt.position.copy(onSurface(jacketAt, 0.003, 1.265, 0.84));
    welt.rotation.y = 0.84 * 0.9;
    group.add(welt);

    const square = new THREE.Mesh(
        new THREE.BoxGeometry(0.06, 0.012, 0.004),
        new THREE.MeshStandardMaterial({ color: '#f4f2ec', roughness: 0.6 }),
    );
    square.position.copy(onSurface(jacketAt, 0.005, 1.278, 0.84));
    square.rotation.y = 0.84 * 0.9;
    group.add(square);

    const buttonY = BUTTON_Y - 0.006;
    const theta = -(jacketGap(buttonY) + 0.07);
    const disc = new THREE.Mesh(new THREE.CylinderGeometry(0.0105, 0.0105, 0.005, 24), button);
    disc.position.copy(onSurface(jacketAt, 0.003, buttonY, theta));
    disc.rotation.x = Math.PI / 2;
    disc.rotation.z = -theta;
    group.add(disc);

    return group;
}

/* ---------- kemeja, celana, dasi, manekin ---------- */

function buildShirt(textures) {
    const group = new THREE.Group();
    const cotton = fabric('#f4f2ec', textures.wool, { roughness: 0.9, sheen: 0.2 });
    cotton.bumpScale = 0.12;

    group.add(new THREE.Mesh(bandGeometry({ profile: bodyAt, inflate: 0.004, y0: 0.9, y1: 1.48 }), cotton));

    const collar = new THREE.Mesh(new THREE.CylinderGeometry(0.061, 0.066, 0.055, 40, 1, true), cotton);
    collar.position.y = 1.49;
    group.add(collar);

    for (const side of [-1, 1]) {
        const shape = new THREE.Shape();
        shape.moveTo(0, 0);
        shape.lineTo(side * 0.05, -0.012);
        shape.lineTo(side * 0.018, -0.06);
        shape.lineTo(0, -0.008);
        const wing = new THREE.Mesh(new THREE.ShapeGeometry(shape), cotton);
        wing.position.set(side * 0.006, 1.5, 0.066);
        wing.rotation.x = -0.32;
        group.add(wing);

        const cuff = limb([side * 0.25, 0.935, 0.028], [side * 0.257, 0.9, 0.032], 0.046, 0.045, cotton);
        group.add(cuff);
    }
    return group;
}

function buildTrousers(textures) {
    const group = new THREE.Group();
    group.name = 'celana';
    const cloth = fabric(BLACK, textures.wool);
    const belt = new THREE.MeshStandardMaterial({ color: '#16110e', roughness: 0.45 });
    const buckle = new THREE.MeshStandardMaterial({ color: '#c9a968', roughness: 0.25, metalness: 1 });

    group.add(new THREE.Mesh(bandGeometry({ profile: bodyAt, inflate: 0.006, y0: 0.8, y1: 1.04 }), cloth));
    group.add(new THREE.Mesh(bandGeometry({ profile: bodyAt, inflate: 0.009, y0: 1.004, y1: 1.034, rows: 2 }), belt));

    const clasp = new THREE.Mesh(new THREE.BoxGeometry(0.03, 0.026, 0.006), buckle);
    clasp.position.copy(onSurface(bodyAt, 0.012, 1.019, 0));
    group.add(clasp);

    for (const side of [-1, 1]) {
        group.add(limb([side * 0.084, 0.96, 0], [side * 0.092, 0.075, 0.012], 0.08, 0.048, cloth));
        const hem = new THREE.Mesh(new THREE.CircleGeometry(0.048, 32), cloth);
        hem.position.set(side * 0.092, 0.075, 0.012);
        hem.rotation.x = Math.PI / 2;
        group.add(hem);
    }

    return group;
}

function buildTie(textures) {
    const silk = new THREE.MeshPhysicalMaterial({
        color: '#141416',
        roughness: 0.22,
        bumpMap: textures.satin,
        bumpScale: 0.25,
        sheen: 0.8,
        sheenRoughness: 0.3,
        sheenColor: new THREE.Color('#ffffff').multiplyScalar(0.35),
        clearcoat: 0.45,
        clearcoatRoughness: 0.2,
    });

    const shape = new THREE.Shape();
    shape.moveTo(-0.017, 1.468);
    shape.lineTo(0.017, 1.468);
    shape.lineTo(0.011, 1.43);
    shape.lineTo(0.029, 1.06);
    shape.lineTo(0, 1.025);
    shape.lineTo(-0.029, 1.06);
    shape.lineTo(-0.011, 1.43);
    shape.closePath();

    const flat = new THREE.ExtrudeGeometry(shape, { depth: 0.0035, bevelEnabled: false, curveSegments: 1, steps: 1 }).toNonIndexed();

    const knot = new THREE.Mesh(new THREE.SphereGeometry(0.018, 24, 16), silk);
    knot.position.set(0, 1.453, bodyAt(1.453)[1] + 0.01);
    knot.scale.set(1, 0.95, 0.5);

    const group = new THREE.Group();
    group.name = 'dasi';
    group.add(new THREE.Mesh(curvedOnChest(flat), silk), knot);

    return group;
}

/**
 * Bagi segitiga panjang dasi (datar) menjadi potongan pendek, lalu tekuk
 * mengikuti lengkung dada kemeja agar dasi menempel, tidak melayang.
 */
function curvedOnChest(geometry) {
    const src = geometry.attributes.position;
    const out = [];
    const maxEdge = 0.02;
    const split = (a, b, c) => {
        const ab = a.distanceTo(b);
        const bc = b.distanceTo(c);
        const ca = c.distanceTo(a);
        const longest = Math.max(ab, bc, ca);
        if (longest <= maxEdge) {
            out.push(a, b, c);
            return;
        }
        if (longest === ab) {
            const m = a.clone().lerp(b, 0.5);
            split(a, m, c);
            split(m, b, c);
        } else if (longest === bc) {
            const m = b.clone().lerp(c, 0.5);
            split(a, b, m);
            split(a, m, c);
        } else {
            const m = c.clone().lerp(a, 0.5);
            split(a, b, m);
            split(m, b, c);
        }
    };

    for (let i = 0; i < src.count; i += 3) {
        const corner = (k) => new THREE.Vector3(src.getX(i + k), src.getY(i + k), src.getZ(i + k));
        split(corner(0), corner(1), corner(2));
    }

    const positions = new Float32Array(out.length * 3);
    out.forEach((p, i) => {
        positions[i * 3] = p.x;
        positions[i * 3 + 1] = p.y;
        positions[i * 3 + 2] = p.z + bodyAt(p.y)[1] + 0.0055;
    });
    const result = new THREE.BufferGeometry();
    result.setAttribute('position', new THREE.BufferAttribute(positions, 3));
    result.computeVertexNormals();
    return result;
}

function buildMannequin() {
    const group = new THREE.Group();
    const skin = new THREE.MeshStandardMaterial({ color: '#ddd6cb', roughness: 0.85 });
    const shoe = new THREE.MeshPhysicalMaterial({ color: '#111113', roughness: 0.32, clearcoat: 0.6, clearcoatRoughness: 0.25 });
    const sole = new THREE.MeshStandardMaterial({ color: '#2a211b', roughness: 0.7 });

    const neck = limb([0, 1.6, -0.005], [0, 1.45, 0], 0.046, 0.052, skin, 32);
    group.add(neck);

    const head = new THREE.Mesh(new THREE.SphereGeometry(0.1, 48, 32), skin);
    head.position.set(0, 1.705, 0.005);
    head.scale.set(0.86, 1.14, 0.98);
    group.add(head);

    for (const side of [-1, 1]) {
        const hand = new THREE.Mesh(new THREE.SphereGeometry(0.05, 32, 20), skin);
        hand.position.set(side * 0.262, 0.85, 0.036);
        hand.scale.set(0.62, 1.4, 0.85);
        hand.rotation.z = side * 0.1;
        group.add(hand);

        const foot = new THREE.Mesh(new THREE.SphereGeometry(0.06, 32, 20), shoe);
        foot.position.set(side * 0.097, 0.042, 0.04);
        foot.scale.set(0.82, 0.62, 2.05);
        group.add(foot);

        const base = new THREE.Mesh(new THREE.BoxGeometry(0.1, 0.014, 0.25), sole);
        base.position.set(side * 0.097, 0.007, 0.04);
        group.add(base);
    }
    return group;
}

/* ---------- rakit ---------- */

export function buildOutfit() {
    const textures = { wool: fabricTexture('wool'), satin: fabricTexture('satin') };
    const root = new THREE.Group();

    const tie = buildTie(textures);

    root.add(buildMannequin(), buildShirt(textures), buildTrousers(textures), tie, buildJacket(textures));
    root.traverse((node) => {
        if (node.isMesh) {
            node.castShadow = true;
            node.receiveShadow = true;
        }
    });

    return {
        root,
        showTie(visible) {
            tie.visible = visible;
        },
    };
}
