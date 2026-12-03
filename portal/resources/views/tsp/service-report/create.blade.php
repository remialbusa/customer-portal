<x-app-layout>
    @php
        $ticketReference = $ticket['name'] ?: 'Ticket #' . $ticket['id'];
        $subject = $ticket['column_values']['text_mm5c1w5n']['text'] ?? null;
    @endphp

    <x-slot:documentTitle>File service report · {{ $ticketReference }}</x-slot:documentTitle>

    <div class="tsr-page">
        <header class="tsr-heading">
            <a class="tsr-button tsr-button--secondary" href="{{ route('tsp.tickets.show', ['id' => $ticket['id']]) }}">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 5-7 7 7 7M5 12h14"/></svg>
                Back to ticket
            </a>
            <p class="tsr-reference">{{ $ticketReference }}</p>
            <h1>File service report</h1>
            @if ($subject && $subject !== $ticketReference)
                <p class="tsr-section-note">{{ $subject }}</p>
            @endif
        </header>

        <livewire:tsp.tickets.create-service-report :ticket-number="(string) $ticket['id']" />
    </div>

    @include('partials.sw-register')
</x-app-layout>
