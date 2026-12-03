<div class="stack">
    <x-ui.table-toolbar placeholder="Cari nomor order, judul, pembeli, atau penjual">
        <x-ui.select name="status" label="Status order" wire:model.live="status" :value="$status"
            :options="['' => 'Semua status'] + $statusOptions"/>
        <x-ui.select name="transactionType" label="Jenis transaksi" wire:model.live="transactionType" :value="$transactionType"
            :options="['' => 'Semua jenis'] + $typeOptions"/>
        <x-ui.select name="paymentStatus" label="Status pembayaran" wire:model.live="paymentStatus" :value="$paymentStatus"
            :options="['' => 'Semua status'] + $paymentOptions"/>
        <x-ui.select name="paymentMethod" label="Metode pembayaran" wire:model.live="paymentMethod" :value="$paymentMethod"
            :options="['' => 'Semua metode'] + $methodOptions"/>
        <x-ui.select name="refundStatus" label="Pengembalian dana" wire:model.live="refundStatus" :value="$refundStatus"
            :options="['' => 'Semua status'] + $refundOptions"/>
    </x-ui.table-toolbar>

    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="order_date">Tanggal order</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="title_snapshot">Order</x-ui.sort-button></th>
                <th scope="col">Pembeli dan penjual</th>
                <th scope="col"><x-ui.sort-button field="total_price">Total</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="status">Status order</x-ui.sort-button></th>
                <th scope="col">Pembayaran</th>
                <th scope="col">Riwayat</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $order)
            <tr wire:key="admin-order-{{ $order->id }}">
                <td><x-ui.wib-time :date="$order->order_date" class="tabular-nums"/></td>
                <td>
                    <span class="block text-sm text-campus-muted">{{ $order->reference() }}</span>
                    <strong>{{ $order->title_snapshot }}</strong>
                    <span class="block text-sm text-campus-muted">{{ $typeOptions[$order->transaction_type->value] }}</span>
                </td>
                <td>
                    <span class="block">Pembeli · {{ $order->buyer->name }}</span>
                    <span class="block">Penjual · {{ $order->seller->name }}</span>
                </td>
                <td class="whitespace-nowrap tabular-nums">Rp{{ number_format($order->total_price, 0, ',', '.') }}</td>
                <td><x-domain.status-badge :status="$order->status" :admin="true"/></td>
                <td>
                    @if ($order->payment)
                        <span class="block">{{ $paymentOptions[$order->payment->status->value] }}</span>
                        @if ($order->payment->payment_method)
                            <span class="block">{{ $methodOptions[$order->payment->payment_method->value] }}</span>
                        @endif
                        <span class="block text-sm text-campus-muted">{{ $refundOptions[$order->payment->refund_status->value] }}</span>
                    @else
                        Belum ada pembayaran
                    @endif
                </td>
                <td>
                    <a class="text-campus-link underline" href="{{ route('admin.audit.index', ['orderId' => $order->id]) }}"
                        aria-label="Buka Activity Log untuk order {{ $order->reference() }}">Activity Log</a>
                    @foreach ($order->reports as $report)
                        <a class="block text-campus-link underline" href="{{ route('admin.reports.show', $report) }}">Laporan #{{ $report->id }}</a>
                    @endforeach
                </td>
            </tr>
        @empty
            @php($hasCriteria = $this->activeFilterCount || trim($search) !== '')
            <tr><td colspan="7">
                <x-ui.empty-state :title="$hasCriteria ? 'Tidak ada order yang sesuai' : 'Belum ada order'"
                    :description="$hasCriteria ? 'Ubah kata kunci atau filter untuk mencari order lain.' : null"/>
            </td></tr>
        @endforelse
    </x-ui.data-table>
</div>
