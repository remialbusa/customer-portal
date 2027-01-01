import * as THREE from 'three';
import { GLTFLoader } from 'three/examples/jsm/loaders/GLTFLoader.js';
import { DRACOLoader } from 'three/examples/jsm/loaders/DRACOLoader.js';
import { OrbitControls } from 'three/examples/jsm/controls/OrbitControls.js';

// The portal's CSP requires a same-origin worker instead of Three r128's blob.
const decoder = new DRACOLoader().setWorkerLimit(2);
decoder.workerSourceURL = '/models/draco/worker.js';
decoder._initDecoder = () => Promise.resolve();
const loader = new GLTFLoader().setDRACOLoader(decoder);

async function loadModel(id) {
    const { scene } = await loader.loadAsync('/models/' + id + '-draco.glb');
    const bounds = new THREE.Box3().setFromObject(scene);
    scene.position.sub(bounds.getCenter(new THREE.Vector3()));
    const model = new THREE.Group();
    model.add(scene);
    model.scale.setScalar(1 / bounds.getBoundingSphere(new THREE.Sphere()).radius);
    return model;
}

export function initScene(studio) {
    const stage = studio.querySelector('.stage');
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true });
    renderer.outputEncoding = THREE.sRGBEncoding;
    renderer.setPixelRatio(Math.min(devicePixelRatio, 2));
    const canvas = renderer.domElement;
    canvas.setAttribute('aria-hidden', 'true');

    const camera = new THREE.PerspectiveCamera(32, 1, .01, 30);
    const key = new THREE.DirectionalLight(0xfffafa, .74);
    key.position.set(-4, 8, 6);
    const world = new THREE.Scene();
    world.add(key, new THREE.HemisphereLight(0xffffff, 0xb3c5ce, .65));

    // The wheel drives the day. Keep two-finger zoom and dragging in OrbitControls.
    stage.addEventListener('wheel', event => event.stopImmediatePropagation(), true);
    const controls = new OrbitControls(camera, stage);
    controls.enabled = false;
    controls.enablePan = false;
    controls.minDistance = 1.55;
    controls.maxDistance = 7;
    const draw = () => renderer.render(world, camera);
    controls.addEventListener('change', draw);
    new ResizeObserver(() => {
        renderer.setSize(stage.clientWidth, stage.clientHeight, false);
        draw();
    }).observe(stage);

    function reset() {
        camera.position.set(.55, .36, 1).setLength(3.65);
        controls.update();
    }

    function adjust(action) {
        if (action === 'reset') return reset();
        if (action === 'in' || action === 'out') {
            camera.position.multiplyScalar(action === 'in' ? .8 : 1.25);
        } else {
            const spherical = new THREE.Spherical().setFromVector3(camera.position);
            if (action === 'ArrowLeft') spherical.theta -= .25;
            if (action === 'ArrowRight') spherical.theta += .25;
            if (action === 'ArrowDown') spherical.phi += .2;
            if (action === 'ArrowUp') spherical.phi -= .2;
            spherical.phi = THREE.MathUtils.clamp(spherical.phi, .05, Math.PI - .05);
            camera.position.setFromSpherical(spherical);
        }
        controls.update();
    }

    studio.querySelectorAll('[data-action]').forEach(button => {
        button.addEventListener('click', () => adjust(button.dataset.action));
    });
    stage.addEventListener('pointerdown', () => studio.classList.add('explored'), { once: true });
    stage.addEventListener('keydown', event => {
        const shortcuts = { '+': 'in', '=': 'in', '-': 'out', Home: 'reset' };
        const action = shortcuts[event.key] || event.key;
        if (event.ctrlKey || event.metaKey || !(event.key in shortcuts || event.key.startsWith('Arrow'))) return;
        event.preventDefault();
        event.stopPropagation();
        adjust(action);
    });

    // The carousel shares one WebGL context. A late load must never replace a newer chapter.
    const cache = new Map();
    let selected;
    let current;
    return async function show(slot) {
        selected = slot;
        controls.enabled = false;
        studio.classList.remove('ready');
        stage.removeAttribute('tabindex');
        const id = slot.dataset.model;
        if (!cache.has(id)) cache.set(id, loadModel(id));
        try {
            const model = await cache.get(id);
            if (selected !== slot) return;
            if (current) world.remove(current);
            current = model;
            world.add(model);
            reset();
            draw();
            slot.append(canvas);
            controls.enabled = true;
            stage.tabIndex = 0;
            studio.classList.add('ready');
        } catch (error) {
            cache.delete(id);
            if (selected === slot) canvas.remove();
            console.warn('Showing the still preview for ' + id, error);
        }
    };
}
