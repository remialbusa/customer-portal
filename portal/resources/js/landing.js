const root = document.documentElement;
const studio = document.querySelector('.studio');
const frame = document.querySelector('.frame');
const stories = [...frame.querySelectorAll('article')];
const models = [...studio.querySelectorAll('.model')];
const links = [...frame.querySelectorAll('nav a')];
const stops = [...document.querySelector('.stops').children];
const reduced = matchMedia('(prefers-reduced-motion: reduce)');
const last = stories.length - 1;
const angles = stories.map(story => {
    const [hour, minute] = story.querySelector('time').dateTime.split(':').map(Number);
    return hour * 30 + minute / 2;
});
const skies = ['#92ddbd', '#95cff3', '#ffc789', '#ada7ea'];
const accents = ['#096849', '#185d91', '#914408', '#524391'];
let active = -1;
let showModel;
let transition;
root.classList.add('enhanced');
const step = stops[1].offsetTop - stops[0].offsetTop;

function select(index) {
    active = index;
    frame.querySelector('.position').textContent = (index + 1) + ' / ' + stories.length;
    if (location.hash && links.some(link => link.hash === location.hash)) {
        history.replaceState(null, '', links[index].hash);
    }
    stories.forEach((story, i) => {
        story.setAttribute('aria-hidden', i !== index);
        models[i].setAttribute('aria-hidden', i !== index);
        if (i === index) links[i].setAttribute('aria-current', 'step');
        else links[i].removeAttribute('aria-current');
    });
    root.style.setProperty('--accent', accents[index]);
    studio.querySelector('.stage').setAttribute('aria-label', links[index].textContent.trim());
    showModel?.(models[index]);
}

// Use the same timeline for scroll scrubbing and direct jumps between nonadjacent chapters.
function paint(start, end, t, direction = 1) {
    const position = start + (end - start) * t;
    const angle = angles[start] + (angles[end] - angles[start]) * t;
    frame.style.setProperty('--angle', angle + 'deg');
    frame.style.setProperty('--sky', `color-mix(in srgb, ${skies[start]}, ${skies[end]} ${t * 100}%)`);
    frame.style.setProperty('--progress', position * 100 + '%');

    stories.forEach((story, i) => {
        const offset = i === start ? -t : i === end ? 1 - t : 1;
        const distance = Math.abs(offset);
        story.style.opacity = Math.max(0, 1 - distance * 2);
        story.style.transform = `translateY(${direction * offset * 60}px)`;
        models[i].style.opacity = Math.max(0, 1 - distance ** 1.5);
        models[i].style.transform = `translateX(${direction * offset * 79}%) scale(${1 - distance * .56})`;
    });
}

function render() {
    const progress = Math.max(0, Math.min(last, window.scrollY / step));
    if (transition && progress === active && !reduced.matches) return;
    cancelAnimationFrame(transition);
    transition = null;
    const index = Math.round(progress);
    if (index !== active) select(index);
    const position = reduced.matches ? index : progress;
    const start = Math.floor(position);
    paint(start, Math.min(start + 1, last), position - start);
}

function goTo(index) {
    const start = active;
    const end = (index + stories.length) % stories.length;
    if (start === end) return;
    cancelAnimationFrame(transition);
    stops[end].scrollIntoView({ behavior: 'instant' });
    select(end);
    if (reduced.matches) return paint(end, end, 0);

    // Adjacent arrows wrap around the carousel without flashing intermediate chapters.
    const begin = performance.now();
    function move(now) {
        const fraction = Math.max(0, Math.min(1, (now - begin) / 560));
        const t = fraction * fraction * (3 - 2 * fraction);
        paint(start, end, t, Math.sign(index - start));
        transition = fraction < 1 ? requestAnimationFrame(move) : null;
    }
    transition = requestAnimationFrame(move);
}

document.querySelectorAll('[data-step]').forEach(button => {
    button.addEventListener('click', () => goTo(active + Number(button.dataset.step)));
});
links.forEach((link, i) => link.addEventListener('click', event => {
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    history.replaceState(null, '', link.hash);
    goTo(i);
}));
document.addEventListener('keydown', event => {
    if (event.altKey || event.ctrlKey || event.metaKey) return;
    if (event.key !== 'ArrowRight' && event.key !== 'ArrowLeft') return;
    event.preventDefault();
    goTo(active + (event.key === 'ArrowRight' ? 1 : -1));
});

// Some wheels send a whole page in one event, bypassing CSS snap stops.
// Leave fine scrolling, browser zoom and scrolling past the ends to the browser.
window.addEventListener('wheel', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.deltaMode !== WheelEvent.DOM_DELTA_PIXEL) return;
    if (Math.abs(event.deltaY) < step || Math.abs(event.deltaX) > Math.abs(event.deltaY)) return;
    const next = active + Math.sign(event.deltaY);
    if (next < 0 || next > last || !event.cancelable || frame.offsetHeight > innerHeight) return;
    event.preventDefault();
    if (!transition) goTo(next);
}, { passive: false, capture: true });

// Swipe across the story to change chapters. Gestures on the equipment rotate or zoom it.
let swipe;
frame.addEventListener('touchstart', event => {
    swipe = event.touches.length === 1 && !event.target.closest('.stage') ? event.touches[0] : null;
}, { passive: true });
frame.addEventListener('touchend', event => {
    if (!swipe) return;
    const dx = event.changedTouches[0].clientX - swipe.clientX;
    const dy = event.changedTouches[0].clientY - swipe.clientY;
    swipe = null;
    if (Math.abs(dx) > Math.max(50, Math.abs(dy) * 1.5)) goTo(active - Math.sign(dx));
});

window.addEventListener('scroll', render, { passive: true });
reduced.addEventListener('change', render);
const initial = links.findIndex(link => link.hash === location.hash);
if (initial > 0) stops[initial].scrollIntoView();
render();

import('./landing-model.js').then(({ initScene }) => {
    showModel = initScene(studio);
    showModel(models[active]);
}).catch(error => console.warn('Using still previews for this browser.', error));
