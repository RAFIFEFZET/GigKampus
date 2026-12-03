<?php

namespace Tests\Feature;

use App\Enums\KtmVerificationStatus;
use App\Enums\OrderStatus;
use App\Livewire\Admin\Sidebar;
use App\Models\Admin;
use App\Models\Category;
use App\Models\KtmVerificationRequest;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Audit;
use Livewire\Livewire;
use Tests\PostgresTestCase;

class AdminDashboardShellTest extends PostgresTestCase
{
    public function test_dashboard_links_match_the_counts_and_only_summarize_recent_audit_metadata(): void
    {
        $this->withoutVite();
        $admin = Admin::firstOrFail();
        $category = Category::firstOrFail();
        $this->travelTo(now()->addYear());
        for ($i = 0; $i < 9; $i++) {
            Audit::record($admin, 'dashboard.fixture_'.$i, $category, after: ['name' => 'Snapshot prive']);
        }

        $this->actingAs($admin, 'admin')->get(route('admin.index'))->assertOk()
            ->assertViewHas('counts', fn ($counts) =>
                $counts['ktm'] === KtmVerificationRequest::where('status', KtmVerificationStatus::PendingReview)->count()
                && $counts['disputes'] === Order::where('status', OrderStatus::Disputed)->count()
                && $counts['activeOrders'] === Order::whereNotIn('status', ['completed', 'cancelled'])->count()
                && $counts['students'] === User::count()
                && $counts['verifiedStudents'] === User::where('is_verified', true)->count()
                && $counts['verifiedValue'] === (int) Payment::where('status', 'verified')->sum('amount'))
            ->assertSee(route('admin.ktm.index', ['status' => 'pending_review']))
            ->assertSee(route('admin.reports.index', ['filter' => 'active']))
            ->assertSee(route('admin.orders.index', ['status' => 'disputed']))
            ->assertSee(route('admin.orders.index', ['status' => 'active']))
            ->assertSee(route('admin.orders.index', ['paymentStatus' => 'verified']))
            ->assertSeeInOrder(array_map(fn ($number) => 'Dashboard Fixture '.$number, range(8, 1)))
            ->assertDontSee('Dashboard Fixture 0')->assertDontSee('Snapshot prive');
    }

    public function test_sidebar_badges_refresh_for_the_signed_in_admin_and_retain_the_current_section(): void
    {
        $admin = Admin::firstOrFail();
        $component = Livewire::actingAs($admin, 'admin')->test(Sidebar::class, ['currentRoute' => 'admin.ktm.show'])
            ->assertSeeHtml('aria-current="page"');
        $unread = $admin->notifications()->whereNull('read_at')->count();
        $entry = $admin->notifications()->forceCreate([
            'type' => 'ktm.pending_review', 'title' => 'Pengajuan baru', 'body' => 'Pengajuan siap ditinjau.',
        ]);
        $component->call('$refresh')->assertViewHas('counts', fn ($counts) => $counts['inbox'] === $unread + 1);
        $entry->forceFill(['read_at' => now()])->save();
        $component->call('$refresh')->assertViewHas('counts', fn ($counts) => $counts['inbox'] === $unread)
            ->assertSeeHtml('aria-current="page"');
    }
}
