<?php

namespace Tests\Feature;

use App\Livewire\Admin\Orders\Index;
use App\Models\Admin;
use App\Models\Order;
use App\Models\Report;
use App\Models\User;
use Livewire\Livewire;
use Tests\PostgresTestCase;

final class AdminOrderExplorerTest extends PostgresTestCase
{
    public function test_admin_can_find_an_order_by_its_printed_reference_and_filter_its_payment(): void
    {
        $this->withoutVite();
        $admin = Admin::firstOrFail();
        $order = Order::whereHas('payment', fn ($query) => $query->where('refund_status', 'pending'))->firstOrFail();
        $payment = $order->payment;

        $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['search' => $order->reference()]))
            ->assertOk()->assertSee('<h1>Order</h1>', false)->assertSee($order->reference())->assertSee($order->title_snapshot)
            ->assertSee($order->buyer->name)->assertSee($order->seller->name)
            ->assertSee('Menunggu pengembalian dana')->assertSee('Activity Log')
            ->assertSee('Pending')->assertSee('Verified')
            ->assertSee(route('admin.audit.index', ['orderId' => $order->id]))
            ->assertDontSee($order->creation_key)->assertDontSee(route('orders.payment.show', $order));

        Livewire::withQueryParams(['search' => $order->reference(), 'payment_method' => $payment->payment_method->value])
            ->test(Index::class)->set('status', $order->status->value)->set('transactionType', $order->transaction_type->value)
            ->set('paymentStatus', $payment->status->value)->set('refundStatus', 'pending')
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$order->id])
            ->set('refundStatus', 'confirmed')->assertViewHas('rows', fn ($rows) => $rows->total() === 0)
            ->call('resetFilters')->set('search', $order->seller->name)
            ->assertViewHas('rows', fn ($rows) => $rows->total() > 0 && $rows->every(
                fn ($item) => in_array($order->seller->name, [$item->seller->name, $item->buyer->name], true)))
            ->set('search', '%')->assertSee('Tidak ada order yang sesuai')
            ->assertSee('Ubah kata kunci atau filter untuk mencari order lain.');
    }

    public function test_admin_order_status_labels_match_the_filter_and_badge(): void
    {
        $this->actingAs(Admin::firstOrFail(), 'admin');

        Livewire::test(Index::class)
            ->set('status', 'disputed')
            ->assertSeeHtml('value="disputed" selected>Disputed</option>')
            ->assertSeeHtml('<span class="badge badge-danger">Disputed</span>')
            ->set('status', 'completed')
            ->assertSeeHtml('value="completed" selected>Completed</option>')
            ->assertSeeHtml('<span class="badge badge-success">Completed</span>');
    }

    public function test_a_different_admin_sees_transaction_metadata_without_case_or_payment_access(): void
    {
        $this->withoutVite();
        $report = Report::whereNotNull('order_id')->whereNotNull('handled_by_admin_id')->where('status', 'pending')->firstOrFail();
        $order = $report->order;
        $admin = Admin::forceCreate($this->copyRow($this->row('admins'), ['email' => 'order-explorer@example.test']));
        $response = $this->actingAs($admin, 'admin')->get(route('admin.orders.index', ['search' => $order->reference()]));
        $response->assertOk()->assertSee($order->reference())->assertDontSee(route('admin.reports.show', $report));
        foreach (array_filter([$order->bank_account_number_snapshot, $order->qris_image_path_snapshot, $order->buyer_brief]) as $private) {
            $response->assertDontSee($private);
        }
        $this->get(route('admin.reports.show', $report))->assertForbidden();
        $this->get(route('orders.show', $order))->assertForbidden();
    }

    public function test_student_cannot_mount_the_order_explorer(): void
    {
        $this->actingAs(User::firstOrFail());
        $this->get(route('admin.orders.index'))->assertForbidden();
        Livewire::test(Index::class)->assertForbidden();
    }
}
