<?php

namespace Tests\Feature;

use App\Livewire\Admin\Reports\Queue;
use App\Models\Admin;
use App\Models\Report;
use Livewire\Livewire;
use Tests\PostgresTestCase;

final class AdminReportTableTest extends PostgresTestCase
{
    public function test_owned_pending_report_with_an_overdue_unanswered_clarification_is_flagged(): void
    {
        $report = Report::where('status', 'pending')->whereNotNull('handled_by_admin_id')
            ->whereHas('clarifications', fn ($query) => $query->whereDoesntHave('responses'))->firstOrFail();
        $clarification = $report->clarifications()->whereDoesntHave('responses')->firstOrFail();
        $this->travelTo($clarification->due_at->addMinute());
        $this->actingAs($report->handledByAdmin, 'admin');

        Livewire::test(Queue::class)
            ->set('handler', 'mine')
            ->set('type', $report->report_type->value)
            ->set('category', $report->category->value)
            ->set('search', '#'.$report->id)
            ->assertSee('Pending')
            ->assertSee('Tenggat klarifikasi terlewat')
            ->assertSee(route('admin.reports.show', $report))
            ->set('handler', 'unassigned')
            ->assertDontSee('Tenggat klarifikasi terlewat');

        $otherAdmin = Admin::forceCreate($this->copyRow($this->row('admins'), ['email' => 'report-table@example.test']));
        $this->actingAs($otherAdmin, 'admin');
        Livewire::test(Queue::class)->set('search', '#'.$report->id)
            ->assertSee('Ditangani admin lain')
            ->assertDontSee('Tenggat klarifikasi terlewat');
    }
}
