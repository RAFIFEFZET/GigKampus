# Panduan Panel Admin GigKampus untuk presentasi PBO

Panduan ini mengikuti kode di working tree GigKampus, termasuk perubahan Blade dan CSS pada panel Admin. Ada **8 halaman di sidebar, 2 halaman detail, dan 8 endpoint aksi** di bawah `/admin`.

## 1. Peta navigasi dan route

| Grup sidebar | Label | Halaman `GET` | Nama route | Titik masuk |
| --- | --- | --- | --- | --- |
| Ringkasan | Ringkasan | `/admin` | `admin.index` | `AdminDashboardController::__invoke()` |
| Ringkasan | Notifikasi | `/admin/notifikasi` | `admin.inbox.index` | Blade yang memuat `App\Livewire\Inbox\AdminNotifications` |
| Verifikasi & Moderasi | Review KTM | `/admin/ktm` | `admin.ktm.index` | `AdminKtmController::index()` → `App\Livewire\Admin\Ktm\Queue` |
| Verifikasi & Moderasi | Antrean Laporan | `/admin/laporan` | `admin.reports.index` | Blade yang memuat `App\Livewire\Admin\Reports\Queue` |
| Verifikasi & Moderasi | Moderasi | `/admin/moderasi` | `admin.moderation.index` | Blade yang memuat `App\Livewire\Admin\Moderation\Index` |
| Verifikasi & Moderasi | Kategori | `/admin/kategori` | `admin.categories.index` | `AdminCategoryController::index()` → `App\Livewire\Admin\Categories\Index` |
| Transaksi & Audit | Daftar Pesanan | `/admin/pesanan` | `admin.orders.index` | Blade yang memuat `App\Livewire\Admin\Orders\Index` |
| Transaksi & Audit | Log Audit | `/admin/audit-log` | `admin.audit.index` | Blade yang memuat `App\Livewire\Admin\Audit\Index` |
| Dari antrean atau dashboard | Detail Pengajuan KTM | `/admin/ktm/{verification}` | `admin.ktm.show` | `AdminKtmController::show()` |
| Dari antrean, dashboard, atau tautan konteks | Detail Mediasi | `/admin/laporan/{report}` | `admin.reports.show` | `AdminReportController::show()` |

Definisi navigasi dan route tersedia di [Sidebar.php](../app/Livewire/Admin/Sidebar.php#L16), [verification.php](../routes/verification.php#L21), [reports.php](../routes/reports.php#L21), dan [notifications.php](../routes/notifications.php#L6).

| Metode | Path | Nama route | Aksi controller |
| --- | --- | --- | --- |
| POST | `/admin/ktm/{verification}/setujui` | `admin.ktm.approve` | `AdminKtmController::approve()` |
| POST | `/admin/ktm/{verification}/tolak` | `admin.ktm.reject` | `AdminKtmController::reject()` |
| POST | `/admin/kategori` | `admin.categories.store` | `AdminCategoryController::store()` |
| PATCH | `/admin/kategori/{category}` | `admin.categories.rename` | `AdminCategoryController::rename()` |
| PATCH | `/admin/kategori/{category}/status` | `admin.categories.status` | `AdminCategoryController::changeStatus()` |
| POST | `/admin/laporan/{report}/ambil` | `admin.reports.claim` | `AdminReportController::claim()` |
| POST | `/admin/laporan/{report}/klarifikasi` | `admin.reports.clarify` | `AdminReportController::clarify()` |
| POST | `/admin/laporan/{report}/putusan` | `admin.reports.decide` | `AdminReportController::decide()` |

Aksi tabel dan dialog Moderasi berjalan melalui Livewire. Dialog KTM, Kategori, dan Log Audit dirender pada halaman masing-masing. Foto KTM diambil dari `GET /berkas/ktm/{id}` melalui route `files.show` yang berada di luar prefix Admin. [verification.php](../routes/verification.php#L15), [Moderation/Index.php](../app/Livewire/Admin/Moderation/Index.php#L97), [modal.blade.php](../resources/views/components/ui/modal.blade.php#L1).

**Akses.** Delapan dari sepuluh halaman memakai `auth:admin`. Daftar Pesanan dan Log Audit memakai `auth:admin,web` bersama `can:inspect-admin-records`. Gate menerima objek `Admin` saja, sehingga sesi mahasiswa saja ditolak. Komponen kedua halaman juga memeriksa akun guard `admin` saat render. Seluruh endpoint aksi di tabel memakai `auth:admin`. [auth.php](../config/auth.php#L41), [verification.php](../routes/verification.php#L33), [AppServiceProvider.php](../app/Providers/AppServiceProvider.php#L21), [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L42), [Audit/Index.php](../app/Livewire/Admin/Audit/Index.php#L45).

## 2. Perilaku bersama tabel dan navigasi

- **Tujuh tabel memakai `InteractsWithAdminTable`** pada Review KTM, Kategori, Antrean Laporan, Moderasi, Notifikasi, Daftar Pesanan, dan Log Audit. Pencarian diperbarui Livewire dengan jeda 350 ms. State pencarian, pengurutan, ukuran halaman, dan filter masing-masing disinkronkan dengan URL. Tombol **Reset Filter** mengembalikan nilai default filter dan mengosongkan pencarian. Angka pada tombol menghitung filter yang berbeda dari defaultnya. [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L11), [table-toolbar.blade.php](../resources/views/components/ui/table-toolbar.blade.php#L1).
- **Sorting dan pagination.** Header tertentu bisa diklik untuk mengganti arah urut. Trait memeriksa daftar kolom yang diizinkan, memakai primary key sebagai urutan tambahan, dan membatasi ukuran halaman ke **10, 25, atau 50** dengan default 10. Footer memperlihatkan rentang hasil, total, serta tombol sebelumnya dan berikutnya. Jika halaman aktif melampaui hasil setelah data berubah, tabel kembali ke halaman terakhir yang tersedia. [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L68), [sort-button.blade.php](../resources/views/components/ui/sort-button.blade.php#L1), [data-table.blade.php](../resources/views/components/ui/data-table.blade.php#L10).
- **Badge sidebar.** `Sidebar::render()` memanggil `Dashboard::badgeCounts()` untuk jumlah KTM berstatus menunggu review, seluruh laporan pending, dan notifikasi belum dibaca untuk admin yang masuk. Badge muncul saat angka positif. Sidebar polling setiap 30 detik selama terlihat dan menyegarkan data saat menerima `gigkampus:counts`. Jika Reverb dikonfigurasi, notifikasi pada kanal privat juga memicu penyegaran inbox dan badge. [Sidebar.php](../app/Livewire/Admin/Sidebar.php#L33), [sidebar.blade.php](../resources/views/livewire/admin/sidebar.blade.php#L1), [Dashboard.php](../app/Services/Admin/Dashboard.php#L21), [head.blade.php](../resources/views/layouts/partials/head.blade.php#L6), [app.js](../resources/js/app.js#L41).
- **Polish UI.** Tabel menampilkan status **Memuat data…** dengan `wire:loading.delay` dan memiliki area gulir yang bisa difokuskan. Pada layar sempit, sidebar memakai drawer dengan fokus terperangkap saat terbuka. Tombol tutup, Escape, dan klik lapisan latar dapat menutupnya. CSS menerapkan transisi drawer, dialog, dan umpan balik hover pada panel Admin di dalam aturan `prefers-reduced-motion: no-preference`. [data-table.blade.php](../resources/views/components/ui/data-table.blade.php#L1), [admin.blade.php](../resources/views/layouts/admin.blade.php#L6), [app.css](../resources/css/app.css#L9), [operate-motion.css](../resources/css/operate-motion.css#L18).

## 3. Detail per halaman

### Dashboard Admin · `/admin`

**Tujuan.** Menentukan prioritas kerja admin dan membuka daftar yang sudah terfilter dari kartu KPI. `AdminDashboardController::__invoke()` meneruskan admin yang masuk ke `Dashboard::overview()`. [AdminDashboardController.php](../app/Http/Controllers/AdminDashboardController.php#L11), [Dashboard.php](../app/Services/Admin/Dashboard.php#L32).

| KPI | Perhitungan dan tujuan klik |
| --- | --- |
| Nilai transaksi terverifikasi | Jumlah `amount` pembayaran berstatus `verified`. Buka Pesanan dengan filter pembayaran tervalidasi. |
| Total mahasiswa | Jumlah `User`, dengan rincian terverifikasi dan belum terverifikasi. Buka Moderasi tab Akun Mahasiswa. |
| KTM menunggu review | Pengajuan `pending_review`. Buka antrean Review KTM. |
| Pesanan aktif | Seluruh pesanan selain `completed` dan `cancelled`, termasuk sengketa. Buka Pesanan dengan filter status aktif. |
| Pesanan dalam sengketa | Pesanan `disputed`. Buka Pesanan dengan filter sengketa. |
| Laporan menunggu tindakan | Seluruh laporan `pending`. Buka Antrean Laporan aktif. |

Antrean prioritas berisi hingga lima KTM pending tertua dan hingga lima laporan pending yang belum diambil atau ditangani admin tersebut. Laporan dengan klarifikasi lewat tenggat dan belum dijawab diprioritaskan. Dashboard juga menampilkan delapan entri audit terbaru berupa tindakan, entitas, pelaku, dan waktu. KPI dihitung pada render halaman. Pembaruan berkala berada pada badge sidebar. [Dashboard.php](../app/Services/Admin/Dashboard.php#L42), [dashboard.blade.php](../resources/views/pages/admin/dashboard.blade.php#L11).

### Review KTM dan Detail Pengajuan KTM · `/admin/ktm` dan `/admin/ktm/{verification}`

- **Antrean.** `App\Livewire\Admin\Ktm\Queue::render()` memakai `KtmReviewQuery::listing()`. Cari nama saat pengajuan, email kampus, atau kandidat NIM OCR. Filter status mencakup semua pengajuan, menunggu review, diproses OCR, OCR gagal, disetujui, dan ditolak. Rentang tanggal memakai waktu pengajuan WIB. Default awalnya **Menunggu review**, diurutkan dari waktu pengajuan terbaru. **Reset Filter** mengubah status menjadi **Semua pengajuan**. Header mahasiswa, kandidat NIM, waktu pengajuan, status, dan waktu pemeriksaan dapat diurutkan. [Ktm/Queue.php](../app/Livewire/Admin/Ktm/Queue.php#L15), [KtmReviewQuery.php](../app/Services/Admin/KtmReviewQuery.php#L14), [ktm/queue.blade.php](../resources/views/livewire/admin/ktm/queue.blade.php#L1).
- **Pratinjau KTM.** Tombol **Pratinjau KTM** pada baris membuka dialog foto dengan pemuatan gambar `loading="lazy"`. **Lihat Detail** membuka halaman terpisah berisi foto yang dapat dibuka ukuran penuh, nama saat pengajuan, email, kandidat NIM, waktu pengajuan/OCR/pemeriksaan, pemeriksa, dan catatan bila tersedia. `KtmReviewQuery::history()` menampilkan pengajuan lain mahasiswa yang sama, 10 per halaman. [ktm/queue.blade.php](../resources/views/livewire/admin/ktm/queue.blade.php#L44), [ktm/show.blade.php](../resources/views/pages/admin/ktm/show.blade.php#L18), [KtmReviewQuery.php](../app/Services/Admin/KtmReviewQuery.php#L48).
- **Keputusan.** Pada status pending, dialog **Setujui KTM** menerima catatan opsional dan **Tolak KTM** mewajibkan alasan. Isian yang dikirim harus 5–1.000 karakter jika terisi. `AdminKtmController` mengotorisasi dan memvalidasi permintaan. `KtmVerification::review()` mengunci data mahasiswa dan pengajuan, memeriksa status, menyimpan keputusan, dan mencatat audit serta notifikasi. Persetujuan mengisi NIM dan mengaktifkan status verifikasi. Kandidat NIM yang sudah dipakai akun terverifikasi lain ditangani sebagai galat validasi. [AdminKtmController.php](../app/Http/Controllers/AdminKtmController.php#L32), [KtmVerification.php](../app/Services/KtmVerification.php#L56), [ktm/show.blade.php](../resources/views/pages/admin/ktm/show.blade.php#L56).
- **Privasi.** `KtmVerificationRequestPolicy::view()` mengizinkan admin atau pemilik pengajuan. `review()` hanya mengizinkan admin. Foto dilayani `PrivateFileController` dari disk privat setelah otorisasi, dengan `Cache-Control: private, no-store`. [KtmVerificationRequestPolicy.php](../app/Policies/KtmVerificationRequestPolicy.php#L11), [PrivateFileController.php](../app/Http/Controllers/PrivateFileController.php#L23).

### Kategori · `/admin/kategori`

Admin menambah kategori dan mengelola nama serta statusnya. Tabel mencari nama kategori, memfilter status aktif/nonaktif, dan mengurutkan nama, status, jumlah Gig, atau jumlah Permintaan Jasa. Urutan awal nama menaik. `App\Livewire\Admin\Categories\Index` mendelegasikan pembacaan ke `CategoryQuery::listing()`, yang menghitung kedua relasi dengan `withCount()`. [Categories/Index.php](../app/Livewire/Admin/Categories/Index.php#L18), [CategoryQuery.php](../app/Services/Admin/CategoryQuery.php#L10).

Dialog yang tersedia ialah **Tambah Kategori**, **Ubah Nama**, dan konfirmasi **Aktifkan/Nonaktifkan**. Form mutasi memakai CSRF. `AdminCategoryController` memvalidasi nama 2–100 karakter, menangani nama duplikat, dan memakai transaksi serta penguncian baris untuk perubahan kategori yang ada. Perubahan nama atau status hanya disimpan dan diaudit bila atribut berubah. Menonaktifkan kategori mempertahankan data terkait. [categories.blade.php](../resources/views/pages/admin/categories.blade.php#L6), [categories/index.blade.php](../resources/views/livewire/admin/categories/index.blade.php#L31), [AdminCategoryController.php](../app/Http/Controllers/AdminCategoryController.php#L23).

### Antrean Laporan dan Detail Mediasi · `/admin/laporan` dan `/admin/laporan/{report}`

- **Antrean.** Tab **Antrean aktif**, **Kasus aktif saya**, **Riwayat putusan**, dan **Semua kasus**. Filter mencakup jenis, kategori, status, penangan, dan rentang tanggal laporan WIB. Pilihan status dan penangan menyesuaikan tab. Pencarian mencakup ID, nama pelapor/penangan, dan deskripsi untuk kasus yang belum diambil atau ditangani admin tersebut. Default aktif memakai tanggal laporan dari yang tertua. Riwayat memakai tanggal putusan dari yang terbaru. Tabel menampilkan penangan dan memberi badge klarifikasi lewat tenggat untuk kasus aktif yang ditangani admin tersebut. [Reports/Queue.php](../app/Livewire/Admin/Reports/Queue.php#L37), [ReportQueue.php](../app/Services/Admin/ReportQueue.php#L14), [reports/queue.blade.php](../resources/views/livewire/admin/reports/queue.blade.php#L1).
- **Mediasi.** Kasus tanpa penangan menampilkan ringkasan dan **Ambil Kasus**. Admin penangan pada kasus aktif dapat melihat isi laporan, lampiran, dan konteks terkait seperti bukti bayar, QRIS pesanan, atau pengiriman hasil bila tersedia. **Baca Percakapan** membuka area chat baca saja melalui `?chat=1` dengan 20 pesan per halaman. **Minta Klarifikasi** memilih pihak dan mengirim pertanyaan dengan tenggat 24 jam. Putusan menunggu jawaban atau tenggat jika ada permintaan aktif yang belum dijawab. [AdminReportController.php](../app/Http/Controllers/AdminReportController.php#L17), [reports/show.blade.php](../resources/views/pages/admin/reports/show.blade.php#L20), [ClarificationService.php](../app/Services/ClarificationService.php#L18).
- **Putusan dan akses.** Form **Putusan Mediasi** tampil di halaman. Pilihannya bergantung pada jenis laporan dan tahap pesanan sebelum sengketa, misalnya memulihkan tahap, mengesahkan pembayaran, membatalkan dengan refund, mengonfirmasi refund, atau menyelesaikan pesanan sesuai tahap. Form dapat menampilkan bukti yang harus dipilih, konfirmasi, alasan, dan tindakan moderasi tambahan. Controller mendelegasikan klaim ke `ReportService`, klarifikasi ke `ClarificationService`, dan putusan ke `MediationDecisionService`. Detail kasus yang diambil admin lain ditolak dengan 403. `Report::isHandledBy()` mensyaratkan admin penangan dan status pending untuk tindakan kasus aktif. Bukti privat memiliki pemeriksaan akses tambahan di `PrivateFileController` dan policy yang dipanggilnya. [admin-decision-panel.blade.php](../resources/views/components/domain/admin-decision-panel.blade.php#L3), [MediationDecisionService.php](../app/Services/MediationDecisionService.php#L23), [AdminReportController.php](../app/Http/Controllers/AdminReportController.php#L25), [Report.php](../app/Models/Report.php#L99), [PrivateFileController.php](../app/Http/Controllers/PrivateFileController.php#L46), [ReportPolicy.php](../app/Policies/ReportPolicy.php#L63).

### Moderasi · `/admin/moderasi`

Empat tab menampilkan jumlah data per jenis. `App\Livewire\Admin\Moderation\Index` memakai `ModerationTable` untuk query, filter, jumlah laporan, serta alasan tindakan admin terakhir dari audit. Setiap tab punya kolom urut sesuai datanya, termasuk ID, status, waktu, dan jumlah laporan terkait. [Moderation/Index.php](../app/Livewire/Admin/Moderation/Index.php#L28), [ModerationTable.php](../app/Services/Admin/ModerationTable.php#L18), [moderation/index.blade.php](../resources/views/livewire/admin/moderation/index.blade.php#L1).

| Tab | Pencarian dan filter | Tindakan |
| --- | --- | --- |
| Gig | Judul, deskripsi, penjual, kategori, ID. Filter status dan kategori. | Suspend atau cabut suspend Gig. |
| Permintaan Jasa | Judul, deskripsi, pemesan, kategori, ID. Filter status dan kategori. | Tutup permintaan yang terbuka, atau sembunyikan permintaan yang masih terlihat. |
| Ulasan | Komentar, nama penulis/penjual, ID ulasan/pesanan. Filter visibilitas dan rating 1–5. | Ulasan tayang dapat memiliki tautan **Tinjau Kasus** ke laporan pending yang belum diambil atau ditangani admin tersebut. Penyembunyian diproses melalui mediasi laporan ulasan. |
| Akun Mahasiswa | Nama, email, NIM, ID. Filter status akun dan verifikasi. | Suspend atau cabut suspend akun. |

Dialog tindakan meminta alasan. Komponen memeriksa akun admin serta tindakan yang tersedia saat membuka dan menyimpan dialog. `ModerationService::apply()` memvalidasi alasan dan menjalankan transaksi, termasuk penguncian serta pengecekan kondisi entitas pada aksi yang bersangkutan. Tindakan tersimpan dicatat ke audit dan pihak terkait diberi notifikasi. [moderation/item.blade.php](../resources/views/livewire/admin/moderation/item.blade.php#L48), [Moderation/Index.php](../app/Livewire/Admin/Moderation/Index.php#L97), [ModerationService.php](../app/Services/ModerationService.php#L32).

### Notifikasi · `/admin/notifikasi`

Inbox menampilkan notifikasi milik admin yang masuk, dengan penghitung belum dibaca, pencarian judul/isi, filter jenis dan status baca, dan sorting judul, jenis, status baca, atau waktu diterima (default terbaru). Jenis diambil dari notifikasi akun, misalnya Verifikasi KTM, Laporan baru, dan Jawaban klarifikasi. Notifikasi belum dibaca dapat ditandai satu per satu atau sekaligus. **Lihat detail** muncul jika `Notification::destinationUrl()` menyediakan tujuan. Method tersebut memeriksa URL relatif yang tersimpan dan mempunyai tujuan cadangan untuk notifikasi seperti laporan dan KTM. [AdminNotifications.php](../app/Livewire/Inbox/AdminNotifications.php#L12), [NotificationQuery.php](../app/Services/Admin/NotificationQuery.php#L12), [notifications.blade.php](../resources/views/livewire/admin/notifications.blade.php#L1), [Notification.php](../app/Models/Notification.php#L68).

`AdminNotifications` mewarisi aksi baca dari `Notifications` dan memilih penerima melalui guard Admin. Pencarian ID untuk aksi baca dilakukan pada relasi `notifications()` penerima. Perubahan status baca memicu penyegaran badge. Pada konfigurasi Reverb, `NotificationChanged` mengirim sinyal melalui kanal privat `admin.{id}`, yang hanya dapat diikuti admin dengan ID sesuai. [Notifications.php](../app/Livewire/Inbox/Notifications.php#L18), [NotificationChanged.php](../app/Events/NotificationChanged.php#L10), [channels.php](../routes/channels.php#L11).

### Daftar Pesanan · `/admin/pesanan`

- **Fungsi dan data.** Explorer transaksi baca saja untuk melihat tanggal WIB, referensi `#ORD-YYYY-…`, judul snapshot, jenis transaksi, nama pembeli dan penjual, total rupiah, status pesanan, status/metode pembayaran dan refund. Bila relasi pembayaran kosong, tabel menampilkan **Belum tercatat**. Empat header yang dapat diklik ialah tanggal, pesanan (judul snapshot), total, dan status pesanan. Default tanggal terbaru. [orders/index.blade.php](../resources/views/livewire/admin/orders/index.blade.php#L15), [Order.php](../app/Models/Order.php#L137), [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L32).
- **Pencarian dan filter.** `OrderQuery::listing()` mencari ID numerik, nomor pesanan dengan atau tanpa awalan `#`, judul, serta nama kedua pihak. Jika nomor memuat tahun, query mencocokkan tahun pesanan dalam WIB. Filter mencakup status pesanan (termasuk kelompok pesanan aktif), jenis transaksi (Gig langsung atau Permintaan jasa), status pembayaran, metode (Transfer bank atau QRIS), dan status refund. [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L16), [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L42).
- **Riwayat dan privasi.** **Log audit** membuka `/admin/audit-log?orderId=<id>`. Tautan **Laporan #…** ditampilkan hanya untuk laporan yang belum diambil atau ditangani admin tersebut. Query memilih kolom transaksi serta metadata pembayaran yang dipakai tabel. Halaman menyediakan tautan ke audit dan mediasi, tanpa kontrol mutasi pesanan atau tampilan bukti bayar. Akses ke detail pesanan dan file pembayaran melalui route lain mengikuti `OrderPolicy::view()`, yang mensyaratkan komplain pesanan pending yang ditangani admin itu untuk akses admin. [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L20), [orders/index.blade.php](../resources/views/livewire/admin/orders/index.blade.php#L41), [OrderPolicy.php](../app/Policies/OrderPolicy.php#L13), [PrivateFileController.php](../app/Http/Controllers/PrivateFileController.php#L46).

### Log Audit · `/admin/audit-log`

- **Fungsi dan data.** Explorer baca saja untuk melacak waktu WIB, ID log, jenis/nama pelaku, tindakan, alasan yang diizinkan, entitas serta referensi pesanan/laporan. `App\Livewire\Admin\Audit\Index::render()` memakai `AuditQuery::listing()`, menghimpun opsi tindakan dan entitas dari log, serta menghitung diff untuk baris halaman aktif. Header waktu, pelaku, tindakan, dan entitas dapat diurutkan. Default waktu terbaru. [Audit/Index.php](../app/Livewire/Admin/Audit/Index.php#L35), [audit/index.blade.php](../resources/views/livewire/admin/audit/index.blade.php#L14).
- **Pencarian dan filter.** Cari tindakan, tipe entitas, nama pelaku, alasan yang diizinkan, atau ID numerik log/entitas/pesanan/laporan. Filter berdasarkan pelaku (Mahasiswa, Admin, Sistem), entitas, tindakan, ID pesanan, serta rentang tanggal WIB. Jika laporan terkait ditangani admin lain, alasan log terkait tidak tampil atau cocok lewat pencarian alasan. Referensi laporan masih bisa ditampilkan sebagai teks tanpa tautan. [AuditQuery.php](../app/Services/Admin/AuditQuery.php#L13), [audit/index.blade.php](../resources/views/livewire/admin/audit/index.blade.php#L34).
- **Dialog Lihat Diff JSON.** `AuditQuery::changes()` memproyeksikan snapshot `before_data` dan `after_data` lewat `publicState()`, membuang pasangan nilai yang identik, lalu menghasilkan JSON **Sebelum** dan **Sesudah**. Proyeksi menggunakan daftar kolom yang diizinkan, misalnya status, versi, metode/status pembayaran, status refund, flag moderasi, serta beberapa kolom bisnis untuk kategori, Gig, dan permintaan jasa. Hanya nilai skalar atau `null` yang lolos. Field seperti password hash, email, NIM, nomor rekening, serta path file berada di luar daftar. Blade merender hasil lewat interpolasi yang di-escape di dalam `<pre>`. Jika suatu sisi tidak punya perubahan yang dapat ditampilkan, nilainya `{}`. [AuditQuery.php](../app/Services/Admin/AuditQuery.php#L59), [audit/index.blade.php](../resources/views/livewire/admin/audit/index.blade.php#L54).

## 4. Alur demo 2–3 menit

Masuk melalui `/login` dengan akun admin demo. Login yang berhasil mengarahkan admin ke `/admin`. Periksa sebelum presentasi bahwa data sintetis yang tersedia mencakup foto KTM, pesanan dengan audit terkait, dan laporan yang dapat dibuka. [identity.php](../routes/identity.php#L8), [AuthenticationController.php](../app/Http/Controllers/Identity/AuthenticationController.php#L42), [DemoSeeder.php](../database/seeders/DemoSeeder.php#L70).

| Waktu | Klik dan tunjukkan |
| --- | --- |
| 0:00–0:25 | **Ringkasan**. Tunjukkan enam KPI, antrean prioritas, dan tiga jenis badge sidebar saat nilainya positif. |
| 0:25–0:55 | **Review KTM** → **Pratinjau KTM** → **Lihat Detail**. Tunjukkan kandidat NIM hasil OCR dan dialog keputusan bila baris pending tersedia. Tutup dialog tanpa menyimpan. |
| 0:55–1:40 | **Daftar Pesanan**. Cari satu referensi atau judul, ubah satu filter, lalu klik **Log audit** pada baris. Tunjukkan filter ID pesanan yang sudah terisi. Buka **Lihat Diff JSON** pada entri yang memiliki perubahan yang terlihat, misalnya perubahan status. |
| 1:40–2:15 | **Antrean Laporan** → **Kasus aktif saya** → **Buka kasus**. Tunjukkan akses penangan, bagian bukti, dan klarifikasi. Jika tersedia **Baca Percakapan**, buka untuk memperlihatkan mode baca saja. |
| 2:15–2:45 | **Moderasi** untuk beralih ke tab Ulasan atau Akun Mahasiswa, **Kategori** untuk melihat penghitung relasi, lalu **Notifikasi** untuk melihat filter belum dibaca. Tutup dengan menunjukkan `InteractsWithAdminTable` sebagai sumber perilaku tabel yang dipakai ulang. |
