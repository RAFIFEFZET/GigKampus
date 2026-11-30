@extends('layouts.admin')
@section('title', 'Dashboard Admin')

@section('content')
    <div class="admin-dashboard">
        <header class="admin-dashboard-heading">
            <h1>Dashboard Admin</h1>
            <x-ui.wib-time :date="now()" :with-time="false"/>
        </header>

        <section aria-label="Indikator marketplace" class="admin-stats">
            <x-ui.stat-card label="Nilai transaksi terverifikasi" :value="$counts['verifiedValue']" :money="true"
                detail="Total pembayaran simulasi" :href="route('admin.orders.index', ['paymentStatus' => 'verified'])"/>
            <x-ui.stat-card label="Total mahasiswa" :value="$counts['students']"
                :detail="number_format($counts['verifiedStudents'], 0, ',', '.').' terverifikasi · '.number_format($counts['students'] - $counts['verifiedStudents'], 0, ',', '.').' belum terverifikasi'"
                :href="route('admin.moderation.index', ['jenis' => 'account'])"/>
            <x-ui.stat-card label="KTM menunggu review" :value="$counts['ktm']"
                :href="route('admin.ktm.index', ['status' => 'pending_review'])"/>
            <x-ui.stat-card label="Pesanan aktif" :value="$counts['activeOrders']"
                detail="Termasuk dalam sengketa" :href="route('admin.orders.index', ['status' => 'active'])"/>
            <x-ui.stat-card label="Pesanan dalam sengketa" :value="$counts['disputes']"
                detail="Menunggu putusan mediasi" :href="route('admin.orders.index', ['status' => 'disputed'])"/>
            <x-ui.stat-card label="Laporan menunggu tindakan" :value="$counts['reports']"
                :href="route('admin.reports.index', ['filter' => 'active'])"/>
        </section>

        <section aria-labelledby="priority-heading" class="admin-dashboard-section">
            <h2 id="priority-heading">Antrean prioritas</h2>
            <div class="admin-priorities">
                <section class="admin-panel">
                    <header>
                        <h3><x-ui.admin-icon name="reports"/> Laporan Menunggu <span>{{ $counts['reports'] }}</span></h3>
                        <a aria-label="Buka Antrean Laporan" href="{{ route('admin.reports.index', ['filter' => 'active']) }}">Lihat semua</a>
                    </header>
                    <ul class="admin-queue">
                        @forelse ($priorityReports as $report)
                            <li><a href="{{ route('admin.reports.show', $report) }}">
                                <span class="admin-queue-entry">
                                    <strong>{{ $report->report_type->label() }} #{{ $report->id }}</strong>
                                    @if ($report->overdue)
                                        <small class="admin-overdue">Klarifikasi lewat 24 jam</small>
                                    @elseif ($report->created_at->lt(now()->subHours(24)))
                                        <small class="admin-overdue">Menunggu lebih dari 24 jam</small>
                                    @else
                                        <small>{{ $report->handled_by_admin_id ? 'Anda tangani' : 'Belum ditangani' }}</small>
                                    @endif
                                    <x-ui.wib-time :date="$report->created_at"/>
                                </span>
                                <x-ui.admin-icon name="chevron"/>
                            </a></li>
                        @empty
                            <li class="admin-queue-empty">Tidak ada laporan yang perlu Anda tindak lanjuti.</li>
                        @endforelse
                    </ul>
                </section>
                <section class="admin-panel">
                    <header>
                        <h3><x-ui.admin-icon name="ktm"/> KTM Menunggu Review <span>{{ $counts['ktm'] }}</span></h3>
                        <a aria-label="Buka Antrean KTM" href="{{ route('admin.ktm.index', ['status' => 'pending_review']) }}">Lihat semua</a>
                    </header>
                    <ul class="admin-queue">
                        @forelse ($priorityKtm as $submission)
                            <li><a href="{{ route('admin.ktm.show', $submission) }}">
                                <span class="admin-queue-entry">
                                    <strong>{{ $submission->name_snapshot }}</strong>
                                    <small>Pengajuan #{{ $submission->id }}</small>
                                    @if ($submission->submitted_at->lt(now()->subHours(24)))
                                        <small class="admin-overdue">Menunggu lebih dari 24 jam</small>
                                    @endif
                                    <x-ui.wib-time :date="$submission->submitted_at"/>
                                </span>
                                <x-ui.admin-icon name="chevron"/>
                            </a></li>
                        @empty
                            <li class="admin-queue-empty">Semua pengajuan KTM sudah diperiksa.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </section>

        <section class="admin-panel admin-audit" aria-labelledby="audit-heading">
            <header><h2 id="audit-heading">Aktivitas audit terbaru</h2><a href="{{ route('admin.audit.index') }}">Buka log audit</a></header>
            <ol>
                @forelse ($latestAudit as $event)
                    <li>
                        <span><strong>{{ $event->action }}</strong><small>{{ $event->entity_type }} #{{ $event->entity_id }}</small></span>
                        <span>{{ $event->actorAdmin?->name ?? $event->actorUser?->name ?? 'Sistem' }}</span>
                        <x-ui.wib-time :date="$event->occurred_at"/>
                    </li>
                @empty
                    <li class="admin-queue-empty">Belum ada aktivitas yang tercatat.</li>
                @endforelse
            </ol>
        </section>
    </div>
@endsection
