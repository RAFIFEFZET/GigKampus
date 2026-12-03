@extends('layouts.admin')
@section('title', 'Dashboard')
@use('App\Services\Admin\ActivityLabels')

@section('content')
    <div class="admin-dashboard">
        <header class="admin-dashboard-heading">
            <h1>Dashboard</h1>
            <x-ui.wib-time :date="now()" :with-time="false"/>
        </header>

        <section aria-label="Ringkasan marketplace" class="admin-stats">
            <x-ui.stat-card label="Pembayaran verified" :value="$counts['verifiedValue']" :money="true"
                detail="Total pembayaran simulasi" :href="route('admin.orders.index', ['paymentStatus' => 'verified'])"/>
            <x-ui.stat-card label="Total mahasiswa" :value="$counts['students']"
                :detail="number_format($counts['verifiedStudents'], 0, ',', '.').' verified · '.number_format($counts['students'] - $counts['verifiedStudents'], 0, ',', '.').' belum verified'"
                :href="route('admin.moderation.index', ['jenis' => 'account'])"/>
            <x-ui.stat-card label="KTM menunggu review" :value="$counts['ktm']"
                :href="route('admin.ktm.index', ['status' => 'pending_review'])"/>
            <x-ui.stat-card label="Order aktif" :value="$counts['activeOrders']"
                detail="Termasuk order disputed" :href="route('admin.orders.index', ['status' => 'active'])"/>
            <x-ui.stat-card label="Order disputed" :value="$counts['disputes']"
                detail="Menunggu hasil mediasi" :href="route('admin.orders.index', ['status' => 'disputed'])"/>
            <x-ui.stat-card label="Laporan pending" :value="$counts['reports']"
                :href="route('admin.reports.index', ['filter' => 'active'])"/>
        </section>

        <section aria-labelledby="priority-heading" class="admin-dashboard-section">
            <h2 id="priority-heading">Antrean prioritas</h2>
            <div class="admin-priorities">
                <section class="admin-panel">
                    <header>
                        <h3><x-ui.admin-icon name="reports"/> Laporan pending <span>{{ $counts['reports'] }}</span></h3>
                        <a aria-label="Lihat semua laporan pending" href="{{ route('admin.reports.index', ['filter' => 'active']) }}">Lihat semua</a>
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
                                        <small>{{ $report->handled_by_admin_id ? 'Kasus saya' : 'Belum diambil' }}</small>
                                    @endif
                                    <x-ui.wib-time :date="$report->created_at"/>
                                </span>
                                <x-ui.admin-icon name="chevron"/>
                            </a></li>
                        @empty
                            <li class="admin-queue-empty">Belum ada laporan yang perlu dicek.</li>
                        @endforelse
                    </ul>
                </section>
                <section class="admin-panel">
                    <header>
                        <h3><x-ui.admin-icon name="ktm"/> KTM menunggu review <span>{{ $counts['ktm'] }}</span></h3>
                        <a aria-label="Lihat semua KTM yang menunggu review" href="{{ route('admin.ktm.index', ['status' => 'pending_review']) }}">Lihat semua</a>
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
                            <li class="admin-queue-empty">Belum ada KTM yang perlu direview.</li>
                        @endforelse
                    </ul>
                </section>
            </div>
        </section>

        <section class="admin-panel admin-audit" aria-labelledby="audit-heading">
            <header><h2 id="audit-heading">Aktivitas terbaru</h2><a href="{{ route('admin.audit.index') }}">Buka Activity Log</a></header>
            <ol>
                @forelse ($latestAudit as $event)
                    <li>
                        <span><strong>{{ ActivityLabels::action($event->action) }}</strong><small>{{ ActivityLabels::target($event->entity_type) }} #{{ $event->entity_id }}</small></span>
                        <span>{{ $event->actorAdmin?->name ?? $event->actorUser?->name ?? 'Sistem' }}</span>
                        <x-ui.wib-time :date="$event->occurred_at"/>
                    </li>
                @empty
                    <li class="admin-queue-empty">Belum ada aktivitas.</li>
                @endforelse
            </ol>
        </section>
    </div>
@endsection
