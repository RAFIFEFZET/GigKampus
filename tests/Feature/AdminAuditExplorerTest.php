<?php

namespace Tests\Feature;

use App\Livewire\Admin\Audit\Index;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use App\Services\Audit;
use Livewire\Livewire;
use Tests\PostgresTestCase;

final class AdminAuditExplorerTest extends PostgresTestCase
{
    public function test_activity_log_filters_wib_dates_and_shows_readable_metadata_without_snapshots(): void
    {
        $this->withoutVite();
        $admin = Admin::firstOrFail();
        $fixture = [
            'actor_type' => 'admin', 'actor_admin_id' => $admin->id,
            'action' => 'category.renamed', 'entity_type' => 'categories', 'entity_id' => Category::firstOrFail()->id,
            'before_data' => ['name' => 'Seni lama', 'password_hash' => 'secret-before', 'is_active' => true],
            'after_data' => ['name' => '<b>Seni baru</b>', 'private' => ['token' => 'secret-nested'], 'is_active' => true],
        ];
        $events = [];
        foreach (['2026-02-02T16:59:59Z', '2026-02-02T17:00:00Z', '2026-02-03T16:59:59Z', '2026-02-03T17:00:00Z'] as $time) {
            $events[] = AuditLog::forceCreate([...$fixture, 'occurred_at' => $time])->id;
        }

        $this->actingAs($admin, 'admin')->get(route('admin.audit.index', ['action' => 'category.renamed']))
            ->assertOk()->assertSee('Activity Log')->assertDontSee('Lihat Diff JSON');
        Livewire::withQueryParams(['action' => 'category.renamed', 'actorType' => 'admin', 'entityType' => 'categories',
            'dateFrom' => '2026-02-03', 'dateTo' => '2026-02-03'])->test(Index::class)
            ->assertSee('Edit nama kategori')
            ->assertDontSee('Lihat Diff JSON')
            ->set('search', mb_strtoupper($admin->name))
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$events[2], $events[1]])
            ->set('search', 'Edit nama kategori')
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$events[2], $events[1]])
            ->assertDontSee('Seni lama')->assertDontSee('Seni baru')
            ->assertDontSee('secret-before')->assertDontSee('secret-nested')->assertDontSee('password_hash')->assertDontSee('is_active')
            ->call('sortBy', 'occurred_at')
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$events[1], $events[2]])
            ->set('actorType', 'system')->assertSee('Belum ada aktivitas yang cocok.');

        self::assertSame('Seni lama', AuditLog::findOrFail($events[1])->before_data['name']);
    }

    public function test_foreign_case_reason_cannot_be_read_or_used_as_a_search_term(): void
    {
        $report = Report::whereNotNull('order_id')->whereNotNull('handled_by_admin_id')->firstOrFail();
        $handler = $report->handledByAdmin;
        $other = Admin::forceCreate($this->copyRow($this->row('admins'), ['email' => 'audit-explorer@example.test']));
        $reason = 'Catatan internal penanganan khusus';
        Audit::record($handler, 'order.explorer', $report->order, after: ['bank_account_number' => 'private-account-567'],
            reason: $reason, report: $report);

        $this->actingAs($other, 'admin');
        Livewire::test(Index::class)->set('action', 'order.explorer')->set('orderId', (string) $report->order_id)
            ->assertViewHas('rows', fn ($rows) => $rows->total() === 1)
            ->assertDontSee($reason)->assertDontSee('private-account-567')->assertDontSee(route('admin.reports.show', $report))
            ->set('search', $reason)->assertViewHas('rows', fn ($rows) => $rows->total() === 0);

        $this->actingAs($handler, 'admin');
        Livewire::test(Index::class)->set('search', $reason)->assertSee($reason)->assertSee(route('admin.reports.show', $report));
    }

    public function test_student_cannot_mount_the_audit_explorer(): void
    {
        $this->actingAs(User::firstOrFail());
        $this->get(route('admin.audit.index'))->assertForbidden();
        Livewire::test(Index::class)->assertForbidden();
    }
}
