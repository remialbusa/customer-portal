const sceneShell = document.querySelector('.landing-scene-shell');
const sceneLinks = [...document.querySelectorAll('[data-scene-link]')];
const viewport = document.querySelector('.landing-scene__viewport');
const controls = document.querySelector('.landing-model-controls');
const zoomInButton = controls?.querySelector('[data-view-action="zoom-in"]');
const zoomOutButton = controls?.querySelector('[data-view-action="zoom-out"]');
const viewByChapter = {
    '#scene-report': 'rack',
    '#scene-progress': 'front',
    '#scene-history': 'three',
};

let sceneApi = null;
let viewerVisible = false;
const skeletonGone = () => !document.documentElement.hasAttribute('data-boot') && !document.querySelector('[data-boot-skeleton]');
let bootReady = skeletonGone();

function maybeStartDemo() {
    if (!sceneApi || !bootReady || !viewerVisible) return;
    sceneApi.startDemo();
}

const bootHooks = [];

function onBootReady(run) {
    if (bootReady) {
        run();
        return;
    }
    bootHooks.push(run);
    if (bootHooks.length > 1) return;
    const observer = new MutationObserver(() => {
        if (!skeletonGone()) return;
        bootReady = true;
        observer.disconnect();
        bootHooks.splice(0).forEach((hook) => hook());
    });
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-boot'] });
    observer.observe(document.body, { childList: true, subtree: true });
}

function syncZoomControls() {
    if (!sceneApi) return;
    const limits = sceneApi.zoomLimits();
    zoomInButton?.setAttribute('aria-disabled', String(limits.in));
    zoomOutButton?.setAttribute('aria-disabled', String(limits.out));
}

function syncCurrentChapter() {
    const current = window.location.hash || '#scene-report';

    sceneLinks.forEach((link) => {
        if (link.getAttribute('href') === current) {
            link.setAttribute('aria-current', 'true');
        } else {
            link.removeAttribute('aria-current');
        }
    });

    sceneApi?.setView(window.location.hash ? viewByChapter[current] || 'three' : 'three');
    syncZoomControls();
}

window.addEventListener('hashchange', syncCurrentChapter);
syncCurrentChapter();

function loadViewer() {
    import('./landing-model.js')
        .then(({ initScene }) => {
            sceneApi = initScene(viewport);
            if (sceneApi) {
                viewport.tabIndex = 0;
                syncCurrentChapter();
                onBootReady(maybeStartDemo);
            }
        })
        .catch(() => {});
}

if (viewport) {
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) return;
            observer.disconnect();
            loadViewer();
        }, { rootMargin: '240px' });
        observer.observe(viewport);
    } else {
        loadViewer();
    }

    if ('IntersectionObserver' in window) {
        const visibilityObserver = new IntersectionObserver((entries) => {
            viewerVisible = entries.some((entry) => entry.isIntersecting);
            sceneApi?.setVisible(viewerVisible);
            maybeStartDemo();
        }, { threshold: 0.5 });
        visibilityObserver.observe(viewport);
    } else {
        viewerVisible = true;
    }

    viewport.addEventListener('keydown', (event) => {
        if (!sceneApi || event.target !== viewport || sceneShell?.dataset.webgl !== 'ready') return;
        const step = 0.22;
        if (event.key === 'ArrowLeft') sceneApi?.rotateBy(-step);
        else if (event.key === 'ArrowRight') sceneApi?.rotateBy(step);
        else if (event.key === 'ArrowUp') sceneApi?.rotateBy(0, -step);
        else if (event.key === 'ArrowDown') sceneApi?.rotateBy(0, step);
        else return;
        event.preventDefault();
    });
}

controls?.addEventListener('click', (event) => {
    const button = event.target.closest('[data-view-action]');
    if (!button || !sceneApi || button.getAttribute('aria-disabled') === 'true') return;

    if (button.dataset.viewAction === 'rotate-left') sceneApi.rotateBy(-0.3);
    if (button.dataset.viewAction === 'rotate-right') sceneApi.rotateBy(0.3);
    if (button.dataset.viewAction === 'zoom-in') sceneApi.zoomBy(1);
    if (button.dataset.viewAction === 'zoom-out') sceneApi.zoomBy(-1);
    if (button.dataset.viewAction === 'reset') sceneApi.reset();
    syncZoomControls();
});

const demoButton = document.querySelector('[data-demo-toggle]');
demoButton?.addEventListener('click', () => {
    if (!sceneApi) return;
    const paused = sceneApi.togglePause();
    demoButton.textContent = paused ? 'Play demo' : 'Pause demo';
    demoButton.setAttribute('aria-pressed', String(paused));
});

const guideElements = [...document.querySelectorAll('[data-landing-guide]')];
const guideTrail = document.querySelector('[data-landing-trail]');
const guideCta = document.querySelector('.landing-cta');
const guideReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');

let guideStarted = false;
let guideInView = true;

let trailStarted = false;
let trailVisible = !('IntersectionObserver' in window);
let trailQueued = false;
let trailTimer = 0;

function guideCanRun() {
    return guideInView && !document.hidden && !guideReducedMotion.matches;
}

function trailCanRun() {
    return trailStarted && trailVisible && !document.hidden && !guideReducedMotion.matches;
}

function trailSync() {
    guideTrail?.classList.toggle('is-paused', !trailCanRun());
}

function queueTrail() {
    if (!guideTrail || trailQueued || trailStarted || !guideStarted || !trailVisible) return;
    trailQueued = true;
    trailTimer = window.setTimeout(() => {
        trailQueued = false;
        trailStarted = true;
        guideTrail.classList.add('is-running');
        trailSync();
    }, 600);
}

function guideSync() {
    const paused = !guideCanRun();
    guideElements.forEach((guide) => guide.classList.toggle('is-paused', paused));
    trailSync();
}

function startGuide() {
    if (guideStarted) return;
    guideStarted = true;
    guideElements.forEach((guide) => guide.classList.add('is-intro'));
    guideElements.forEach((guide) => {
        const dot = guide.querySelector('.landing-guide-dot');
        dot?.addEventListener('animationend', () => {
            guideElements.forEach((item) => item.classList.add('is-looping'));
        }, { once: true });
    });
    queueTrail();
    guideSync();
}

if (guideCta && 'IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
        guideInView = entries.some((entry) => entry.isIntersecting);
        guideSync();
    }, { threshold: 0.2 }).observe(guideCta);
}

if (guideTrail && 'IntersectionObserver' in window) {
    new IntersectionObserver((entries) => {
        trailVisible = entries.some((entry) => entry.isIntersecting);
        if (!trailVisible && !trailStarted) {
            window.clearTimeout(trailTimer);
            trailQueued = false;
        }
        queueTrail();
        trailSync();
    }, { threshold: 0.5 }).observe(guideTrail);
}

document.addEventListener('visibilitychange', guideSync);
guideReducedMotion.addEventListener?.('change', guideSync);

onBootReady(startGuide);
