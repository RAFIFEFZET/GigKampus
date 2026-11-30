@extends('layouts.admin')

@section('title', 'Detail Pengajuan KTM')

@section('content')
    <div class="stack">
        <div>
            <a href="{{ route('admin.ktm.index') }}" class="text-sm font-semibold text-campus-link hover:underline">← Kembali ke Antrean KTM</a>
        </div>
        <x-ui.section-header title="Detail Pengajuan KTM" :subtitle="$verification->name_snapshot">
            <x-domain.status-badge :status="$verification->status"/>
        </x-ui.section-header>

        @error('review')
            <x-ui.alert tone="danger">{{ $message }}</x-ui.alert>
        @enderror

        <div class="split-detail">
            <x-ui.card class="stack">
                <h2>Foto KTM</h2>
                <a href="{{ route('files.show', ['jenis' => 'ktm', 'id' => $verification->id]) }}" target="_blank" rel="noopener" class="block rounded-campus-field">
                    <img src="{{ route('files.show', ['jenis' => 'ktm', 'id' => $verification->id]) }}" alt="Foto KTM yang diajukan, buka ukuran penuh" class="max-h-[34rem] w-full rounded-campus-field bg-campus-background object-contain">
                </a>
            </x-ui.card>

            <x-ui.card class="stack">
                <h2>Data Pengajuan</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-campus-muted">Nama saat pengajuan</dt>
                        <dd class="font-semibold">{{ $verification->name_snapshot }}</dd>
                    </div>
                    <div>
                        <dt class="text-campus-muted">Email kampus</dt>
                        <dd>{{ $verification->user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-campus-muted">Waktu pengajuan</dt>
                        <dd>{{ $verification->submitted_at->timezone('Asia/Jakarta')->translatedFormat('j M Y, H:i') }} WIB</dd>
                    </div>
                    <div class="rounded-campus-field bg-campus-background px-4 py-3">
                        <dt class="text-campus-muted">Kandidat NIM hasil OCR</dt>
                        <dd class="mt-1 font-mono text-lg font-semibold">{{ $verification->ocr_nim_candidate ?? '—' }}</dd>
                    </div>
                    @if ($verification->ocr_finished_at)
                        <div><dt class="text-campus-muted">OCR selesai</dt><dd><x-ui.wib-time :date="$verification->ocr_finished_at"/></dd></div>
                    @endif
                    @if ($verification->reviewed_at)
                        <div>
                            <dt class="text-campus-muted">Diperiksa oleh</dt>
                            <dd>{{ $verification->reviewedByAdmin->name }} · <x-ui.wib-time :date="$verification->reviewed_at"/></dd>
                        </div>
                    @endif
                </dl>

                @if ($verification->status === \App\Enums\KtmVerificationStatus::PendingReview)
                    <div class="flex flex-wrap gap-2">
                        @foreach (['approve' => 'Setujui KTM', 'reject' => 'Tolak KTM'] as $decision => $label)
                            @php($invalid = old('decision') === $decision && $errors->has('reason'))
                            <x-ui.modal :title="$label.' · '.$verification->name_snapshot" :open="$invalid">
                                <x-slot:trigger><x-ui.button :variant="$decision === 'reject' ? 'danger' : 'primary'">{{ $label }}</x-ui.button></x-slot:trigger>
                                <p>{{ $decision === 'reject' ? 'Mahasiswa akan menerima alasan penolakan dan dapat mengajukan KTM kembali.' : 'Identitas mahasiswa akan diverifikasi dengan NIM '.$verification->ocr_nim_candidate.'.' }}</p>
                                <form method="POST" action="{{ route('admin.ktm.'.$decision, $verification) }}" class="stack">
                                    @csrf
                                    <input type="hidden" name="decision" value="{{ $decision }}">
                                    <div class="field">
                                        <label for="reason-{{ $decision }}">{{ $decision === 'reject' ? 'Alasan penolakan' : 'Catatan pemeriksaan (opsional)' }}</label>
                                        <textarea name="reason" id="reason-{{ $decision }}" class="field-control" minlength="5" maxlength="1000" rows="3"
                                            @required($decision === 'reject') @if($invalid) aria-invalid="true" aria-describedby="reason-error" @endif>{{ $invalid && is_string(old('reason')) ? old('reason') : '' }}</textarea>
                                        @if($invalid)<p id="reason-error" class="field-error" role="alert">{{ $errors->first('reason') }}</p>@endif
                                    </div>
                                    <x-ui.button type="submit" :variant="$decision === 'reject' ? 'danger' : 'primary'">{{ $label }}</x-ui.button>
                                </form>
                            </x-ui.modal>
                        @endforeach
                    </div>
                @elseif ($verification->review_reason || $verification->ocr_error)
                    <x-ui.alert tone="neutral" title="Catatan Pengajuan">{{ $verification->review_reason ?? $verification->ocr_error }}</x-ui.alert>
                @endif
            </x-ui.card>
        </div>
        @if ($history->isNotEmpty())
            <x-ui.card class="stack">
                <h2>Pengajuan lain dari mahasiswa ini</h2>
                <ul class="divide-y divide-campus-border">
                    @foreach ($history as $entry)
                        <li class="flex flex-wrap items-center gap-3 py-2">
                            <a class="text-campus-link hover:underline" href="{{ route('admin.ktm.show', $entry) }}">Pengajuan #{{ $entry->id }}</a>
                            <x-ui.wib-time :date="$entry->submitted_at"/>
                            <x-domain.status-badge :status="$entry->status"/>
                            @if ($note = $entry->review_reason ?? $entry->ocr_error)<p class="w-full">{{ $note }}</p>@endif
                        </li>
                    @endforeach
                </ul>
                <x-ui.pagination :items="$history"/>
            </x-ui.card>
        @endif
    </div>
@endsection
