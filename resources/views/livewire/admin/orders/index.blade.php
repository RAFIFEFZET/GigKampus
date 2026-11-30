<div class="stack">
    <x-ui.table-toolbar placeholder="Cari nomor pesanan, judul, pembeli, atau penjual">
        <x-ui.select name="status" label="Status pesanan" wire:model.live="status" :value="$status"
            :options="['' => 'Semua status'] + $statusOptions"/>
        <x-ui.select name="transactionType" label="Jenis transaksi" wire:model.live="transactionType" :value="$transactionType"
            :options="['' => 'Semua jenis'] + $typeOptions"/>
        <x-ui.select name="paymentStatus" label="Pembayaran" wire:model.live="paymentStatus" :value="$paymentStatus"
            :options="['' => 'Semua pembayaran'] + $paymentOptions"/>
        <x-ui.select name="paymentMethod" label="Metode pembayaran" wire:model.live="paymentMethod" :value="$paymentMethod"
            :options="['' => 'Semua metode'] + $methodOptions"/>
        <x-ui.select name="refundStatus" label="Refund" wire:model.live="refundStatus" :value="$refundStatus"
            :options="['' => 'Semua refund'] + $refundOptions"/>
    </x-ui.table-toolbar>

    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="order_date">Tanggal</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="title_snapshot">Pesanan</x-ui.sort-button></th>
                <th scope="col">Pembeli dan penjual</th>
                <th scope="col"><x-ui.sort-button field="total_price">Total</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="status">Status pesanan</x-ui.sort-button></th>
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
                <td><x-domain.status-badge :status="$order->status"/></td>
                <td>
                    @if ($order->payment)
                        <span class="block">{{ $paymentOptions[$order->payment->status->value] }}</span>
                        @if ($order->payment->payment_method)
                            <span class="block">{{ $methodOptions[$order->payment->payment_method->value] }}</span>
                        @endif
                        <span class="block text-sm text-campus-muted">{{ $refundOptions[$order->payment->refund_status->value] }}</span>
                    @else
                        Belum tercatat
                    @endif
                </td>
                <td>
                    <a class="text-campus-link underline" href="{{ route('admin.audit.index', ['orderId' => $order->id]) }}"
                        aria-label="Lihat log audit {{ $order->reference() }}">Log audit</a>
                    @foreach ($order->reports as $report)
                        <a class="block text-campus-link underline" href="{{ route('admin.reports.show', $report) }}">Laporan #{{ $report->id }}</a>
                    @endforeach
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><x-ui.empty-state title="Tidak ada pesanan yang cocok."/></td></tr>
        @endforelse
    </x-ui.data-table>
</div>
