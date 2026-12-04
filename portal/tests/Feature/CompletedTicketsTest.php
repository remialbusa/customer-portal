<?php

namespace Tests\Feature;

use App\Models\ServiceReport;
use App\Models\User;
use App\Services\MondayClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CompletedTicketsTest extends TestCase
{
    use RefreshDatabase;

    public function test_archived_tickets_are_scoped_and_exported_safely_across_monday_pages(): void
    {
        $engineer = User::factory()->create(['role' => 'fse', 'monday_id' => '1101']);
        $customer = User::factory()->create(['role' => 'customer']);
        ServiceReport::create([
            'monday_ticket_id' => '7301', 'user_id' => $engineer->id,
            'author_role' => 'fse', 'service_status' => 'completed',
        ]);

        $export = route('tsp.reports.completed.export');
        $this->get($export)->assertRedirect(route('login'));
        $this->actingAs($customer)->get($export)->assertForbidden();

        $cols = config('services.monday.tickets_columns');
        $item = static fn (string $id, string $subject, string $status, int $assignee) => [
            'id' => $id, 'name' => 'SR-'.$id, 'updated_at' => '2026-12-01T01:23:00Z',
            'column_values' => [
                ['id' => $cols['status'], 'text' => $status],
                ['id' => $cols['subject'], 'text' => $subject],
                ['id' => $cols['account_name'], 'display_value' => 'Example lab'],
                ['id' => $cols['tsp'], 'value' => json_encode(['personsAndTeams' => [['id' => $assignee]]])],
            ],
        ];
        $api = 'https://monday.test/v2';
        $this->app->instance(MondayClient::class, new MondayClient('fixture-only', $api));
        Http::preventStrayRequests();
        Http::fake([$api => Http::sequence()
            ->push(['data' => ['boards' => [['items_page' => ['cursor' => 'fixture-next', 'items' => [
                $item('7301', 'Printer restored', 'COMPLETED', 1101),
                $item('7302', 'Active request', 'OPEN', 1101),
                $item('7303', 'Another engineer', 'Closed', 2202),
            ]]]]]])
            ->push(['data' => ['next_items_page' => ['cursor' => null, 'items' => [
                $item('7304', "\t=1+1", 'Resolved', 1101),
            ]]]])]);

        $this->actingAs($engineer)->get(route('tsp.reports'))->assertOk()
            ->assertSeeText('Printer restored')->assertSeeText('SR-7304')
            ->assertSeeText('View report')->assertSeeText('No report available')
            ->assertDontSeeText('Active request')->assertDontSeeText('Another engineer');

        $response = $this->get($export)->assertOk()->assertDownload('completed-tickets.csv');
        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('Printer restored', $csv);
        $this->assertStringContainsString("'\t=1+1", $csv);
        $this->assertStringContainsString('2026-12-01 01:23', $csv);
        $this->assertStringNotContainsString('Another engineer', $csv);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => (((array) $request['variables'])['cursor'] ?? null) === 'fixture-next');
    }

    public function test_saved_reports_remain_reachable_when_monday_cannot_load_ticket_history(): void
    {
        $engineer = User::factory()->create(['role' => 'fse', 'monday_id' => '1101']);
        $this->mock(MondayClient::class)->shouldReceive('listTickets')->with(true)
            ->andThrow(new \RuntimeException('Fixture outage'));

        $this->actingAs($engineer)->get(route('tsp.reports'))->assertOk()
            ->assertSeeText('Completed tickets are temporarily unavailable')
            ->assertSeeText('Your reports');
        $this->get(route('tsp.reports.completed.export'))->assertStatus(503);
    }
}
