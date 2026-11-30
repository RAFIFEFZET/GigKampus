<?php

namespace App\Livewire\Admin\Orders;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Concerns\InteractsWithAdminTable;
use App\Models\Admin;
use App\Services\Admin\OrderQuery;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

final class Index extends Component
{
    use InteractsWithAdminTable;

    #[Url]
    public string $status = '';

    #[Url]
    public string $transactionType = '';

    #[Url]
    public string $paymentStatus = '';

    #[Url]
    public string $refundStatus = '';

    #[Url(as: 'payment_method')]
    public string $paymentMethod = '';

    protected function sortableFields(): array
    {
        return ['order_date', 'id', 'title_snapshot', 'status', 'total_price'];
    }

    protected function filterDefaults(): array
    {
        return ['status' => '', 'transactionType' => '', 'paymentStatus' => '', 'refundStatus' => '', 'paymentMethod' => ''];
    }

    public function render(OrderQuery $orders): View
    {
        abort_unless(auth('admin')->user() instanceof Admin, 403);

        $query = $orders->listing(
            auth('admin')->user(), $this->search, $this->status, $this->transactionType,
            $this->paymentStatus, $this->refundStatus, $this->paymentMethod,
        );

        return view('livewire.admin.orders.index', [
            'rows' => $this->tablePage($query),
            'methodOptions' => ['bank_transfer' => 'Transfer bank', 'qris' => 'QRIS'],
            'statusOptions' => ['active' => 'Semua pesanan aktif'] + collect(OrderStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all(),
            'typeOptions' => ['direct_gig' => 'Gig langsung', 'custom_request' => 'Permintaan jasa'],
            'paymentOptions' => ['pending' => 'Menunggu', 'verified' => 'Tervalidasi', 'rejected' => 'Ditolak'],
            'refundOptions' => ['none' => 'Tanpa refund', 'pending' => 'Refund menunggu', 'confirmed' => 'Refund dikonfirmasi'],
        ]);
    }
}
