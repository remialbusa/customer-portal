<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MondayClient;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class ServiceReportCreateTest extends TestCase
{
    use RefreshDatabase;

    public function test_ticket_opens_the_dedicated_report_editor_in_a_new_tab(): void
    {
        $ticketId = '2831388203';
        $this->mock(MondayClient::class, function (MockInterface $monday) use ($ticketId) {
            $monday->shouldReceive('getItem')->with($ticketId)->andReturn([
                'id' => $ticketId,
                'name' => 'SR-83',
                'column_values' => ['text_mm5c1w5n' => ['text' => 'Analyzer will not start']],
            ]);
            $monday->shouldReceive('readTimeTracking')->with((int) $ticketId)->andReturn([
                'duration' => 0,
                'running' => false,
                'start_date' => null,
                'text' => '00:00:00',
            ]);
        });

        $this->actingAs(User::factory()->create(['role' => 'fse']));
        $editorUrl = route('tsp.tickets.tsr.create', $ticketId);

        $ticket = $this->get(route('tsp.tickets.show', $ticketId))
            ->assertOk()
            ->assertDontSee('class="tsr-form"', false);

        $document = new DOMDocument;
        $document->loadHTML($ticket->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $links = (new DOMXPath($document))->query('//a[@href="' . $editorUrl . '"]');

        $this->assertCount(1, $links);
        $link = $links->item(0);
        $this->assertSame('_blank', $link->getAttribute('target'));
        $this->assertSame('noopener', $link->getAttribute('rel'));
        $this->assertFalse($link->hasAttribute('wire:navigate'));
        $this->assertStringContainsString('File service report', $link->textContent);
        $this->assertStringContainsString('opens in a new tab', $link->textContent);

        $this->get($editorUrl)->assertOk()
            ->assertSee('<title>File service report · SR-83</title>', false)
            ->assertSee('SR-83')
            ->assertSee('Analyzer will not start')
            ->assertSee('Ticket #' . $ticketId . ' service report')
            ->assertSeeInOrder(['Equipment & time', 'Work details', 'Signatures'])
            ->assertSee('Save draft')
            ->assertSee('Submit report');
    }

    public function test_filing_route_rejects_guests_and_customers(): void
    {
        $url = route('tsp.tickets.tsr.create', '2831388203');
        $this->mock(MondayClient::class, fn (MockInterface $monday) => $monday->shouldNotReceive('getItem'));

        $this->get($url)->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->get($url)
            ->assertForbidden();
    }
}
