<section aria-label="Antrean KTM">
    <x-ui.table-toolbar placeholder="Cari nama, email, atau NIM">
        <label>Status pengajuan
            <select wire:model.live="status">
                <option value="semua">Semua pengajuan</option>
                <option value="pending_review">Menunggu review</option>
                <option value="processing">Diproses OCR</option>
                <option value="ocr_failed">OCR gagal</option>
                <option value="approved">Disetujui</option>
                <option value="rejected">Ditolak</option>
            </select>
        </label>
        <label>Diajukan sejak <input type="date" wire:model.live="dateFrom" max="{{ $dateTo ?: '9999-12-31' }}"></label>
        <label>Sampai tanggal <input type="date" wire:model.live="dateTo" min="{{ $dateFrom ?: '0001-01-01' }}"></label>
    </x-ui.table-toolbar>
    <x-ui.data-table :rows="$rows">
        <x-slot:head>
            <tr>
                <th scope="col"><x-ui.sort-button field="name_snapshot">Mahasiswa</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="ocr_nim_candidate">Kandidat NIM</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="submitted_at">Diajukan</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="status">Status</x-ui.sort-button></th>
                <th scope="col"><x-ui.sort-button field="reviewed_at">Diperiksa</x-ui.sort-button></th>
                <th scope="col">Tindakan</th>
            </tr>
        </x-slot:head>
        @forelse ($rows as $submission)
            <tr wire:key="ktm-{{ $submission->id }}">
                <th scope="row">
                    {{ $submission->name_snapshot }}
                    <span class="block text-sm font-normal text-campus-muted">{{ $submission->user->email }}</span>
                </th>
                <td class="font-mono">{{ $submission->ocr_nim_candidate ?? '—' }}</td>
                <td><x-ui.wib-time :date="$submission->submitted_at"/></td>
                <td><x-domain.status-badge :status="$submission->status"/></td>
                <td>
                    @if ($submission->reviewed_at)
                        {{ $submission->reviewedByAdmin->name }}
                        <x-ui.wib-time class="block text-sm text-campus-muted" :date="$submission->reviewed_at"/>
                    @else
                        —
                    @endif
                </td>
                <td>
                    <div class="flex flex-wrap items-center gap-2">
                        <x-ui.modal :title="'Foto KTM · '.$submission->name_snapshot" close-label="Tutup">
                            <x-slot:trigger>
                                <x-ui.button variant="outline">Pratinjau KTM<span class="sr-only"> {{ $submission->name_snapshot }}</span></x-ui.button>
                            </x-slot:trigger>
                            <img loading="lazy" src="{{ route('files.show', ['jenis' => 'ktm', 'id' => $submission->id]) }}"
                                alt="Foto KTM yang diajukan oleh {{ $submission->name_snapshot }}"
                                class="max-h-[60vh] w-full rounded-campus-field object-contain">
                        </x-ui.modal>
                        <a class="text-campus-link hover:underline" href="{{ route('admin.ktm.show', $submission) }}">Lihat Detail<span class="sr-only"> pengajuan {{ $submission->name_snapshot }}</span></a>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="6"><x-ui.empty-state title="Belum ada pengajuan pada daftar ini"/></td></tr>
        @endforelse
    </x-ui.data-table>
</section>
