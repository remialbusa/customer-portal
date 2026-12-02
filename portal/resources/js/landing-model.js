import * as THREE from 'three';

// Product-only geometry ported from the supplied Sysmex XN-1000 reference.
// three.js: three@0.128.0, MIT license (https://github.com/mrdoob/three.js).
// centimetre space: X right, Y up, Z toward the viewer.
const BT = 9, BH = 68, BW = 36, BD = 32, bx = 8, bz = -6, zf = bz + BD / 2;

const VIEWS = {
    three: { position: [180, 100, 260], target: [0, 40, 0], label: 'Three-quarter' },
    front: { position: [0, 55, 310], target: [0, 40, 0], label: 'Front cover' },
    rack: { position: [80, 100, 240], target: [0, 24, 12], label: 'Sampler rack' },
    side: { position: [315, 55, 0], target: [0, 40, 0], label: 'Side' },
};

const clamp = (v, min, max) => Math.max(min, Math.min(max, v));

export function initScene(root) {
    const host = root.querySelector('.landing-model-canvas') || root;
    const shell = root.closest('.landing-scene-shell');
    if (!host || !shell || typeof THREE.WebGLRenderer !== 'function') return false;

    let renderer;
    try {
        renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    } catch (error) {
        return false;
    }

    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(32, 1, 1, 1400);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    host.appendChild(renderer.domElement);

    scene.add(new THREE.HemisphereLight(0xffffff, 0x9aa3b0, 0.9));
    const sun = new THREE.DirectionalLight(0xffffff, 0.75);
    sun.position.set(90, 170, 130);
    sun.castShadow = true;
    sun.shadow.mapSize.set(2048, 2048);
    Object.assign(sun.shadow.camera, { left: -120, right: 120, top: 120, bottom: -120, near: 10, far: 520 });
    scene.add(sun);
    const fill = new THREE.DirectionalLight(0xffffff, 0.3);
    fill.position.set(-120, 60, 100);
    scene.add(fill);
    const ground = new THREE.Mesh(new THREE.PlaneGeometry(700, 700), new THREE.ShadowMaterial({ opacity: 0.2 }));
    ground.rotation.x = -Math.PI / 2;
    ground.receiveShadow = true;
    scene.add(ground);

    const mat = (color, options = {}) => new THREE.MeshStandardMaterial(Object.assign({ color, roughness: 0.5, metalness: 0.05 }, options));
    const WHITE = mat(0xf0f2f5, { roughness: 0.36 });
    const GRAY = mat(0xb9bfc8);
    const DARK = mat(0x2a2e35, { roughness: 0.6 });
    const STEEL = mat(0xc9ced6, { metalness: 0.7, roughness: 0.3 });
    const GREEN = mat(0x7be88c, { emissive: 0x4ddc6a, emissiveIntensity: 0.8 });
    const RAIL = mat(0x7d8591, { metalness: 0.5, roughness: 0.35 });

    const unit = new THREE.Group();
    scene.add(unit);

    function add(mesh, x, y, z, parent = unit) {
        mesh.position.set(x, y, z);
        mesh.castShadow = true;
        mesh.receiveShadow = true;
        parent.add(mesh);
        return mesh;
    }

    function box(w, h, d, material, x, y, z, parent) {
        return add(new THREE.Mesh(new THREE.BoxGeometry(w, h, d), material), x, y, z, parent);
    }

    function cyl(r, h, material, x, y, z, parent) {
        return add(new THREE.Mesh(new THREE.CylinderGeometry(r, r, h, 24), material), x, y, z, parent);
    }

    function roundedShape(shape, x, y, w, h, r) {
        shape.moveTo(x + r, y);
        shape.lineTo(x + w - r, y);
        shape.quadraticCurveTo(x + w, y, x + w, y + r);
        shape.lineTo(x + w, y + h - r);
        shape.quadraticCurveTo(x + w, y + h, x + w - r, y + h);
        shape.lineTo(x + r, y + h);
        shape.quadraticCurveTo(x, y + h, x, y + h - r);
        shape.lineTo(x, y + r);
        shape.quadraticCurveTo(x, y, x + r, y);
    }

    function roundedBox(w, h, d, r, material, x, y, z, parent, bevel = 0.6, plan = false) {
        const a = plan ? d : h;
        const e = plan ? h : d;
        const sw = w - 2 * bevel;
        const sh = a - 2 * bevel;
        const shape = new THREE.Shape();
        roundedShape(shape, -sw / 2, -sh / 2, sw, sh, Math.min(r, sw / 2 - 0.01, sh / 2 - 0.01));
        const geometry = new THREE.ExtrudeGeometry(shape, {
            depth: e - 2 * bevel,
            bevelEnabled: true,
            bevelThickness: bevel,
            bevelSize: bevel,
            bevelSegments: 4,
            curveSegments: 8,
        });
        geometry.translate(0, 0, -(e - 2 * bevel) / 2);
        if (plan) geometry.rotateX(-Math.PI / 2);
        return add(new THREE.Mesh(geometry, material), x, y, z, parent);
    }

    function canvasTexture(w, h, draw) {
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        draw(canvas.getContext('2d'));
        const texture = new THREE.CanvasTexture(canvas);
        texture.anisotropy = 8;
        return texture;
    }

    function roundRect(ctx, x, y, w, h, r) {
        ctx.beginPath();
        ctx.moveTo(x + r, y);
        ctx.arcTo(x + w, y, x + w, y + h, r);
        ctx.arcTo(x + w, y + h, x, y + h, r);
        ctx.arcTo(x, y + h, x, y, r);
        ctx.arcTo(x, y, x + w, y, r);
        ctx.closePath();
    }

    // Sampler base and rack channel.
    roundedBox(78, 7.5, 52, 6, WHITE, -3, 3.75, 2, unit, 2.2, true);
    roundedBox(74, 1.6, 33, 3, WHITE, -3, 8.3, -6, unit, 0.6, true);
    roundedBox(74, 1.6, 4, 1.5, WHITE, -3, 8.3, 26, unit, 0.6, true);
    roundedBox(3, 1.6, 13.5, 1.2, WHITE, -38.5, 8.3, 17.25, unit, 0.5, true);
    roundedBox(3, 1.6, 13.5, 1.2, WHITE, 32.5, 8.3, 17.25, unit, 0.5, true);
    box(68, 0.15, 13.5, mat(0xd3d7de), -3, 7.6, 17.25, unit);
    box(68, 0.8, 1, RAIL, -3, 8, 14, unit);
    box(68, 0.8, 1, RAIL, -3, 8, 21, unit);

    // Analyzer body, light strip, cavity and sample probe.
    roundedBox(BW, BH, BD, 2.5, WHITE, bx, BT + BH / 2, bz, unit, 3.2);
    box(34, 0.5, 0.5, DARK, bx, BT + 32.6, zf + 0.1, unit);
    box(33.4, 0.5, 0.4, GREEN, bx, BT + 32, zf + 0.1, unit);
    box(35, 1, 2.4, mat(0xd5d8de, { roughness: 0.4 }), bx, BT + 30.6, zf + 1.2, unit);
    box(32, 27, 0.6, DARK, bx, BT + 16.5, zf + 0.2, unit);
    cyl(0.35, 10, STEEL, bx - 7, BT + 19, zf + 1.5, unit);
    box(4, 2.2, 1.6, GRAY, bx - 7, BT + 25, zf + 1.2, unit);

    // Official Sysmex artwork, vendored as a same-origin local asset.
    const logoSrc = root.dataset.logoSrc || '/images/brand/sysmex-logo.png';
    const logoTex = new THREE.TextureLoader().load(logoSrc, () => {
        shell.dataset.logo = 'ready';
        render();
    });
    const logo = new THREE.Mesh(
        new THREE.PlaneGeometry(11, 3.379),
        new THREE.MeshBasicMaterial({ map: logoTex, transparent: true })
    );
    logo.position.set(bx - 7.5, BT + BH - 8.5, zf + 0.03);
    unit.add(logo);

    // Silver front cover with the physical recess, power light and two buttons.
    const cover = new THREE.Group();
    cover.position.set(bx, BT + 30, zf + 1.4);
    unit.add(cover);
    roundedBox(34, 28.5, 1.6, 1.2, mat(0xc8ccd2, { metalness: 0.3, roughness: 0.35 }), 0, -14.25, 0, cover, 0.5);
    const coverFace = new THREE.Mesh(
        new THREE.PlaneGeometry(33, 27.8),
        new THREE.MeshStandardMaterial({
            metalness: 0.25,
            roughness: 0.38,
            map: canvasTexture(680, 580, (ctx) => {
                let gradient = ctx.createLinearGradient(0, 0, 0, 580);
                gradient.addColorStop(0, '#cdd0d6');
                gradient.addColorStop(0.55, '#c3c7cd');
                gradient.addColorStop(1, '#dcdfe4');
                ctx.fillStyle = gradient;
                ctx.fillRect(0, 0, 680, 580);
                gradient = ctx.createLinearGradient(0, 0, 680, 0);
                gradient.addColorStop(0, 'rgba(70,76,88,.3)');
                gradient.addColorStop(0.14, 'rgba(70,76,88,0)');
                gradient.addColorStop(0.85, 'rgba(255,255,255,0)');
                gradient.addColorStop(1, 'rgba(255,255,255,.25)');
                ctx.fillStyle = gradient;
                ctx.fillRect(0, 0, 680, 580);
                roundRect(ctx, 145, 279, 110, 228, 34);
                ctx.fillStyle = '#dadde2';
                ctx.fill();
                ctx.lineWidth = 6;
                ctx.strokeStyle = '#9097a1';
                ctx.stroke();
                ctx.fillStyle = '#4be07a';
                ctx.shadowColor = '#4be07a';
                ctx.shadowBlur = 14;
                ctx.beginPath();
                ctx.arc(480, 246, 8, 0, 6.29);
                ctx.fill();
                ctx.shadowBlur = 0;
                [330, 406].forEach((y, i) => {
                    ctx.beginPath();
                    ctx.arc(480, y, 27, 0, 6.29);
                    ctx.fillStyle = '#e3e6ea';
                    ctx.fill();
                    ctx.lineWidth = 4;
                    ctx.strokeStyle = '#a4aab3';
                    ctx.stroke();
                    ctx.fillStyle = ctx.strokeStyle = '#8a919b';
                    if (!i) {
                        ctx.beginPath();
                        ctx.moveTo(471, 318);
                        ctx.lineTo(471, 342);
                        ctx.lineTo(492, 330);
                        ctx.fill();
                    } else {
                        ctx.lineWidth = 5;
                        ctx.beginPath();
                        ctx.moveTo(468, 399);
                        ctx.lineTo(492, 399);
                        ctx.moveTo(468, 413);
                        ctx.lineTo(492, 413);
                        ctx.stroke();
                    }
                });
            }),
        })
    );
    coverFace.position.set(0, -14.25, 0.81);
    cover.add(coverFace);

    // Vendor sampler rack, tube stand, gloved loader and IPU.
    const rack = new THREE.Group();
    rack.position.set(0, 7.6, 17.5);
    unit.add(rack);
    box(14.4, 1.2, 6.4, mat(0x3a3d42), 0, 0.6, 0, rack);

    const SX = (i) => -5.2 + i * 2.6;
    const TC = [0x7e57c2, 0xe5484d, 0x3b8eea, 0xf1c40f, 0x2ecc71];
    const glass = mat(0xdfeaf5, { transparent: true, opacity: 0.4, roughness: 0.1 });
    const blood = mat(0x8f1d1d, { roughness: 0.3 });

    const stand = new THREE.Group();
    stand.position.set(-24, 9.1, 2);
    unit.add(stand);
    box(15, 1.4, 5, mat(0x4a5563), 0, 0.7, 0, stand);

    const tubes = TC.map((color) => {
        const tube = new THREE.Group();
        cyl(0.8, 8.4, glass, 0, 4.2, 0, tube);
        cyl(0.65, 5, blood, 0, 2.5, 0, tube);
        cyl(0.9, 1.6, mat(color), 0, 8.6, 0, tube);
        unit.add(tube);
        return tube;
    });

    function resetTubes() {
        tubes.forEach((tube, index) => {
            unit.attach(tube);
            tube.position.set(-24 + SX(index), 10.5, 2);
            tube.rotation.set(0, 0, 0);
        });
    }
    resetTubes();

    const hand = new THREE.Group();
    hand.visible = false;
    scene.add(hand);
    const GL = mat(0x57b3e6, { roughness: 0.55 });
    box(3.8, 1.8, 2.8, GL, 0, 2.4, 0, hand);
    [-1.35, -0.45, 0.45, 1.35].forEach((x) => cyl(0.46, 3.2, GL, x, 0.7, 1.4, hand));
    cyl(0.52, 2.6, GL, 0, 1, -1.4, hand);
    const arm = new THREE.Group();
    arm.position.set(0, 3.3, 0);
    hand.add(arm);
    arm.quaternion.setFromUnitVectors(new THREE.Vector3(0, 1, 0), new THREE.Vector3(0.25, 0.75, 0.6).normalize());
    cyl(1.5, 14, GL, 0, 7, 0, arm);
    cyl(2.2, 18, WHITE, 0, 23, 0, arm);

    const REST = [-14, 44, 36];
    const TL = [];
    let loading = false;
    let si = 0;
    let stepT = 0;
    let from = REST.slice();
    let carry = null;

    function buildTL() {
        TL.length = 0;
        for (let i = 0; i < 5; i += 1) {
            const a = -24 + SX(i);
            const b = rack.position.x + SX(i);
            TL.push(
                { to: [a, 27.1, 2], d: 0.9 },
                { to: [a, 19.1, 2], d: 0.4 },
                { to: [a, 19.1, 2], d: 0.15, ev: 'grab', i },
                { to: [a, 29.1, 2], d: 0.4 },
                { to: [(a + b) / 2, 36, 10], d: 0.5 },
                { to: [b, 27.4, 17.5], d: 0.5 },
                { to: [b, 17.4, 17.5], d: 0.45 },
                { to: [b, 17.4, 17.5], d: 0.15, ev: 'drop', i },
                { to: [b, 25.4, 17.5], d: 0.4 }
            );
        }
        TL.push({ to: REST, d: 0.9, ev: 'end' });
    }

    function stepAnim(dt) {
        if (!loading) return;
        const step = TL[si];
        stepT += dt;
        const k = Math.min(1, stepT / step.d);
        const eased = k * k * (3 - 2 * k);
        hand.position.set(
            from[0] + (step.to[0] - from[0]) * eased,
            from[1] + (step.to[1] - from[1]) * eased,
            from[2] + (step.to[2] - from[2]) * eased
        );
        if (carry) carry.position.set(hand.position.x, hand.position.y - 8.6, hand.position.z);
        if (k < 1) return;
        if (step.ev === 'grab') carry = tubes[step.i];
        if (step.ev === 'drop') {
            const tube = tubes[step.i];
            rack.attach(tube);
            tube.position.set(SX(step.i), 1.2, 0);
            carry = null;
        }
        if (step.ev === 'end') {
            loading = false;
            hand.visible = false;
            return;
        }
        from = step.to;
        si += 1;
        stepT = 0;
    }

    roundedBox(13.8, 7, 5.8, 1.6, mat(0x2a2522, { transparent: true, opacity: 0.78, roughness: 0.15 }), 0, 4.7, 0, rack, 0.9);

    const ipu = new THREE.Group();
    ipu.position.set(54, 0, -6);
    ipu.visible = true;
    shell.dataset.ipu = 'visible';
    scene.add(ipu);
    cyl(8, 1.6, DARK, 0, 0.8, 0, ipu);
    cyl(1.5, 56, GRAY, 0, 29, 0, ipu);
    const monitor = new THREE.Group();
    monitor.position.set(0, 62, 2);
    monitor.rotation.y = -0.35;
    ipu.add(monitor);
    roundedBox(38, 26, 2.6, 1.5, DARK, 0, 0, 0, monitor, 0.6);

    const scr = new THREE.Mesh(
        new THREE.PlaneGeometry(35, 22.6),
        new THREE.MeshBasicMaterial({
            map: canvasTexture(700, 452, (ctx) => {
                ctx.fillStyle = '#eef2f7';
                ctx.fillRect(0, 0, 700, 452);
                ctx.fillStyle = '#0b5cab';
                ctx.fillRect(0, 0, 700, 44);
                ctx.fillStyle = '#fff';
                ctx.font = 'bold 22px system-ui,sans-serif';
                ctx.fillText('Analyzer · Sample No. 0001', 16, 30);
                [['WBC', '6.42', '10³/µL'], ['RBC', '4.81', '10⁶/µL'], ['HGB', '14.2', 'g/dL'], ['HCT', '42.5', '%'], ['PLT', '248', '10³/µL']].forEach((row, index) => {
                    const y = 96 + index * 62;
                    ctx.fillStyle = index % 2 ? '#e3e9f1' : '#fff';
                    ctx.fillRect(16, y - 32, 668, 52);
                    ctx.fillStyle = '#1c2430';
                    ctx.font = '22px system-ui,sans-serif';
                    ctx.fillText(row[0], 32, y);
                    ctx.font = 'bold 24px system-ui,sans-serif';
                    ctx.fillText(row[1], 200, y);
                    ctx.font = '19px system-ui,sans-serif';
                    ctx.fillStyle = '#5b6676';
                    ctx.fillText(row[2], 330, y);
                });
            }),
        })
    );
    scr.position.z = 1.35;
    monitor.add(scr);

    const modelBounds = new THREE.Box3().setFromObject(unit);
    modelBounds.union(new THREE.Box3().setFromObject(ipu));

    // Camera orbit state; no damping, no idle loop, no auto-rotation.
    const target = new THREE.Vector3();
    let baseRadius = 260;
    let frameFactor = 1;
    let theta = 0;
    let phi = 1;
    let currentView = 'three';
    let scheduled = false;
    const minZoom = 0.8;
    const maxZoom = 1.4;

    function paint() {
        renderer.render(scene, camera);
    }

    function render() {
        if (scheduled) return;
        scheduled = true;
        requestAnimationFrame(() => {
            scheduled = false;
            paint();
        });
    }

    function applyCamera() {
        const radius = baseRadius * frameFactor;
        camera.position.set(
            target.x + radius * Math.sin(phi) * Math.sin(theta),
            target.y + radius * Math.cos(phi),
            target.z + radius * Math.sin(phi) * Math.cos(theta)
        );
        camera.lookAt(target);
        camera.updateMatrixWorld();
        shell.dataset.camera = `${theta.toFixed(3)},${phi.toFixed(3)}`;
        let minX = Infinity, maxX = -Infinity, minY = Infinity, maxY = -Infinity;
        for (const x of [modelBounds.min.x, modelBounds.max.x]) {
            for (const y of [modelBounds.min.y, modelBounds.max.y]) {
                for (const z of [modelBounds.min.z, modelBounds.max.z]) {
                    const point = new THREE.Vector3(x, y, z).project(camera);
                    minX = Math.min(minX, point.x);
                    maxX = Math.max(maxX, point.x);
                    minY = Math.min(minY, point.y);
                    maxY = Math.max(maxY, point.y);
                }
            }
        }
        shell.dataset.frame = [minX, maxX, minY, maxY].map((value) => value.toFixed(2)).join(',');
        render();
    }

    function setView(name) {
        const view = VIEWS[name] || VIEWS.three;
        currentView = VIEWS[name] ? name : 'three';
        shell.dataset.view = currentView;
        const position = new THREE.Vector3(...view.position);
        target.set(...view.target);
        const offset = position.clone().sub(target);
        baseRadius = offset.length();
        theta = Math.atan2(offset.x, offset.z);
        phi = clamp(Math.acos(offset.y / baseRadius), 0.2, Math.PI * 0.52);
        camera.zoom = 1;
        camera.updateProjectionMatrix();
        applyCamera();
        return view.label;
    }

    function reset() {
        setView(currentView);
    }

    function rotateBy(horizontal, vertical = 0) {
        theta += horizontal;
        phi = clamp(phi + vertical, 0.2, Math.PI * 0.52);
        applyCamera();
    }

    function zoomBy(step) {
        camera.zoom = clamp((Math.round(camera.zoom * 10) + step) / 10, minZoom, maxZoom);
        camera.updateProjectionMatrix();
        applyCamera();
    }

    function zoomLimits() {
        return { in: camera.zoom >= maxZoom, out: camera.zoom <= minZoom };
    }

    // Vendor-timed sequence, looped. No timing multiplier and no idle frame loop.
    const demo = {
        started: false,
        playing: false,
        visible: true,
        manualPaused: false,
        raf: 0,
        last: 0,
        phase: 'idle',
        cycles: 0,
        runElapsed: 0,
        ipuElapsed: 0,
    };
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const RUN_PERIOD = (Math.PI * 2) / 0.6;
    const IPU_DWELL = 3;
    let door = 0;
    let doorTarget = 0;

    function phase(name) {
        if (shell.dataset.phase === name) return;
        shell.dataset.phase = name;
        demo.phase = name;
    }

    function setGreen(running, elapsed = 0) {
        GREEN.emissive.setHex(running ? 0x3b8eea : 0x4ddc6a);
        GREEN.color.setHex(running ? 0x7fc4ff : 0x7be88c);
        GREEN.emissiveIntensity = running ? 0.7 + 0.3 * Math.sin(elapsed * 6) : 0.8;
    }

    function stepDoor(dt) {
        door += (doorTarget - door) * Math.min(1, dt * 4);
        cover.rotation.x = door;
    }

    function resetSourceState() {
        resetTubes();
        rack.position.x = 0;
        hand.visible = false;
        loading = false;
        si = 0;
        stepT = 0;
        from = REST.slice();
        carry = null;
        door = 0;
        doorTarget = 0;
        cover.rotation.x = 0;
        demo.runElapsed = 0;
        demo.ipuElapsed = 0;
        setGreen(false);
    }

    function startLoad() {
        resetTubes();
        rack.position.x = 0;
        buildTL();
        from = REST.slice();
        hand.position.set(...REST);
        hand.visible = true;
        si = 0;
        stepT = 0;
        carry = null;
        loading = true;
    }

    function showStaticState() {
        demo.playing = false;
        if (demo.raf) cancelAnimationFrame(demo.raf);
        demo.raf = 0;
        resetSourceState();
        tubes.forEach((tube, index) => {
            rack.attach(tube);
            tube.position.set(SX(index), 1.2, 0);
            tube.rotation.set(0, 0, 0);
        });
        shell.dataset.demo = 'static';
        phase('ipu');
        paint();
    }

    function tick(now) {
        if (!demo.playing) return;
        if (!demo.visible || document.hidden || demo.manualPaused) {
            pauseDemo();
            return;
        }
        if (!demo.last) demo.last = now;
        const dt = (now - demo.last) / 1000;
        demo.last = now;

        if (demo.phase === 'cover-open') {
            doorTarget = -1.25;
            stepDoor(dt);
            if (door <= -1.23) {
                phase('cover-close');
                doorTarget = 0;
            }
        } else if (demo.phase === 'cover-close') {
            stepDoor(dt);
            if (door >= -0.02) {
                door = 0;
                cover.rotation.x = 0;
                startLoad();
                phase('load');
            }
        } else if (demo.phase === 'load') {
            stepAnim(dt);
            if (!loading) {
                rack.position.x = 0;
                demo.runElapsed = 0;
                phase('run');
            }
        } else if (demo.phase === 'run') {
            demo.runElapsed += dt;
            rack.position.x = Math.sin(demo.runElapsed * 0.6) * 20;
            setGreen(true, demo.runElapsed);
            if (demo.runElapsed >= RUN_PERIOD) {
                rack.position.x = 0;
                setGreen(false);
                demo.ipuElapsed = 0;
                phase('ipu');
            }
        } else if (demo.phase === 'ipu') {
            demo.ipuElapsed += dt;
            if (demo.ipuElapsed >= IPU_DWELL) {
                demo.cycles += 1;
                shell.dataset.cycles = String(demo.cycles);
                resetSourceState();
                phase('cover-open');
            }
        }

        paint();
        demo.raf = requestAnimationFrame(tick);
    }

    function startDemo() {
        if (demo.started) return;
        demo.started = true;
        shell.dataset.demo = 'playing';
        shell.dataset.cycles = '0';
        if (reducedMotion.matches) {
            showStaticState();
            return;
        }
        resetSourceState();
        phase('cover-open');
        demo.last = 0;
        demo.playing = !demo.manualPaused;
        if (demo.playing) demo.raf = requestAnimationFrame(tick);
    }

    function pauseDemo() {
        if (!demo.playing) return;
        demo.playing = false;
        if (demo.raf) cancelAnimationFrame(demo.raf);
        demo.raf = 0;
        if (!demo.manualPaused) shell.dataset.demo = 'paused';
    }

    function resumeDemo() {
        if (!demo.started || demo.playing || demo.manualPaused || !demo.visible || document.hidden || reducedMotion.matches) return;
        demo.last = 0;
        demo.playing = true;
        shell.dataset.demo = 'playing';
        demo.raf = requestAnimationFrame(tick);
    }

    function setVisible(visible) {
        demo.visible = visible;
        if (visible) resumeDemo();
        else pauseDemo();
    }

    function togglePause() {
        demo.manualPaused = !demo.manualPaused;
        if (demo.manualPaused) pauseDemo();
        else resumeDemo();
        shell.dataset.demo = demo.manualPaused ? 'paused' : 'playing';
        return demo.manualPaused;
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) pauseDemo();
        else resumeDemo();
    });

    reducedMotion.addEventListener?.('change', (event) => {
        if (event.matches && demo.started) showStaticState();
    });

    function resize() {
        const width = host.clientWidth;
        const height = host.clientHeight;
        if (!width || !height) return;
        renderer.setSize(width, height, false);
        shell.dataset.viewport = `${Math.round(width)}x${Math.round(height)}`;
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        frameFactor = Math.max(1, 1.25 / camera.aspect);
        applyCamera();
    }

    const observer = new ResizeObserver(resize);
    observer.observe(host);
    resize();
    setView('three');
    if (reducedMotion.matches) showStaticState();
    shell.dataset.webgl = 'ready';

    renderer.domElement.addEventListener('webglcontextlost', (event) => {
        event.preventDefault();
        shell.dataset.webgl = 'failed';
        observer.disconnect();
    });

    let activeId = null;
    let lastX = 0;
    let lastY = 0;
    let dragging = false;

    host.addEventListener('pointerdown', (event) => {
        if (event.pointerType === 'mouse' && event.button !== 0) return;
        activeId = event.pointerId;
        lastX = event.clientX;
        lastY = event.clientY;
        dragging = event.pointerType !== 'touch';
        if (dragging) {
            try { host.setPointerCapture(event.pointerId); } catch (error) { /* synthetic pointer */ }
        }
    });

    host.addEventListener('pointermove', (event) => {
        if (event.pointerId !== activeId) return;
        const dx = event.clientX - lastX;
        const dy = event.clientY - lastY;
        if (!dragging) {
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
            if (Math.abs(dx) <= Math.abs(dy)) {
                activeId = null;
                return;
            }
            dragging = true;
            host.setPointerCapture(event.pointerId);
            lastX = event.clientX;
            lastY = event.clientY;
            return;
        }
        lastX = event.clientX;
        lastY = event.clientY;
        rotateBy(-dx * 0.006, -dy * 0.003);
    });

    const endDrag = (event) => {
        if (event.pointerId !== activeId) return;
        activeId = null;
        dragging = false;
        if (host.hasPointerCapture(event.pointerId)) host.releasePointerCapture(event.pointerId);
    };
    host.addEventListener('pointerup', endDrag);
    host.addEventListener('pointercancel', endDrag);

    return { setView, rotateBy, reset, zoomBy, zoomLimits, startDemo, setVisible, togglePause };
}
