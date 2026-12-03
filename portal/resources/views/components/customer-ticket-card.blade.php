@props(['ticket'])

@php
    $status = (string) $ticket->status;
    $stage = $status === 'COMPLETED'
        ? 3
        : (in_array($status, ['Working on it', 'Awaiting parts'], true) ? 2 : 1);
    $labels = ['Reported', 'In service', 'Resolved'];
    $chipClass = match (true) {
        $status === 'COMPLETED' => 'ok',
        in_array($status, ['Working on it', 'Awaiting parts'], true) => 'am',
        $status === 'OPEN' => 'bl',
        default => '',
    };
    $barColor = match (true) {
        $status === 'COMPLETED' => '#1f6a35',
        $status === 'OPEN' => '#1d4f8f',
        default => '#0b2240',
    };
    $equipment = trim(($ticket->brand ?? '').' '.($ticket->model ?? ''));
    $technician = $ticket->assignedUser?->name ?: 'Assigning…';
    $priority = $ticket->request_type === 'Repair (Urgent)' ? 'Urgent' : 'Normal';
    $number = str_pad((string) $ticket->id, 5, '0', STR_PAD_LEFT);
@endphp

<article class="tix" style="--b:{{ $barColor }}">
    <div class="tx-h">
        <span>{{ $ticket->reference }}</span>
        <span>Service ticket</span>
    </div>
    <div class="tx-b">
        <span class="chip {{ $chipClass }}"><i></i>{{ $ticket->display_status }}</span>
        <h3><a href="{{ route('tickets.show', $ticket->id) }}">{{ $ticket->subject }}</a></h3>
        <div class="mut sm">{{ $equipment !== '' ? $equipment : 'Equipment to confirm' }}</div>
        <div class="tx-f">
            @if($ticket->reported)<div><span class="l">Reported</span><b>{{ $ticket->reported }}</b></div>@endif
            <div><span class="l">Technician</span><b>{{ $technician }}</b></div>
            <div><span class="l">Priority</span><b>{{ $priority }}</b></div>
        </div>
        <div class="jr" role="img" aria-label="Step {{ $stage }} of 3">
            <i class="{{ $stage === 1 ? 'n' : 'd' }}"></i>
            <u class="{{ $stage >= 2 ? 'd' : '' }}"></u>
            <i class="{{ $stage === 2 ? 'n' : ($stage > 2 ? 'd' : '') }}"></i>
            <u class="{{ $stage >= 3 ? 'd' : '' }}"></u>
            <i class="{{ $stage >= 3 ? 'd' : '' }}"></i>
        </div>
        <div class="jl">
            @foreach($labels as $label)<span>{{ $label }}</span>@endforeach
        </div>
    </div>
    <div class="tx-p"></div>
    <div class="tx-s">
        <p>{{ $ticket->display_status }}</p>
        <div class="tx-bc">
            <div>
                <svg width="63" height="34" viewBox="0 0 63 34" fill="#0b2240" aria-hidden="true">
                    <rect x="0" y="0" width="3" height="34"></rect><rect x="9" y="0" width="1" height="34"></rect>
                    <rect x="15" y="0" width="1" height="34"></rect><rect x="21" y="0" width="3" height="34"></rect>
                    <rect x="30" y="0" width="1" height="34"></rect><rect x="36" y="0" width="1" height="34"></rect>
                    <rect x="42" y="0" width="3" height="34"></rect><rect x="51" y="0" width="1" height="34"></rect>
                    <rect x="57" y="0" width="1" height="34"></rect>
                </svg>
                <small>{{ $number }}</small>
            </div>
            @if($status === 'COMPLETED')
                <span class="ws-ticket-fixed">FIXED</span>
            @endif
        </div>
    </div>
</article>
