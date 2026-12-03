<section aria-label="Daftar laporan">
    <nav class="admin-moderation-tabs" aria-label="Filter kasus">
        @foreach (['active' => 'Antrean aktif', 'mine' => 'Kasus aktif saya', 'history' => 'Riwayat putusan', 'all' => 'Semua kasus'] as $key => $label)
            <button type="button" class="admin-moderation-pill" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                wire:click="$set('filter', '{{ $key }}')">{{ $label }}</button>
        @endforeach
    </nav>
    <x-ui.table-toolbar placeholder="Cari ID kasus, nama, atau isi laporan">
        <label>Jenis laporan
            <select wire:model.live="type">
                <option value="">Semua jenis</option>
                @foreach (\App\Enums\ReportType::cases() as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach
            </select>
        </label>
        <label>Kategori
            <select wire:model.live="category">
                <option value="">Semua kategori</option>
                @foreach (\App\Enums\ReportCategory::cases() as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach
            </select>
        </label>
        @if (in_array($filter, ['history', 'all'], true))
            <label>Status
                <select wire:model.live="status">
                    <option value="">Semua status</option>
                    @if($filter === 'all')<option value="pending">Pending</option>@endif
                    <option value="resolved">Diselesaikan</option>
                    <option value="dismissed">Ditolak</option>
                </select>
            </label>
        @endif
        @if ($filter !== 'mine')
            <label>PIC
                <select wire:model.live="handler">
                    <option value="">Semua PIC</option>
                    <option value="mine">Kasus saya</option>
                    @if($filter !== 'history')<option value="unassigned">Belum ada PIC</option>@endif
                    <option value="assigned">Sudah ada PIC</option>
                </select>
            </label>
        @endif
        <label>Dilaporkan mulai <input type="date" wire:model.live="dateFrom" max="{{ $dateTo ?: '9999-12-31' }}"></label>
        <label>Dilaporkan sampai <input type="date" wire:model.live="dateTo" min="{{ $dateFrom ?: '0001-01-01' }}"></label>
    </x-ui.table-toolbar>
    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="id">Kasus</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="report_type">Jenis</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="category">Kategori</x-ui.sort-button></th>
                <th scope="col">Pelapor</th>
                <th scope="col"><x-ui.sort-button field="status">Status</x-ui.sort-button></th>
                <th scope="col">PIC</th>
                <th scope="col"><x-ui.sort-button :field="$filter === 'history' ? 'decided_at' : 'created_at'">{{ $filter === 'history' ? 'Diputuskan' : 'Dilaporkan' }}</x-ui.sort-button></th>
                <th scope="col">Aksi</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $report)
            <tr wire:key="report-{{ $report->id }}">
                <td>#{{ $report->id }}</td>
                <td>{{ $report->report_type->label() }}</td>
                <td>{{ $report->category->label() }}</td>
                <td>{{ $report->reporter->name }}</td>
                <td>
                    <x-domain.moderation-badge :status="$report->status" admin/>
                    @if ($report->overdue && $report->isHandledBy($admin))
                        <span class="mt-1 block"><x-ui.badge tone="warning">Tenggat klarifikasi terlewat</x-ui.badge></span>
                    @endif
                </td>
                <td>{{ $report->handledByAdmin?->name ?? 'Belum ada PIC' }}</td>
                <td><x-ui.wib-time :date="$filter === 'history' ? $report->decided_at : $report->created_at"/></td>
                <td>
                    @if ($report->handled_by_admin_id === null || $admin->hasId($report->handled_by_admin_id))
                        <a class="text-campus-link hover:underline" href="{{ route('admin.reports.show', $report) }}">Detail<span class="sr-only"> kasus #{{ $report->id }}</span></a>
                    @else
                        <span class="text-campus-muted">Ditangani admin lain</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8"><x-ui.empty-state title="Tidak ada laporan yang cocok" description="Coba ubah kata kunci atau filter."/></td></tr>
        @endforelse
    </x-ui.data-table>
</section>
