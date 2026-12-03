<?php

namespace App\Services\Admin;

use Illuminate\Support\Str;

final class ActivityLabels
{
    public const ACTIONS = [
        'account.registered' => 'Akun baru',
        'account.password_changed' => 'Ganti password',
        'account.payment_methods_updated' => 'Edit metode bayar',
        'account.profile_updated' => 'Edit profil',
        'account.suspended' => 'Suspend akun',
        'account.unsuspended' => 'Aktifkan lagi akun',
        'cancellation.requested' => 'Ajukan pembatalan',
        'cancellation.approved' => 'Setujui pembatalan',
        'cancellation.rejected' => 'Tolak pembatalan',
        'cancellation.voided' => 'Tutup pengajuan pembatalan',
        'cancellation.withdrawn' => 'Tarik pengajuan pembatalan',
        'category.created' => 'Tambah kategori',
        'category.activated' => 'Aktifkan kategori',
        'category.deactivated' => 'Nonaktifkan kategori',
        'category.renamed' => 'Edit nama kategori',
        'clarification.requested' => 'Minta klarifikasi',
        'clarification.responded' => 'Balas klarifikasi',
        'demo.seeded' => 'Siapkan data demo',
        'delivery.submitted' => 'Kirim hasil pekerjaan',
        'gig.active' => 'Aktifkan gig',
        'gig.created' => 'Buat gig',
        'gig.inactive' => 'Nonaktifkan gig',
        'gig.inactivated' => 'Nonaktifkan gig',
        'gig.published' => 'Publikasikan gig',
        'gig.suspended' => 'Suspend gig',
        'gig.unsuspended' => 'Pulihkan gig',
        'gig.updated' => 'Edit gig',
        'ktm.approved' => 'Setujui KTM',
        'ktm.ocr_failed' => 'OCR KTM gagal',
        'ktm.pending_review' => 'KTM siap direview',
        'ktm.processing' => 'Proses OCR KTM',
        'ktm.rejected' => 'Tolak KTM',
        'ktm.submitted' => 'Upload KTM',
        'moderation.hide_review' => 'Sembunyikan ulasan',
        'moderation.hide_service_request' => 'Sembunyikan permintaan',
        'moderation.suspend_gig' => 'Suspend gig',
        'offer.accepted' => 'Terima penawaran',
        'offer.rejected' => 'Tolak penawaran',
        'offer.submitted' => 'Kirim penawaran',
        'offer.updated' => 'Edit penawaran',
        'offer.withdrawn' => 'Tarik penawaran',
        'order.cancelled' => 'Batalkan order',
        'order.completed' => 'Selesaikan order',
        'order.created' => 'Buat order',
        'order.dispute_closed' => 'Tutup sengketa order',
        'order.disputed' => 'Buka sengketa order',
        'order.mediation_decided' => 'Putuskan mediasi order',
        'payment.admin_verified' => 'Admin verifikasi pembayaran',
        'payment.method_selected' => 'Pilih metode bayar',
        'payment.proof_rejected' => 'Tolak bukti bayar',
        'payment.proof_submitted' => 'Kirim bukti bayar',
        'payment.proof_verified' => 'Verifikasi bukti bayar',
        'payment.rejected' => 'Tolak pembayaran',
        'payment.verified' => 'Verifikasi pembayaran',
        'refund.admin_confirmed' => 'Admin konfirmasi refund',
        'refund.confirmed' => 'Konfirmasi refund',
        'refund.proof_sent' => 'Kirim bukti refund',
        'refund.proof_submitted' => 'Kirim bukti refund',
        'refund.requested' => 'Ajukan refund',
        'report.claimed' => 'Ambil laporan',
        'report.decided' => 'Putuskan laporan',
        'report.dismissed' => 'Tolak laporan',
        'report.opened' => 'Buat laporan',
        'report.resolved' => 'Selesaikan laporan',
        'request.closed' => 'Tutup permintaan',
        'request.created' => 'Buat permintaan',
        'request.hidden' => 'Sembunyikan permintaan',
        'request.ordered' => 'Terima order dari permintaan',
        'request.published' => 'Publikasikan permintaan',
        'request.updated' => 'Edit permintaan',
        'review.created' => 'Tulis ulasan',
        'review.hidden' => 'Sembunyikan ulasan',
        'review.submitted' => 'Kirim ulasan',
        'revision.completed' => 'Selesaikan revisi',
        'revision.requested' => 'Minta revisi',
        'revision.started' => 'Mulai revisi',
    ];

    public const TARGETS = [
        'admins' => 'Admin',
        'categories' => 'Kategori',
        'chat_messages' => 'Pesan chat',
        'chat_rooms' => 'Chat',
        'gigs' => 'Gig',
        'ktm_verification_requests' => 'KTM',
        'order_deliveries' => 'Hasil pekerjaan',
        'orders' => 'Order',
        'payment_proofs' => 'Bukti bayar',
        'payments' => 'Pembayaran',
        'price_offers' => 'Penawaran',
        'report_clarification_responses' => 'Balasan klarifikasi',
        'report_clarifications' => 'Klarifikasi',
        'reports' => 'Laporan',
        'reviews' => 'Ulasan',
        'revisions' => 'Revisi',
        'service_requests' => 'Permintaan jasa',
        'users' => 'Akun mahasiswa',
    ];

    public static function action(string $code): string
    {
        return self::ACTIONS[$code] ?? Str::headline(str_replace('.', ' ', $code));
    }

    public static function target(string $code): string
    {
        return self::TARGETS[$code] ?? Str::headline($code);
    }
}
