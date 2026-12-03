<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\MondayClient;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class CustomerDashboardController extends Controller
{
    public function index(Request $request, MondayClient $monday): View
    {
        $user = $request->user();
        [$tickets, $mondayUnreachable] = $this->loadTickets($request, $monday);
        $counts = $tickets->countBy('stage');

        return view('customer.console.dashboard', [
            'user' => $user,
            'tickets' => $tickets->take(6),
            'stats' => [
                'open' => $counts->get(1, 0),
                'in_progress' => $counts->get(2, 0),
                'awaiting' => 0,
                'resolved' => $counts->get(3, 0),
            ],
            'machines' => $user->machines()->orderByDesc('is_primary')->orderBy('brand')->limit(4)->get(),
            'mondayUnreachable' => $mondayUnreachable,
        ]);
    }

    public function requests(Request $request, MondayClient $monday): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', 'in:active,completed'],
        ]);
        [$tickets, $mondayUnreachable] = $this->loadTickets($request, $monday);
        $activeFilter = $filters['status'] ?? 'all';
        $query = mb_strtolower(trim((string) ($filters['q'] ?? '')));

        $tickets = $tickets->filter(function ($ticket) use ($query, $activeFilter) {
            $matchesStatus = match ($activeFilter) {
                'active' => $ticket->stage < 3,
                'completed' => $ticket->stage === 3,
                default => true,
            };

            return $matchesStatus && ($query === '' || str_contains(
                mb_strtolower(implode(' ', [$ticket->reference, $ticket->subject, $ticket->brand, $ticket->model, $ticket->id])),
                $query
            ));
        });

        return view('customer.console.requests', compact('tickets', 'filters', 'activeFilter', 'mondayUnreachable'));
    }

    public function equipment(Request $request): View
    {
        $user = $request->user();
        $machines = $user->machines()->orderByDesc('is_primary')->orderBy('brand')->get();

        return view('customer.console.equipment', compact('user', 'machines'));
    }

    public function equipmentHistory(Request $request, MondayClient $monday, int $id): View
    {
        $machine = $request->user()->machines()->findOrFail($id);
        [$tickets, $mondayUnreachable] = $this->loadTickets($request, $monday);
        $tickets = $tickets->filter(fn ($ticket) => $ticket->brand && $ticket->model
            && strcasecmp(trim($ticket->brand), trim($machine->brand)) === 0
            && strcasecmp(trim($ticket->model), trim($machine->model)) === 0);

        return view('customer.equipment-show', compact('machine', 'tickets', 'mondayUnreachable'));
    }

    public function profile(Request $request, MondayClient $monday): View
    {
        [$tickets, $mondayUnreachable] = $this->loadTickets($request, $monday);

        return view('customer.console.profile', [
            'requestCount' => $mondayUnreachable ? null : $tickets->count(),
        ]);
    }

    private function loadTickets(Request $request, MondayClient $monday): array
    {
        $user = $request->user();
        try {
            $items = collect($monday->ticketsForCustomer($user->email));
        } catch (Throwable $exception) {
            Log::error('Customer workspace: Monday unreachable', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return [collect(), true];
        }

        $tspNames = MondayClient::resolveTspNames($items->pluck('tsp_person_ids')->flatten()->filter()->unique()->values()->all());
        $tickets = $items->sortByDesc('id', SORT_STRING)->map(function (array $ticket) use ($tspNames) {
            $columns = $ticket['item']['column_values'] ?? [];
            $statusText = (string) ($ticket['status_text'] ?? '');
            $status = mb_strtolower($statusText);
            $displayStatus = trim($statusText) ?: 'Received';
            $stage = match (true) {
                str_contains($status, 'resolv'), str_contains($status, 'closed'),
                str_contains($status, 'done'), str_contains($status, 'complete') => 3,
                str_contains($status, 'progress'), str_contains($status, 'working'),
                str_contains($status, 'await') => 2,
                default => 1,
            };
            $assigned = collect($ticket['tsp_person_ids'] ?? [])->map(fn ($id) => $tspNames[$id] ?? null)->filter()->join(', ');

            return (object) [
                'id' => $ticket['id'],
                'reference' => $ticket['name'] ?: '#' . $ticket['id'],
                'subject' => $ticket['subject_text'] ?: $ticket['name'],
                'status' => match ($stage) {
                    3 => 'COMPLETED',
                    2 => str_contains($status, 'await') ? 'Awaiting parts' : 'Working on it',
                    default => 'OPEN',
                },
                'stage' => $stage,
                'display_status' => $displayStatus,
                'brand' => $columns['text_mm5apcrc']['text'] ?? null,
                'model' => $columns['text_mm5am2kf']['text'] ?? null,
                'request_type' => $ticket['request_type_text'] ?? null,
                'assignedUser' => $assigned ? (object) ['name' => $assigned] : null,
                'reported' => $columns['date']['text'] ?? null,
            ];
        });

        return [$tickets->values(), false];
    }
}
