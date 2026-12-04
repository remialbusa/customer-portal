@extends('layouts.workspace')

@section('title', 'Service reports')

@section('content')
    <div class="ws-wrap ws-report-record">
        <header class="ws-report-heading">
            <p class="ws-eb">Service workspace</p>
            <h1>Service reports</h1>
            <p class="ws-mut">Review completed tickets and open saved service reports.</p>
        </header>

        <div class="ws-stack">
            <section id="completed-tickets" aria-labelledby="completed-tickets-heading">
                <div class="ws-section-head">
                    <h2 id="completed-tickets-heading">Completed tickets</h2>
                    @unless ($completedTicketsUnavailable)
                        <a class="ws-btn ws-btn--green" href="{{ route('tsp.reports.completed.export') }}">Export to Excel (CSV)</a>
                    @endunless
                </div>

                @if ($completedTicketsUnavailable)
                    <p class="ws-notice" role="status">Completed tickets are temporarily unavailable. Try again in a few minutes.</p>
                @elseif ($completedTickets === [])
                    <div class="ws-empty"><p>No completed tickets yet.</p></div>
                @else
                    <table class="ws-report-list ws-report-list--completed ws-card" aria-labelledby="completed-tickets-heading" role="table">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th scope="col" role="columnheader">Request</th>
                                <th scope="col" role="columnheader">Subject</th>
                                <th scope="col" role="columnheader">Customer</th>
                                <th scope="col" role="columnheader">Last updated</th>
                                <th scope="col" role="columnheader">Service report</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($completedTickets as $ticket)
                                <tr role="row">
                                    <th scope="row" role="rowheader">
                                        <a class="ws-report-request" href="{{ route('tsp.tickets.show', $ticket['id']) }}">{{ $ticket['reference'] }}</a>
                                    </th>
                                    <td role="cell">
                                        <span class="ws-report-mobile-label" aria-hidden="true">Subject</span>
                                        <span>{{ $ticket['subject'] }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="ws-report-mobile-label" aria-hidden="true">Customer</span>
                                        <span>{{ $ticket['customer'] }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="ws-report-mobile-label" aria-hidden="true">Last updated</span>
                                        @if ($ticket['updatedAt'])
                                            <time datetime="{{ $ticket['updatedAt']->toIso8601String() }}">{{ $ticket['updatedAt']->format('M j, Y g:i a') }}</time>
                                        @else
                                            <span>Not recorded</span>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        @if ($ticket['reportId'] !== null)
                                            <a class="ws-btn ws-btn--plain ws-report-action" href="{{ route('tsp.service-reports.show', $ticket['reportId']) }}"
                                               aria-label="View report for {{ $ticket['reference'] }}">View report</a>
                                        @else
                                            <span class="ws-mut">No report available</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            <section aria-labelledby="saved-reports-heading">
                <div class="ws-section-head">
                    <h2 id="saved-reports-heading">Your reports</h2>
                    <a class="ws-btn ws-btn--plain" href="{{ route('tsp.dashboard') }}">Open service queue</a>
                </div>

                @if ($reports->isEmpty())
                    <div class="ws-empty">
                        <h3>No service reports yet.</h3>
                        <p class="ws-sm">Choose a request in the service queue to create its report.</p>
                    </div>
                @else
                    <table class="ws-report-list ws-card" aria-labelledby="saved-reports-heading" role="table">
                        <thead role="rowgroup">
                            <tr role="row">
                                <th scope="col" role="columnheader">Request</th>
                                <th scope="col" role="columnheader">Service outcome</th>
                                <th scope="col" role="columnheader">Author</th>
                                <th scope="col" role="columnheader">Saved</th>
                                <th scope="col" role="columnheader">Report</th>
                            </tr>
                        </thead>
                        <tbody role="rowgroup">
                            @foreach ($reports as $report)
                                <tr role="row">
                                    <th scope="row" role="rowheader">
                                        <a class="ws-report-request" href="{{ route('tsp.tickets.show', $report->monday_ticket_id) }}">#{{ $report->monday_ticket_id }}</a>
                                        @if (filled($report->problem_and_concerns))
                                            <p class="ws-mut ws-sm">{{ \Illuminate\Support\Str::limit($report->problem_and_concerns, 80) }}</p>
                                        @endif
                                    </th>
                                    <td role="cell">
                                        <span class="ws-report-mobile-label" aria-hidden="true">Service outcome</span>
                                        <span>{{ $report->statusLabel() ?: 'Recorded' }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="ws-report-mobile-label" aria-hidden="true">Author</span>
                                        <span>{{ $report->user?->name ?? 'Former account' }}</span>
                                    </td>
                                    <td role="cell">
                                        <span class="ws-report-mobile-label" aria-hidden="true">Saved</span>
                                        @if ($report->created_at)
                                            <time datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->format('M j, g:i a') }}</time>
                                        @else
                                            <span>Not recorded</span>
                                        @endif
                                    </td>
                                    <td role="cell">
                                        <a class="ws-btn ws-btn--plain ws-report-action" href="{{ route('tsp.service-reports.show', $report->id) }}"
                                           aria-label="View report for request #{{ $report->monday_ticket_id }}">View report</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif

                @if ($reports->hasPages())
                    <div class="ws-report-pagination">{{ $reports->links() }}</div>
                @endif
            </section>
        </div>
    </div>
@endsection
