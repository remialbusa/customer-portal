<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Follow a day of equipment service at MCBIO, from the first sample to the night shift. Sign in to request service and follow repairs.">
    <title>MCBIO Service Portal</title>
    @vite(['resources/css/landing.css', 'resources/js/landing.js'])
</head>
<body>
@php
    $chapters = [
        ['xn-1000', 'XN-1000', '06:30', 'Hematology', 'The first', 'sample',
            'A rack stalls on the morning run. The lab team finds the analyzer by serial number and opens a service request.'],
        ['te-lm835', 'TE-LM835', '10:15', 'Patient care', 'A call from', 'the ward',
            'An infusion pump sounds an alert. A nurse sends the exact message on the display so the service team knows what to look for.'],
        ['fdc-nx700', 'FDC NX700', '14:00', 'Clinical chemistry', 'The next', 'batch',
            'Samples are arriving while the chemistry analyzer is under repair. The shift lead checks the latest update to plan the afternoon.'],
        ['hortig-ptts', 'HÖRTIG PTTS', '19:45', 'Sample transport', 'The night', 'shift',
            'A carrier has stalled twice this week. At handover, the team reviews the tube system’s service history with the incoming crew.'],
    ];
@endphp
<noscript>
    <style>
        .frame nav::before { display: none; }
        main:has(:target) .frame :is(article, .model) { display: none; }
        @foreach($chapters as [$id])
            main:has(#{{ $id }}:target) .frame :is(article, .model):nth-child({{ $loop->iteration }}) { display: block; }
        @endforeach
    </style>
</noscript>
<main aria-label="A day in service" aria-roledescription="carousel">
    <div class="stops" aria-hidden="true">
        @foreach($chapters as [$id])
            <div id="{{ $id }}"></div>
        @endforeach
    </div>
    <div class="frame">
        <a class="skip" href="#main-content">Skip to content</a>
        <header>
            <a class="brand" href="{{ route('home') }}" aria-label="MCBIO Service Portal home">
                <img width="146" height="36" src="{{ asset('images/brand/mcbio-logo.png') }}" alt="MCBIO">
                <span>Service Portal</span>
            </a>
            <a class="help" href="{{ route('help') }}" aria-label="Need access? Help &amp; Support">
                <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4 2c-1 .7-1.5 1.2-1.5 2.3M12 16.5v.1"/></svg>
                <span>Need access?</span>
            </a>
            <a class="login" href="{{ route('login') }}">Sign in
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 18 18 6M7 6h11v11"/></svg>
            </a>
        </header>

        <div id="main-content" class="feature" tabindex="-1">
            <div class="story">
                <div class="chapters" aria-live="polite" aria-atomic="true">
                    @foreach($chapters as [$id, $name, $hour, $place, $line, $end, $text])
                        <article aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $loop->count }}, {{ $name }}">
                            <div class="moment">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    @if($loop->last)
                                        <path d="M21 14A9 9 0 0 1 10 3a9 9 0 1 0 11 11ZM18 3v5m-2.5-2.5h5"/>
                                    @elseif($loop->first)
                                        <path d="M2 17h20M6 21h12M6 17a6 6 0 1 1 12 0M12 3v4M2.5 7.5l2.8 2.8m13.4 0 2.8-2.8"/>
                                    @else
                                        <circle cx="12" cy="12" r="5"/><path d="M12 1v2m0 18v2M1 12h2m18 0h2M4 4l1.6 1.6m12.8 12.8L20 20M4 20l1.6-1.6M18.4 5.6 20 4"/>
                                    @endif
                                </svg>
                                <time datetime="{{ $hour }}">{{ $hour }}</time>
                                {{ $place }}
                            </div>
                            <h1>{{ $line }} <br>{{ $end }}<span>.</span></h1>
                            <p>{{ $text }}</p>
                        </article>
                    @endforeach
                </div>
                <div class="steps">
                    <button type="button" aria-label="Previous chapter" data-step="-1">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12H3m8-8-8 8 8 8"/></svg>
                    </button>
                    <button type="button" aria-label="Next chapter" data-step="1">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h18m-8-8 8 8-8 8"/></svg>
                    </button>
                    <span class="step-detail">
                        <span class="scroll-hint">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="5" y="1" width="14" height="22" rx="7"/><path d="M12 6v4"/></svg>
                            Scroll through the day
                        </span>
                        <span class="position" aria-hidden="true"></span>
                    </span>
                </div>
            </div>

            <div class="studio">
                <div class="dial" aria-hidden="true">
                    <div class="hand"></div>
                </div>
                <div class="stage" role="group" aria-label="Equipment viewer" aria-describedby="instructions">
                    @foreach($chapters as [$id, $name])
                        <div class="model" data-model="{{ $id }}">
                            <img src="{{ asset('models/'.$id.'.webp') }}" alt="{{ $name }}" width="850" height="850" draggable="false">
                        </div>
                    @endforeach
                </div>
                <span class="sr-only" id="instructions">Drag or use the arrow keys to rotate. Pinch or use plus and minus to zoom. Press Home to reset.</span>
                <div class="drag-hint" aria-hidden="true">
                    Drag to rotate
                    <svg viewBox="0 0 80 40"><path d="M2 34Q60 42 72 4m-15 9L73 3l4 17"/></svg>
                </div>
                <div class="tools" role="group" aria-label="Model controls">
                    <button type="button" data-action="in" aria-label="Zoom in" title="Zoom in">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16M12 4v16"/></svg>
                    </button>
                    <button type="button" data-action="out" aria-label="Zoom out" title="Zoom out">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h16"/></svg>
                    </button>
                    <button type="button" data-action="reset" aria-label="Reset view" title="Reset view">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 9a8.5 8.5 0 1 1 0 6M4 3v6h6"/></svg>
                    </button>
                </div>
            </div>
        </div>

        <nav aria-label="Equipment chapters">
            @foreach($chapters as [$id, $name])
                <a href="#{{ $id }}">
                    <img src="{{ asset('models/'.$id.'.webp') }}" alt="" width="80" height="80" draggable="false">
                    {{ $name }}
                </a>
            @endforeach
        </nav>
    </div>
</main>
</body>
</html>
