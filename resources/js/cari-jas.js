/**
 * Pemilih jas di hero landing page:
 * model 3D -> "Ayo cari jas kamu" / klik model -> isi ukuran -> pilih kode jas & celana
 * -> klik model lagi untuk melihat foto & video barang yang dipilih.
 */
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';
import { buildOutfit } from './cari-jas/outfit.js';

const root = document.querySelector('[data-cari-jas]');
if (root) start(root);

function start(root) {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const stage = root.querySelector('[data-stage]');
    const viewer = createViewer(stage, reducedMotion);
    const labels = { jas: 'Jas', celana: 'Celana' };
    const selection = { jas: null, celana: null };

    const intro = root.querySelector('[data-hero-intro]');
    const picker = root.querySelector('[data-hero-picker]');
    const openButton = root.querySelector('[data-open-picker]');
    const sizeForm = picker.querySelector('[data-size-step]');
    const resultStep = picker.querySelector('[data-result-step]');
    const sizeError = picker.querySelector('[data-size-error]');
    const submitButton = sizeForm.querySelector('[type="submit"]');
    const summary = picker.querySelector('[data-summary]');
    const whatsapp = picker.querySelector('[data-whatsapp]');
    const tabs = [...picker.querySelectorAll('[data-tab]')];
    const stageHint = stage.querySelector('.studio-hint');
    const modelHint = stage.querySelector('[data-model-hint]');
    const modelHintText = stage.querySelector('[data-model-hint-text]');
    const behavior = reducedMotion ? 'auto' : 'smooth';
    let mode = 'dada';

    /* ---------- pilihan jas / celana ---------- */
    const select = (category, card, animate = true) => {
        selection[category] = card;
        picker.querySelectorAll(`[data-option][data-category="${category}"]`).forEach((option) => {
            option.classList.toggle('is-active', option === card);
            option.setAttribute('aria-pressed', String(option === card));
        });
        if (animate) viewer?.pulse();
        renderSummary();
    };

    const showTab = (name) => {
        tabs.forEach((tab) => {
            const active = tab.dataset.tab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        picker.querySelectorAll('[data-panel]').forEach((panel) => (panel.hidden = panel.dataset.panel !== name));
    };
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => showTab(tab.dataset.tab));
        tab.addEventListener('keydown', (event) => {
            if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
            const next = tabs[(index + (event.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
            next.focus();
            showTab(next.dataset.tab);
        });
    });

    function renderSummary() {
        summary.replaceChildren(
            ...Object.keys(labels).map((category) => {
                const card = selection[category];
                const row = document.createElement('div');
                row.className = 'studio-summary-row';
                const dot = document.createElement('span');
                dot.className = card ? 'studio-swatch' : 'studio-swatch is-empty';
                const text = document.createElement('div');
                text.className = 'studio-summary-text';
                const label = document.createElement('span');
                label.textContent = labels[category];
                const code = document.createElement('strong');
                code.textContent = card ? card.dataset.code : 'Belum dipilih';
                text.append(label, code);
                row.append(dot, text);
                if (card?.dataset.size) {
                    const size = document.createElement('span');
                    size.className = 'studio-size';
                    size.textContent = `Ukuran ${card.dataset.size}`;
                    row.append(size);
                }
                return row;
            }),
        );

        const lines = Object.keys(labels)
            .filter((category) => selection[category])
            .map((category) => {
                const card = selection[category];
                return `- ${labels[category]}: ${card.dataset.code}${card.dataset.size ? ` (ukuran ${card.dataset.size})` : ''}`;
            });
        const message = ['Halo JasKita, saya sudah mencoba padanan di model 3D website JasKita dan ingin menyewa:', ...lines, '', 'Apakah masih tersedia?'].join('\n');
        whatsapp.href = `https://wa.me/${whatsapp.dataset.number}?text=${encodeURIComponent(message)}`;
    }

    function renderOptions(category, items) {
        const panel = picker.querySelector(`[data-panel="${category}"]`);
        picker.querySelector(`[data-tab="${category}"] span`).textContent = String(items.length);

        if (!items.length) {
            const empty = document.createElement('p');
            empty.className = 'studio-empty';
            empty.textContent = `Belum ada ${labels[category].toLowerCase()} yang cocok dengan ukuran kamu. Tanya kami lewat WhatsApp, mungkin ada stok baru.`;
            panel.replaceChildren(empty);
            return;
        }

        panel.replaceChildren(
            ...items.map((item) => {
                const card = document.createElement('button');
                card.type = 'button';
                card.className = 'studio-option';
                card.setAttribute('aria-pressed', 'false');
                Object.assign(card.dataset, { option: '', category, code: item.code, size: item.size || '', photo: item.photo || '', video: item.video || '' });

                const swatch = document.createElement('span');
                swatch.className = 'studio-swatch';
                if (item.photo) {
                    const frame = document.createElement('span');
                    frame.className = 'studio-photo';
                    const img = new Image(56, 70);
                    img.src = item.photo;
                    img.alt = '';
                    img.loading = 'lazy';
                    frame.append(img);
                    card.append(frame);
                } else {
                    card.append(swatch);
                }

                const text = document.createElement('span');
                text.className = 'studio-option-text';
                const code = document.createElement('strong');
                code.textContent = item.code;
                const sub = document.createElement('small');
                sub.textContent = (item.size ? `Ukuran ${item.size}` : 'Tanya ukuran') + (item.video ? ' · ada video' : '');
                text.append(code, sub);
                card.append(text);

                card.addEventListener('click', () => select(category, card));
                return card;
            }),
        );
    }

    /* ---------- buka / tutup panel ---------- */
    const setHint = (text) => {
        if (!modelHint) return;
        modelHint.hidden = !text;
        if (text) modelHintText.textContent = text;
    };

    const showStep = (step) => {
        sizeForm.hidden = step !== 'size';
        resultStep.hidden = step !== 'result';
        setHint(step === 'result' ? 'Klik aku, lihat foto & video!' : '');
    };

    const openPicker = () => {
        if (!picker.hidden) return;
        intro.hidden = true;
        picker.hidden = false;
        openButton.setAttribute('aria-expanded', 'true');
        root.classList.add('is-picking');
        showStep(resultStep.dataset.loaded ? 'result' : 'size');
        if (window.matchMedia('(max-width: 800px)').matches) stage.scrollIntoView({ behavior, block: 'start' });
        else window.scrollTo({ top: root.offsetTop, behavior });
        (resultStep.dataset.loaded ? tabs[0] : sizeForm.querySelector('fieldset:not([disabled]) input'))?.focus({ preventScroll: true });
    };

    picker.querySelector('[data-close-picker]').addEventListener('click', () => {
        picker.hidden = true;
        intro.hidden = false;
        openButton.setAttribute('aria-expanded', 'false');
        root.classList.remove('is-picking');
        setHint('Klik aku, cari jas kamu!');
        openButton.focus({ preventScroll: true });
    });

    // Klik model: sebelum memilih = buka panel; setelah memilih = galeri foto & video.
    const onModelClick = () => {
        if (picker.hidden) openPicker();
        else if (!resultStep.hidden && resultStep.dataset.loaded) openGallery();
    };
    openButton.addEventListener('click', openPicker);
    stage.addEventListener('model-click', onModelClick);
    modelHint?.addEventListener('click', onModelClick);
    stage.querySelector('.hero-stage-fallback')?.addEventListener('click', onModelClick);
    picker.querySelector('[data-open-gallery]').addEventListener('click', () => openGallery());

    // Model melompat kecil berkala saat dibiarkan, supaya pengunjung tahu ia bisa diklik.
    let lastTouch = performance.now();
    stage.addEventListener('pointerdown', () => (lastTouch = performance.now()));
    if (viewer && !reducedMotion) {
        setInterval(() => {
            if (!modelHint?.hidden && !document.hidden && performance.now() - lastTouch > 6000) viewer.pulse();
        }, 6500);
    }

    /* ---------- langkah ukuran ---------- */
    const useMode = (next) => {
        mode = next;
        sizeForm.querySelectorAll('[data-size-mode]').forEach((fieldset) => {
            fieldset.hidden = fieldset.dataset.sizeMode !== next;
            fieldset.disabled = fieldset.dataset.sizeMode !== next;
        });
        sizeForm.querySelectorAll('[data-size-switch]').forEach((row) => (row.hidden = row.dataset.sizeSwitch !== next));
        sizeError.hidden = true;
        sizeForm.querySelector(`[data-size-mode="${next}"] input`)?.focus();
    };
    sizeForm.querySelectorAll('[data-use-mode]').forEach((button) => button.addEventListener('click', () => useMode(button.dataset.useMode)));

    picker.querySelector('[data-change-size]').addEventListener('click', () => {
        showStep('size');
        sizeForm.querySelector('fieldset:not([disabled]) input')?.focus();
    });

    const showError = (message) => {
        sizeError.textContent = message;
        sizeError.hidden = false;
    };

    sizeForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const inputs = [...sizeForm.querySelectorAll(`[data-size-mode="${mode}"] input`)];
        const invalid = inputs.find((input) => !input.checkValidity());
        if (invalid) {
            showError(invalid.value === '' ? `Isi ${invalid.closest('label').firstChild.textContent.trim().toLowerCase()}.` : invalid.validationMessage);
            invalid.focus();
            return;
        }

        const body = { mode, jenis: sizeForm.querySelector('[name="jenis"]:checked').value };
        inputs.forEach((input) => (body[input.name] = input.value));

        submitButton.disabled = true;
        submitButton.textContent = 'Mencari…';
        try {
            const response = await fetch(sizeForm.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify(body),
            });
            const data = await response.json();
            if (!response.ok) {
                showError(Object.values(data.errors || {})[0]?.[0] || 'Ukuran belum bisa diproses. Coba lagi.');
                return;
            }
            showResults(data);
        } catch {
            showError('Koneksi terputus. Coba lagi sebentar.');
        } finally {
            submitButton.disabled = false;
            submitButton.textContent = 'Tampilkan jas yang pas';
        }
    });

    function showResults(data) {
        sizeError.hidden = true;
        const women = data.gender === 'wanita';
        labels.celana = women ? 'Celana/Rok' : 'Celana';
        tabs[1].firstChild.textContent = `${labels.celana} `;
        viewer?.setGender(data.gender);

        const waist = data.bottomSizes.filter((size) => /^\d+$/.test(size));
        const bottom = waist.length ? ` · ${women ? 'bawahan' : 'celana'} ${data.size} / ${waist[0]}–${waist.at(-1)}` : '';
        picker.querySelector('[data-size-label]').textContent = `${data.estimated ? 'Perkiraan ukuran' : 'Ukuran'} jas ${women ? 'wanita' : 'pria'} kamu: ${data.size}${bottom}`;

        const notes = [];
        if (data.nearest.jas) notes.push(`Jas ukuran ${data.size} sedang habis, kami tampilkan ukuran terdekat.`);
        if (data.nearest.celana) notes.push(`${labels.celana} ukuran kamu sedang habis, kami tampilkan ukuran terdekat.`);
        const note = picker.querySelector('[data-result-note]');
        note.textContent = notes.join(' ');
        note.hidden = notes.length === 0;

        for (const category of Object.keys(labels)) {
            renderOptions(category, data.catalog[category]);
            select(category, picker.querySelector(`[data-option][data-category="${category}"]`), category === 'jas');
        }
        resultStep.dataset.loaded = '1';
        stageHint.textContent = 'Klik model untuk lihat foto & video pilihanmu · seret untuk memutar';
        showStep('result');
        showTab('jas');
        tabs[0].focus({ preventScroll: true });
    }

    /* ---------- galeri foto & video dari jas dan celana yang dipilih ---------- */
    const gallery = root.querySelector('[data-gallery]');
    const galleryMedia = gallery.querySelector('[data-gallery-media]');
    const galleryThumbs = gallery.querySelector('[data-gallery-thumbs]');
    const galleryFilter = gallery.querySelector('[data-gallery-filter]');
    const galleryCaption = gallery.querySelector('[data-gallery-caption]');
    let media = [];
    let shown = [];
    let current = 0;
    let filter = 'semua';

    function openGallery() {
        media = [];
        for (const category of Object.keys(labels)) {
            const card = selection[category];
            if (!card) continue;
            const label = `${labels[category]} · ${card.dataset.code}`;
            if (card.dataset.photo) media.push({ type: 'image', src: card.dataset.photo, category, label });
            if (card.dataset.video) media.push({ type: 'video', src: card.dataset.video, category, label });
        }
        filter = 'semua';
        renderFilter();
        if (!gallery.open) gallery.showModal();
        gallery.querySelector('[data-gallery-close]').focus({ preventScroll: true });
    }

    function renderFilter() {
        const options = [['semua', 'Semua'], ...Object.keys(labels).filter((c) => selection[c]).map((c) => [c, `${labels[c]}: ${selection[c].dataset.code}`])];
        galleryFilter.replaceChildren(
            ...options.map(([value, text]) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.textContent = text;
                button.setAttribute('aria-pressed', String(value === filter));
                button.addEventListener('click', () => {
                    filter = value;
                    renderFilter();
                });
                return button;
            }),
        );
        shown = filter === 'semua' ? media : media.filter((item) => item.category === filter);
        galleryThumbs.replaceChildren(
            ...shown.map((item, i) => {
                const thumb = document.createElement('button');
                thumb.type = 'button';
                thumb.className = item.type === 'video' ? 'gallery-thumb is-video' : 'gallery-thumb';
                thumb.setAttribute('aria-label', `${item.type === 'video' ? 'Video' : 'Foto'} ${i + 1}: ${item.label}`);
                const preview = item.type === 'image' ? new Image() : document.createElement('video');
                preview.src = item.type === 'image' ? item.src : `${item.src}#t=0.5`;
                if (item.type === 'image') {
                    preview.alt = '';
                    preview.loading = 'lazy';
                } else {
                    preview.muted = true;
                    preview.preload = 'metadata';
                }
                thumb.append(preview);
                thumb.addEventListener('click', () => show(i));
                return thumb;
            }),
        );
        show(0);
    }

    function show(index) {
        galleryMedia.querySelector('video')?.pause();
        const many = shown.length > 1;
        gallery.querySelector('[data-gallery-prev]').hidden = !many;
        gallery.querySelector('[data-gallery-next]').hidden = !many;
        galleryThumbs.hidden = !many;

        if (!shown.length) {
            const empty = document.createElement('p');
            empty.className = 'gallery-empty';
            empty.textContent = 'Belum ada foto atau video untuk pilihan ini. Tanyakan langsung lewat WhatsApp, kami kirimkan fotonya.';
            galleryMedia.replaceChildren(empty);
            galleryCaption.textContent = '';
            return;
        }

        current = (index + shown.length) % shown.length;
        const item = shown[current];
        let element;
        if (item.type === 'image') {
            element = new Image();
            element.alt = item.label;
        } else {
            element = document.createElement('video');
            Object.assign(element, { controls: true, playsInline: true, muted: true, autoplay: !reducedMotion });
        }
        element.src = item.src;
        galleryMedia.replaceChildren(element);
        galleryCaption.textContent = `${item.label} · ${item.type === 'video' ? 'video' : 'foto'} ${current + 1} dari ${shown.length}`;
        [...galleryThumbs.children].forEach((thumb, i) => thumb.classList.toggle('is-active', i === current));
        galleryThumbs.children[current]?.scrollIntoView({ block: 'nearest', inline: 'center' });
    }

    gallery.querySelector('[data-gallery-prev]').addEventListener('click', () => show(current - 1));
    gallery.querySelector('[data-gallery-next]').addEventListener('click', () => show(current + 1));
    gallery.querySelector('[data-gallery-close]').addEventListener('click', () => gallery.close());
    gallery.addEventListener('close', () => galleryMedia.querySelector('video')?.pause());
    gallery.addEventListener('click', (event) => event.target === gallery && gallery.close());
    gallery.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight') show(current + 1);
        if (event.key === 'ArrowLeft') show(current - 1);
    });
    let swipeX = null;
    galleryMedia.addEventListener('pointerdown', (event) => (swipeX = event.clientX));
    galleryMedia.addEventListener('pointerup', (event) => {
        const dx = swipeX === null ? 0 : event.clientX - swipeX;
        swipeX = null;
        if (Math.abs(dx) > 50 && event.target.tagName !== 'VIDEO') show(current + (dx < 0 ? 1 : -1));
    });
}

/* ======================================================================= */

function createViewer(stage, reducedMotion) {
    const canvas = stage.querySelector('canvas');
    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ canvas, antialias: true, alpha: true, powerPreference: 'high-performance' });
    } catch {
        stage.classList.add('is-unsupported');
        return null;
    }

    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 1.5));
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;

    const scene = new THREE.Scene();
    scene.environment = new THREE.PMREMGenerator(renderer).fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.45;

    const camera = new THREE.PerspectiveCamera(28, 1, 0.1, 50);
    camera.position.set(0.9, 1.3, 4.4);

    /* cahaya: utama, pengisi, dan cahaya tepi dari belakang */
    scene.add(new THREE.HemisphereLight('#ffffff', '#cfc6b8', 0.55));
    const key = new THREE.DirectionalLight('#fff4e6', 2.4);
    key.position.set(2.2, 4, 3);
    key.castShadow = true;
    key.shadow.mapSize.set(1024, 1024);
    Object.assign(key.shadow.camera, { left: -1, right: 1, top: 2, bottom: -0.3 });
    key.shadow.bias = -0.0004;
    key.shadow.normalBias = 0.02;
    key.shadow.radius = 4;
    const fill = new THREE.DirectionalLight('#dfe8ff', 0.7);
    fill.position.set(-3, 2, 1.5);
    const rim = new THREE.DirectionalLight('#ffffff', 1.4);
    rim.position.set(-0.5, 3, -4);
    scene.add(key, fill, rim);

    /* panggung */
    const top = new THREE.Mesh(new THREE.CylinderGeometry(0.62, 0.66, 0.08, 96), new THREE.MeshStandardMaterial({ color: '#f1ebe1', roughness: 0.55 }));
    top.position.y = -0.04;
    top.receiveShadow = true;
    const trim = new THREE.Mesh(new THREE.TorusGeometry(0.62, 0.005, 12, 160), new THREE.MeshStandardMaterial({ color: '#b98a3c', roughness: 0.3, metalness: 1 }));
    trim.rotation.x = Math.PI / 2;
    /* Karakter manusia berjas (.glb dari tools/blender-mcp). Manekin buatan kode dipakai untuk jas wanita
       dan sebagai cadangan bila file karakter gagal dimuat. */
    const outfit = buildOutfit();
    outfit.root.visible = false;
    scene.add(top, trim, outfit.root);
    let character = null;
    let gender = 'pria';
    let body = outfit.root;
    let loaded = false;

    const useBody = () => {
        const human = gender === 'pria' && character;
        if (character) character.visible = Boolean(human);
        outfit.root.visible = !human;
        outfit.showTie(gender !== 'wanita');
        body = human ? character : outfit.root;
    };
    const finishLoading = () => {
        loaded = true;
        born = performance.now(); // animasi masuk panggung dimulai saat model siap
        useBody();
        wake();
    };

    if (stage.dataset.model) {
        new GLTFLoader().load(
            stage.dataset.model,
            (gltf) => {
                character = new THREE.Group();
                character.add(gltf.scene);
                gltf.scene.traverse((node) => {
                    if (!node.isMesh) return;
                    node.castShadow = true;
                    node.receiveShadow = true;
                    if (node.material.alphaTest > 0) node.material.side = THREE.DoubleSide; // rambut, alis, bulu mata
                });
                scene.add(character);
                finishLoading();
            },
            undefined,
            finishLoading, // gagal dimuat: pakai manekin
        );
    } else {
        queueMicrotask(finishLoading);
    }

    /* status loop render; dideklarasikan sebelum listener mana pun memanggil wake() */
    let visible = true;
    let frame = null;
    let born = performance.now();
    let pulseAt = -Infinity;
    let hovering = false;
    let hoverAmount = 0;

    /* kamera orbit: seret untuk memutar; gulir tetap menggulir halaman */
    const controls = new OrbitControls(camera, canvas);
    controls.target.set(0, 0.86, 0);
    Object.assign(controls, { enableDamping: true, dampingFactor: 0.08, enablePan: false, enableZoom: false, minPolarAngle: 0.95, maxPolarAngle: 1.72, rotateSpeed: 0.7 });
    controls.update();
    controls.addEventListener('change', () => wake());

    /* klik singkat tanpa menyeret = "model diklik", dengan riak di titik klik */
    let press = null;
    canvas.addEventListener('pointerdown', (event) => (press = { x: event.clientX, y: event.clientY, at: performance.now() }));
    canvas.addEventListener('pointerup', (event) => {
        if (press && Math.hypot(event.clientX - press.x, event.clientY - press.y) < 6 && performance.now() - press.at < 500) {
            const rect = stage.getBoundingClientRect();
            const dot = document.createElement('span');
            dot.className = 'model-ripple';
            dot.style.left = `${event.clientX - rect.left}px`;
            dot.style.top = `${event.clientY - rect.top}px`;
            stage.append(dot);
            dot.addEventListener('animationend', () => dot.remove());
            pulseAt = performance.now();
            stage.dispatchEvent(new CustomEvent('model-click'));
        }
        press = null;
    });

    /* hover: model sedikit membesar dan terangkat supaya terasa bisa diklik */
    canvas.addEventListener('pointerenter', (event) => {
        if (event.pointerType !== 'mouse') return;
        hovering = true;
        stage.classList.add('is-hover');
        wake();
    });
    canvas.addEventListener('pointerleave', () => {
        hovering = false;
        stage.classList.remove('is-hover');
        wake();
    });

    const resize = () => {
        const { clientWidth: w, clientHeight: h } = stage;
        if (!w || !h) return;
        renderer.setSize(w, h, false);
        camera.aspect = w / h;
        camera.updateProjectionMatrix();
        wake();
    };
    new ResizeObserver(resize).observe(stage);

    /* render hanya saat terlihat */
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        wake();
    }).observe(stage);
    document.addEventListener('visibilitychange', () => wake());

    function wake() {
        if (frame === null && visible && !document.hidden) frame = requestAnimationFrame(tick);
    }

    /* gerak hidup: masuk panggung, bernapas, bergoyang, melompat kecil saat diklik/ganti pilihan */
    function animateBody(now) {
        const t = (now - born) / 1000;
        const ease = 1 - Math.pow(1 - Math.min(t / 1.2, 1), 3);
        const pop = Math.max(0, 1 - (now - pulseAt) / 450);
        hoverAmount += ((hovering ? 1 : 0) - hoverAmount) * 0.12;
        body.position.y = Math.sin(t * 1.7) * 0.006 - (1 - ease) * 0.12 + Math.sin(pop * Math.PI) * 0.025 + hoverAmount * 0.02;
        body.rotation.set(Math.sin(t * 0.9 + 1) * 0.008, (1 - ease) * -0.8 + Math.sin(t * 0.35) * 0.38, Math.sin(t * 0.55) * 0.018);
        body.scale.setScalar((0.92 + 0.08 * ease) * (1 + hoverAmount * 0.025));
        body.scale.y *= 1 + Math.sin(t * 1.7) * 0.004;
    }

    function tick(now) {
        frame = null;
        if (!loaded) return; // tunggu karakter siap supaya tidak berganti model di depan pengunjung
        if (!reducedMotion) animateBody(now);
        const damping = controls.update();
        renderer.render(scene, camera);
        // Tampilkan kanvas setelah frame pertama selesai digambar, supaya tidak ada kedipan.
        if (!stage.classList.contains('is-ready')) requestAnimationFrame(() => stage.classList.add('is-ready'));
        if (!reducedMotion || damping) wake();
    }

    return {
        setGender(next) {
            gender = next;
            if (loaded) useBody();
            wake();
        },
        pulse() {
            pulseAt = performance.now();
            wake();
        },
    };
}
