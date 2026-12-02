<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MCBIO Service Portal for hospital and laboratory teams. Report technical service issues, follow progress and review service history.">
    <meta name="theme-color" content="#0a2540">
    <title>MCBIO Service Portal</title>
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body class="mcbio-landing">
    <x-boot-skeleton variant="auth" label="Loading the service portal" />
    <a class="landing-skip" href="#main-content">Skip to content</a>

    <header class="landing-header">
        <div class="landing-container landing-header__inner">
            <a class="landing-brand" href="{{ route('home') }}" aria-label="MCBIO Service Portal home">
                <img src="{{ asset('images/brand/mcbio-logo.png') }}" alt="MC BioTechnical Solutions Inc." width="1024" height="252" fetchpriority="high">
            </a>
            <nav class="landing-header__actions" aria-label="Primary">
                <a class="landing-help" href="{{ route('help') }}" aria-label="Help &amp; Support">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M9.8 9a2.3 2.3 0 0 1 4.4 1c0 1.6-2.2 1.8-2.2 3.3"></path><path d="M12 16.8h.01"></path></svg>
                    <span>Help &amp; Support</span>
                </a>
                <a class="landing-signin" href="{{ route('login') }}">Sign in</a>
            </nav>
        </div>
    </header>

    <main id="main-content">
        <section class="landing-hero" aria-labelledby="landing-title">
            <div class="landing-container landing-hero__grid">
                <div class="landing-hero__copy">
                    <p class="landing-eyebrow">MCBIO Service Portal</p>
                    <h1 id="landing-title">Laboratory service,<br class="landing-hero__break"> <em>in view.</em></h1>
                    <p class="landing-lede">A clear path from equipment issue to service update, built for hospital and laboratory teams.</p>
                    <div class="landing-hero__action">
                        <a class="landing-cta" href="{{ route('login') }}">
                            <span>Sign in</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14"></path><path d="m13 6 6 6-6 6"></path></svg>
                            <span class="landing-guide landing-guide--desktop" data-landing-guide aria-hidden="true">
                                <svg viewBox="0 0 150 192" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <g transform="rotate(-4 50 178)">
                                        <text class="landing-guide-label" x="26" y="176">Start here</text>
                                        <path class="landing-guide-squig" pathLength="1" d="M28 184 q8 -5 16 0 t16 0 t16 0 t16 0 t16 0"></path>
                                    </g>
                                    <g class="landing-guide-nudge">
                                        <path class="landing-guide-shaft" pathLength="1" d="M30 150 C22 125 30 100 52 86 C74 72 96 80 94 100 C92 118 66 112 66 92 C66 70 84 50 110 30"></path>
                                        <path class="landing-guide-head" d="M86 34 Q98 33 110 30 Q105 41 100 52"></path>
                                        <path class="landing-guide-spark landing-guide-s1" d="M120 22 L128 14"></path>
                                        <path class="landing-guide-spark landing-guide-s2" d="M124 34 L134 32"></path>
                                        <path class="landing-guide-spark landing-guide-s3" d="M112 18 L114 8"></path>
                                        <circle class="landing-guide-dot" cx="138" cy="20" r="2.5"></circle>
                                        <circle class="landing-guide-dot" cx="118" cy="2" r="2"></circle>
                                    </g>
                                </svg>
                            </span>
                            <span class="landing-guide landing-guide--mobile" data-landing-guide aria-hidden="true">
                                <svg viewBox="0 0 180 108" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                    <g transform="rotate(-3 140 96)">
                                        <text class="landing-guide-label" x="176" y="98">Start here</text>
                                        <path class="landing-guide-squig" pathLength="1" d="M106 104 q8 -5 16 0 t16 0 t16 0 t16 0"></path>
                                    </g>
                                    <g transform="translate(26 58) rotate(-132) translate(-110 -30)">
                                        <g class="landing-guide-nudge">
                                            <path class="landing-guide-shaft" pathLength="1" d="M30 150 C22 125 30 100 52 86 C74 72 96 80 94 100 C92 118 66 112 66 92 C66 70 84 50 110 30"></path>
                                            <path class="landing-guide-head" d="M86 34 Q98 33 110 30 Q105 41 100 52"></path>
                                            <path class="landing-guide-spark landing-guide-s1" d="M120 22 L128 14"></path>
                                            <path class="landing-guide-spark landing-guide-s2" d="M124 34 L134 32"></path>
                                            <path class="landing-guide-spark landing-guide-s3" d="M112 18 L114 8"></path>
                                            <circle class="landing-guide-dot" cx="138" cy="20" r="2.5"></circle>
                                            <circle class="landing-guide-dot" cx="118" cy="2" r="2"></circle>
                                        </g>
                                    </g>
                                </svg>
                            </span>
                        </a>
                        <p>Use your invited work email to sign in. <a href="{{ route('help') }}">Need access?</a></p>
                    </div>
                    <div class="landing-guide-side" data-guide-side>
                        <div class="landing-trail" data-landing-trail>
                            <p class="landing-trail-caption">From issue to update</p>
                            <ol class="landing-trail-steps">
                                <li><span class="landing-trail-node"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 6v7.5M12 17.6v.01"></path></svg></span><span class="landing-trail-label">Report the issue</span></li>
                                <li><span class="landing-trail-node"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="8"></circle><path d="M12 8v4l3 2"></path></svg></span><span class="landing-trail-label">Follow the service</span></li>
                                <li><span class="landing-trail-node"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="landing-trail-tick" d="M5 12.5l4.5 4.5L19 7.5"></path></svg></span><span class="landing-trail-label">See the update</span></li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div class="landing-hero__visual">
                    <span id="scene-report" class="landing-scene-target" aria-hidden="true"></span>
                    <span id="scene-progress" class="landing-scene-target" aria-hidden="true"></span>
                    <span id="scene-history" class="landing-scene-target" aria-hidden="true"></span>

                    <div class="landing-scene-shell">
                        <div class="landing-scene">
                            <div class="landing-scene__topline">
                                <span>Sysmex XN-1000 / product view</span>
                                <span class="landing-scene__label">
                                    <span class="landing-scene__label-report">Sampler rack</span>
                                    <span class="landing-scene__label-progress">Front cover</span>
                                    <span class="landing-scene__label-history">Three-quarter</span>
                                </span>
                            </div>

                            <div class="landing-scene__viewport" data-landing-scene data-logo-src="{{ asset('images/brand/sysmex-logo.png') }}" aria-label="Interactive product view of the Sysmex XN-1000 analyzer. Drag horizontally or use the arrow keys to rotate.">
                                <div class="landing-scene__grid" aria-hidden="true"></div>
                                <img class="landing-model-poster" src="{{ asset('images/brand/sysmex-xn1000-poster.png') }}" alt="Sysmex XN-1000 hematology analyzer, three-quarter product view" width="1344" height="842">
                                <div class="landing-model-canvas" aria-hidden="true"></div>
                                <div class="landing-model-controls" role="group" aria-label="3D view controls">
                                    <button type="button" class="landing-model-btn" data-view-action="rotate-left" aria-label="Rotate view left" title="Rotate left">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 14 4 9l5-5"></path><path d="M4 9h10a6 6 0 0 1 0 12h-3"></path></svg>
                                    </button>
                                    <button type="button" class="landing-model-btn" data-view-action="rotate-right" aria-label="Rotate view right" title="Rotate right">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 14 5-5-5-5"></path><path d="M20 9H10a6 6 0 0 0 0 12h3"></path></svg>
                                    </button>
                                    <button type="button" class="landing-model-btn" data-view-action="zoom-in" aria-label="Zoom in" title="Zoom in">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"></circle><path d="m15 15 5 5M7 10h6m-3-3v6"></path></svg>
                                    </button>
                                    <button type="button" class="landing-model-btn" data-view-action="zoom-out" aria-label="Zoom out" title="Zoom out">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="10" cy="10" r="6"></circle><path d="m15 15 5 5M7 10h6"></path></svg>
                                    </button>
                                    <button type="button" class="landing-model-btn" data-view-action="reset" aria-label="Reset view" title="Reset view">
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 11a8 8 0 1 1 2.3 6M4 5v6h6"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="landing-scene__footer">
                                <span class="landing-scene__marker" aria-hidden="true"><i></i><i></i><i></i></span>
                                <p>Drag horizontally to rotate. Use the view buttons or arrow keys.</p>
                                <button type="button" class="landing-demo-toggle" data-demo-toggle aria-pressed="false">Pause demo</button>
                            </div>
                        </div>

                        <nav class="landing-chapters" aria-label="Instrument chapters">
                            <a class="landing-chapter landing-chapter--report" href="#scene-report" data-scene-link aria-controls="scene-copy-report">
                                <span>01</span><strong>Report an issue</strong>
                            </a>
                            <a class="landing-chapter landing-chapter--progress" href="#scene-progress" data-scene-link aria-controls="scene-copy-progress">
                                <span>02</span><strong>Follow progress</strong>
                            </a>
                            <a class="landing-chapter landing-chapter--history" href="#scene-history" data-scene-link aria-controls="scene-copy-history">
                                <span>03</span><strong>Review history</strong>
                            </a>
                        </nav>

                        <div class="landing-scene-copies">
                            <section id="scene-copy-report" class="landing-scene-copy landing-scene-copy--report" aria-labelledby="scene-copy-report-title">
                                <h2 id="scene-copy-report-title">Start at the sampler rack.</h2>
                                <p>Identify the equipment, describe the fault and submit a service request.</p>
                            </section>
                            <section id="scene-copy-progress" class="landing-scene-copy landing-scene-copy--progress" aria-labelledby="scene-copy-progress-title">
                                <h2 id="scene-copy-progress-title">Inspect the front cover.</h2>
                                <p>Return to your request to check progress and keep the conversation in one place.</p>
                            </section>
                            <section id="scene-copy-history" class="landing-scene-copy landing-scene-copy--history" aria-labelledby="scene-copy-history-title">
                                <h2 id="scene-copy-history-title">See the whole instrument.</h2>
                                <p>Request details and service updates stay together for future reference.</p>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="landing-story" aria-labelledby="landing-story-title">
            <div class="landing-container">
                <div class="landing-story__intro">
                    <p class="landing-eyebrow">How the portal works</p>
                    <h2 id="landing-story-title">One clear line through service.</h2>
                    <p>Report an issue, follow the progress, and review the service record from one account.</p>
                </div>

                <ol class="landing-story__band">
                    <li>
                        <h3>Report an issue</h3>
                        <p>Choose the equipment and describe the fault.</p>
                    </li>
                    <li>
                        <h3>Follow the progress</h3>
                        <p>Watch the request through service updates.</p>
                    </li>
                    <li>
                        <h3>Review service history</h3>
                        <p>Keep the signed record for later reference.</p>
                    </li>
                </ol>
            </div>
        </section>
    </main>

    <footer class="landing-footer">
        <div class="landing-container landing-footer__inner">
            <img src="{{ asset('images/brand/mcbio-logo.png') }}" alt="MC BioTechnical Solutions Inc." width="1024" height="252" loading="lazy">
            <p>Technical service for hospital and laboratory teams.</p>
            <a href="{{ route('help') }}">Help &amp; Support</a>
        </div>
    </footer>
</body>
</html>
