{{-- =============================================================
     Boot skeleton — the in-place loading skeleton.

     Replaces the branded logo loader with a SkeletonView-style
     skeleton drawn on the real page components themselves: controls
     are filled with the skeleton colour, text is hidden and replaced
     by a grey bar on each of its own line boxes, images are hidden
     behind a bar. Nothing is a separate cover, so the page keeps its
     own surfaces, theme and layout while it loads.

     The skeleton state is CSS on html[data-boot], set synchronously
     while the parser is still above the rest of <body>, so the very
     first paint is already a skeleton — no flash of real content.
     Bars are measured from the rendered components at DOMContentLoaded
     and fade in; they are updated in place when the document changes
     under them (Alpine/Livewire hydration, font swaps), never torn
     down and rebuilt, so the sheen does not restart.

     Reveal is a cross-dissolve: html.sk-leaving transitions text and
     controls back to their own colours over 250ms while the bars fade
     out over the same 250ms. Reveal happens once the document has
     loaded.

     variant: console | auth (kept for the layout call sites)
     Add ?boot=hold to the URL to keep the skeleton visible while
     inspecting it (design preview only; not a page state).

     The host carries the status text; motion collapses under
     prefers-reduced-motion with the rest of the portal.
     ============================================================= --}}
@props([
    'variant' => 'console',
    'label' => 'Loading the workspace',
])

<div data-boot-skeleton data-variant="{{ $variant }}" role="status" aria-live="polite" aria-label="{{ $label }}">
    <span class="boot-skeleton-label">{{ $label }}</span>
    <noscript><style>[data-boot-skeleton]{display:none!important}</style></noscript>
    <style>
        [data-boot-skeleton] {
            /* Document-anchored, not fixed: bars are placed at document
               coordinates so a refresh that restores the scroll position
               (and any scrolling while the skeleton is up) keeps the
               placeholders on the components they belong to. */
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            z-index: 2147483000;
            pointer-events: none;
            overflow: hidden;
            /* Invisible until the first bar pass is stamped, then faded
               in — the skeleton never pops onto the page. */
            opacity: 0;
        }
        [data-boot-skeleton].sk-in {
            opacity: 1;
            transition: opacity .18s ease;
        }
        [data-boot-skeleton] .boot-skeleton-label {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        [data-boot-skeleton] .sk-bar {
            position: absolute;
            background: var(--surface-inset);
            border-radius: 3px;
            overflow: hidden;
        }
        [data-boot-skeleton] .sk-bar::after {
            content: "";
            position: absolute;
            inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(100deg, transparent 20%, rgba(255, 255, 255, .55) 50%, transparent 80%);
            animation: sk-sheen 1.5s ease-in-out infinite;
            pointer-events: none;
        }
        @keyframes sk-sheen {
            from { transform: translateX(-100%); }
            to   { transform: translateX(100%); }
        }
        @media (prefers-reduced-motion: reduce) {
            [data-boot-skeleton],
            [data-boot-skeleton] .sk-bar::after {
                transition: none !important;
                animation-duration: 1e-05s !important;
                animation-iteration-count: 1 !important;
            }
        }
    </style>
    <script>
    (function () {
        var el = document.currentScript.parentElement;
        if (!el || el.dataset.bootReady === '1') return;
        el.dataset.bootReady = '1';

        var root = document.documentElement;

        // A Livewire SPA navigation swaps <body> and re-runs this inline
        // script. The next page is already warm, so skip its skeleton.
        if (root.dataset.bootSkeleton === 'skip') {
            el.remove();
            return;
        }

        // Skeleton state from the first paint: the CSS below is keyed on
        // html[data-boot] and this runs before the rest of <body> is
        // parsed, so nothing real is ever visible. Reveal = remove it.
        root.setAttribute('data-boot', '1');

        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
        var still = !!(reduced && reduced.matches);
        var hold = /(?:\?|&)boot=hold(?:&|$)/.test(location.search);

        // Real components, grouped by what the skeleton does to them.
        var FILL = '.ga-input, .ga-toggle, .ga-button, .ga-check input, .landing-cta, .landing-signin, .landing-help';
        var HIDE = '.ga-brand img, .landing-brand img, .landing-model-poster, .landing-model-canvas, .landing-footer img';
        var TEXT = '.ga-eyebrow,.ga-card h1,.ga-lede,.ga-field label,.ga-label,.ga-note,.ga-field-hint,.ga-links,.ga-check,.ga-help-group h2,.ga-help-group summary,.ga-help-group p,.ga-page-head h1,.ga-page-head p,.ga-alert,.ga-back,.ga-footer,.ga-header__nav a,.landing-eyebrow,.landing-hero h1,.landing-lede,.landing-hero__action p,.landing-scene__topline,.landing-chapter,.landing-scene-copy h2,.landing-scene-copy p,.landing-story__intro h2,.landing-story__intro p,.landing-story__band h3,.landing-story__band p,.landing-footer p,.landing-footer a';
        var GRAY = 'var(--surface-inset)';

        // Selector-driven skeleton CSS, built from the same lists the bar
        // scan uses — one source of truth. No !important on the leaving
        // transitions so the portal's global reduced-motion rule (which
        // is !important) still collapses them.
        var css = document.createElement('style');
        css.textContent =
            'html[data-boot] :is(' + FILL + '){color:transparent!important;-webkit-text-fill-color:transparent!important;background:' + GRAY + '!important;border-color:transparent!important;outline:none!important}' +
            'html[data-boot] :is(' + FILL + ')::placeholder{color:transparent!important}' +
            'html[data-boot] :is(' + HIDE + '){opacity:0!important}' +
            'html[data-boot] :is(' + TEXT + '){color:transparent!important;-webkit-text-fill-color:transparent!important}' +
            'html.sk-leaving :is(' + TEXT + '){transition:color .25s ease,-webkit-text-fill-color .25s ease}' +
            'html.sk-leaving :is(' + FILL + '){transition:color .25s ease,background-color .25s ease,border-color .25s ease,-webkit-text-fill-color .25s ease}';
        el.appendChild(css);

        // -- Bar bookkeeping: bars belong to their node and are updated
        // in place, so re-stamps never restart the sheen or move pixels.
        var owners = [];
        function barsFor(node) {
            if (!node._skBars) { node._skBars = []; owners.push(node); }
            return node._skBars;
        }
        function setCount(node, n) {
            var bars = barsFor(node);
            while (bars.length < n) {
                var b = document.createElement('i');
                b.className = 'sk-bar';
                el.appendChild(b);
                bars.push(b);
            }
            while (bars.length > n) bars.pop().remove();
        }
        function place(b, x, y, w, h) {
            b.style.left = x + 'px';
            b.style.top = y + 'px';
            b.style.width = Math.max(4, w) + 'px';
            b.style.height = Math.max(6, h) + 'px';
        }

        // One bar per line box, last line shortened to 70% the way
        // SkeletonView fills multi-line labels. Coordinates are document
        // coordinates, so the bars scroll with the content.
        function textBars(node, sx, sy) {
            var cs = getComputedStyle(node);
            var size = parseFloat(cs.fontSize) || 13;
            var height = Math.max(6, size * .7);
            var boxes = [], widths = [];
            var walker = document.createTreeWalker(node, NodeFilter.SHOW_TEXT);
            for (var t; (t = walker.nextNode());) {
                if (!t.nodeValue.trim()) continue;
                var range = document.createRange();
                range.selectNodeContents(t);
                var rects = range.getClientRects();
                var last = -1, i, box;
                for (i = 0; i < rects.length; i++) if (rects[i].width > 1) last = i;
                for (i = 0; i < rects.length; i++) {
                    box = rects[i];
                    if (box.width <= 1 || box.height <= 1) continue;
                    boxes.push(box);
                    widths.push(box.width * (i === last ? .7 : 1));
                }
            }
            setCount(node, boxes.length);
            var bars = node._skBars;
            for (var j = 0; j < boxes.length; j++) {
                box = boxes[j];
                place(bars[j], box.left + sx, box.top + sy + (box.height - height) / 2, widths[j], height);
            }
        }

        function markedAncestor(node) {
            for (var n = node.parentElement; n; n = n.parentElement) if (n._sk) return true;
            return false;
        }

        function stamp() {
            var nodes, i, node;
            var sx = window.pageXOffset || document.documentElement.scrollLeft || 0;
            var sy = window.pageYOffset || document.documentElement.scrollTop || 0;
            for (i = 0; i < owners.length; i++) owners[i]._skStale = true;

            nodes = document.querySelectorAll(FILL);
            for (i = 0; i < nodes.length; i++) {
                node = nodes[i];
                if (node.closest('[data-boot-skeleton]')) continue;
                node._sk = 'fill';
                node._skStale = false;
            }
            nodes = document.querySelectorAll(HIDE);
            for (i = 0; i < nodes.length; i++) {
                node = nodes[i];
                if (node.closest('[data-boot-skeleton]')) continue;
                var r = node.getBoundingClientRect();
                node._sk = 'hide';
                node._skStale = false;
                setCount(node, r.width > 1 && r.height > 1 ? 1 : 0);
                if (node._skBars.length) place(node._skBars[0], r.left + sx, r.top + sy, r.width, r.height);
            }
            nodes = document.querySelectorAll(TEXT);
            for (i = 0; i < nodes.length; i++) {
                node = nodes[i];
                // Skip anything inside this host or inside an already
                // stamped node, so nothing is measured twice.
                if (node.closest('[data-boot-skeleton]')) continue;
                if (markedAncestor(node)) continue;
                node._sk = 'text';
                node._skStale = false;
                textBars(node, sx, sy);
            }

            // Sweep owners whose node left the lists or the document.
            for (i = owners.length - 1; i >= 0; i--) {
                node = owners[i];
                if (node._skStale || !node.isConnected) {
                    setCount(node, 0);
                    node._skBars = null;
                    node._sk = null;
                    owners.splice(i, 1);
                }
            }

            // Stretch the host over the whole document so bars below the
            // fold are not clipped by its overflow.
            el.style.height = Math.ceil(document.documentElement.scrollHeight) + 'px';
        }

        var settled = false;
        function reveal(immediate) {
            if (settled) return;
            settled = true;
            if (mo) mo.disconnect();
            clearTimeout(moTimer);
            if (immediate || still) {
                root.removeAttribute('data-boot');
                el.remove();
                return;
            }
            // Cross-dissolve: text and controls transition back to their
            // own colours while the bars fade out, same 250ms both ways.
            root.classList.add('sk-leaving');
            root.removeAttribute('data-boot');
            el.style.transition = 'opacity .25s ease';
            el.style.opacity = '0';
            setTimeout(function () {
                el.remove();
                root.classList.remove('sk-leaving');
            }, 280);
        }

        // Late content (templates instantiated by Alpine/Livewire, font
        // swaps that reflow the page) would leave real text next to stale
        // bars, so re-stamp when the document changes under us. Bars are
        // updated in place; our own insertions live in the host.
        var mo = null, moTimer = 0;
        function reapply() {
            if (settled) return;
            clearTimeout(moTimer);
            moTimer = setTimeout(function () {
                if (settled) return;
                try { stamp(); } catch (error) { reveal(true); }
            }, 120);
        }
        function observe() {
            mo = new MutationObserver(function (muts) {
                for (var i = 0; i < muts.length; i++) {
                    var t = muts[i].target;
                    if (!(t && t.closest && t.closest('[data-boot-skeleton]'))) { reapply(); return; }
                }
            });
            mo.observe(document.body, { childList: true, subtree: true });
            window.addEventListener('resize', reapply);
            if (document.fonts && document.fonts.ready) document.fonts.ready.then(reapply, reapply);
        }

        document.addEventListener('livewire:navigate', function () {
            root.dataset.bootSkeleton = 'skip';
            reveal(true);
        }, { once: true });

        window.addEventListener('pageshow', function (event) {
            if (event.persisted) reveal(true);
        });

        // Timers first: even if applying the skeleton throws, the page
        // still reveals itself.
        if (!hold) {
            var started = performance.now();
            var minVisible = still ? 120 : 300;
            var done = function () {
                var wait = Math.max(0, minVisible - (performance.now() - started));
                setTimeout(function () { reveal(false); }, wait);
            };
            if (document.readyState === 'complete') done();
            else window.addEventListener('load', done, { once: true });
            setTimeout(done, 7000);
        }

        var start = function () {
            if (settled) return;
            try {
                stamp();
                observe();
                el.classList.add('sk-in');
            } catch (error) { reveal(true); }
        };
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
        else start();
    })();
    </script>
</div>
