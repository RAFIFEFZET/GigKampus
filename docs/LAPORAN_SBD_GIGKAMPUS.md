# BAB 1 — LATAR BELAKANG

Mahasiswa IPB memerlukan jasa penunjang kegiatan kampus, seperti desain poster, pembuatan situs web, dan pengolahan data. Informasi penawaran dan permintaan jasa yang tersebar di grup WhatsApp dan media sosial menimbulkan beberapa permasalahan.

1. Pencarian jasa belum terstruktur. Kategori, harga, dan durasi pengerjaan sulit dibandingkan ketika informasi tersebar di beberapa kanal.
2. Kesepakatan transaksi, lingkup pekerjaan, brief, dan kuota revisi sulit ditelusuri apabila hanya disampaikan dalam percakapan.
3. Verifikasi identitas mahasiswa serta bukti pembayaran dan pengembalian dana tersimpan terpisah. Status pemeriksaan dan hubungan bukti dengan transaksi sulit ditelusuri.
4. Riwayat pengiriman hasil dan pengajuan revisi mudah tercecer. Pemesan dan penyedia jasa kesulitan menentukan versi hasil yang sedang diperiksa.
5. Penanganan sengketa sulit diperiksa kembali ketika bukti, permintaan klarifikasi, tanggapan, dan putusan tidak tercatat pada satu kasus.

GigKampus merupakan marketplace berbasis web untuk transaksi jasa antar-mahasiswa IPB. Satu akun dalam tabel `users` dapat bertindak sebagai Buyer atau Seller sesuai konteks transaksi. Akun pengelola disimpan dalam `admins` dan menangani verifikasi serta moderasi. Pemesanan dapat berasal dari Gig berharga tetap atau penawaran privat pada Permintaan Jasa. Basis data PostgreSQL menyimpan data transaksi, menjaga keterkaitan antartabel, dan mempertahankan riwayat yang diperlukan untuk pemeriksaan.

Laporan ini mencakup rancangan ERD, identifikasi dependensi fungsional, normalisasi UNF sampai 3NF, struktur 21 tabel bisnis, dan implementasi serta pengujian SQL. Nama dan makna entitas mengacu pada dokumentasi arsitektur dan kode GigKampus. Definisi fisik diperiksa terhadap migrasi dan katalog PostgreSQL hasil migrasi. Contoh tahap normalisasi menggunakan data fiktif yang dapat direkonstruksi dengan DML pada Subbab 6.3.

# BAB 2 — TUJUAN

1. Merancang model data GigKampus dalam bentuk *Entity Relationship Diagram* (ERD).
2. Mengidentifikasi *functional dependency* (FD) antaratribut pada dua kasus utama GigKampus.
3. Melakukan normalisasi data dari UNF ke 1NF, 2NF, dan 3NF untuk mengurangi redundansi serta anomali penyisipan, pembaruan, dan penghapusan data.
4. Menghasilkan struktur 21 tabel bisnis beserta *primary key* (PK), *foreign key* (FK), dan constraint yang berlaku.
5. Mengimplementasikan rancangan basis data pada PostgreSQL dengan DDL, *trigger* dan *function*, DML, serta query pengujian.

# BAB 3 — RANCANGAN ERD / EER

## 3.1 Penjelasan Notasi

Notasi Chen menggambarkan entitas dengan persegi panjang, atribut dengan elips, dan relasi dengan belah ketupat. Atribut kunci primer digarisbawahi. Notasi *crow’s foot* pada ujung relasi menunjukkan minimum dan maksimum keterlibatan entitas. Lingkaran menandakan minimum nol, garis menandakan satu, dan kaki gagak menandakan banyak.

## 3.2 Gambar ERD

[PLACEHOLDER GAMBAR 1: ERD Sistem GigKampus (21 Entitas Bisnis)]

*Gambar 1. ERD Sistem GigKampus*

## 3.3 Daftar Entitas

| No | Entitas | Keterangan |
| --- | --- | --- |
| 1 | `admins` | Menyimpan akun pengelola untuk verifikasi identitas dan moderasi. |
| 2 | `users` | Menyimpan akun mahasiswa. Buyer dan Seller merupakan peran kontekstual pada akun yang sama. |
| 3 | `categories` | Menyimpan kategori yang digunakan bersama oleh Gig dan Permintaan Jasa. |
| 4 | `banks` | Menyimpan referensi nama bank yang dapat dipilih pada profil pembayaran Seller. |
| 5 | `gigs` | Menyimpan katalog jasa Seller dengan harga dasar, durasi, dan kuota revisi. |
| 6 | `service_requests` | Menyimpan permintaan khusus Buyer dengan rentang anggaran dan tanggal tenggat. |
| 7 | `price_offers` | Menyimpan penawaran privat Seller kepada Buyer pada satu Permintaan Jasa. |
| 8 | `orders` | Menyimpan transaksi dari Direct Gig atau penawaran Custom Request, termasuk snapshot kesepakatan dan status pembatalan. |
| 9 | `payments` | Menyimpan pembayaran utama per pesanan, verifikasi pembayaran, dan status pengembalian dana. |
| 10 | `payment_proofs` | Menyimpan setiap percobaan unggah bukti dan keputusan pemeriksaan Seller. |
| 11 | `revisions` | Menyimpan permintaan revisi bernomor per pesanan dan status penyelesaiannya. |
| 12 | `order_deliveries` | Menyimpan hasil pertama dan kiriman hasil per revisi dalam bentuk berkas atau tautan. |
| 13 | `reviews` | Menyimpan penilaian Buyer atas pesanan dan metadata moderasi ulasan. |
| 14 | `chat_rooms` | Menyimpan ruang privat Buyer dan Seller dari Gig atau penawaran privat. Ruang dapat terhubung ke pesanan. |
| 15 | `chat_messages` | Menyimpan pesan, lampiran atau tautan, serta waktu baca di ruang chat. |
| 16 | `notifications` | Menyimpan notifikasi untuk mahasiswa atau pengelola dengan referensi peristiwa opsional. |
| 17 | `reports` | Menyimpan laporan moderasi atau komplain pesanan, bukti, penangan, dan putusan. |
| 18 | `report_clarifications` | Menyimpan pertanyaan Admin kepada mahasiswa pada satu laporan dengan tenggat 24 jam. |
| 19 | `report_clarification_responses` | Menyimpan jawaban dan bukti susulan yang dikirim pada satu klarifikasi. |
| 20 | `ktm_verification_requests` | Menyimpan riwayat pengajuan KTM, snapshot nama, hasil OCR, serta keputusan pemeriksaan. |
| 21 | `audit_logs` | Menyimpan jejak audit peristiwa atas tindakan mahasiswa, Admin, atau sistem. |

## 3.4 Relasi dan Kardinalitas

Entitas A adalah tabel yang direferensikan dan Entitas B adalah tabel pemilik FK. Kolom kardinalitas menyatakan jumlah B untuk satu A, lalu jumlah A untuk satu B. Satu FK komposit dihitung sebagai satu relasi. Seluruh 56 FK menggunakan `ON DELETE RESTRICT` dan `ON UPDATE RESTRICT`. Referensi opsional memakai `MATCH SIMPLE`, sehingga komponen FK komposit yang bernilai `NULL` dapat meniadakan referensi pada baris tersebut.

| No | Entitas A | Relasi | Entitas B | Kardinalitas | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `banks` | Menjadi referensi bank | `users` | 0..N : 0..1 | `(bank_id) → banks(id)`. Bank pada rekening penerima. |
| 2 | `categories` | Mengelompokkan | `gigs` | 0..N : 1..1 | `(category_id) → categories(id)`. Kategori yang dipilih untuk katalog atau permintaan. |
| 3 | `users` | Berperan sebagai Seller | `gigs` | 0..N : 1..1 | `(seller_id) → users(id)`. Akun mahasiswa sebagai penyedia jasa. |
| 4 | `users` | Berperan sebagai Buyer | `service_requests` | 0..N : 1..1 | `(buyer_id) → users(id)`. Akun mahasiswa sebagai pemesan jasa. |
| 5 | `categories` | Mengelompokkan | `service_requests` | 0..N : 1..1 | `(category_id) → categories(id)`. Kategori yang dipilih untuk katalog atau permintaan. |
| 6 | `users` | Berperan sebagai Seller | `price_offers` | 0..N : 1..1 | `(seller_id) → users(id)`. Akun mahasiswa sebagai penyedia jasa. |
| 7 | `service_requests` | Menautkan permintaan | `price_offers` | 0..N : 1..1 | `(service_request_id) → service_requests(id)`. Permintaan Jasa yang terkait. |
| 8 | `users` | Berperan sebagai Buyer | `orders` | 0..N : 1..1 | `(buyer_id) → users(id)`. Akun mahasiswa sebagai pemesan jasa. |
| 9 | `users` | Mengajukan pembatalan | `orders` | 0..N : 0..1 | `(cancellation_requested_by_id) → users(id)`. Akun Buyer atau Seller yang meminta pembatalan. |
| 10 | `gigs` | Menjadi sumber Direct Gig | `orders` | 0..N : 0..1 | `(gig_id) → gigs(id)`. Wajib khusus Direct Gig. |
| 11 | `price_offers` | Menjadi sumber Custom Request | `orders` | 0..1 : 0..1 | `(price_offer_id) → price_offers(id)`. Wajib khusus Custom Request dan unik bila terisi. |
| 12 | `users` | Berperan sebagai Seller | `orders` | 0..N : 1..1 | `(seller_id) → users(id)`. Akun mahasiswa sebagai penyedia jasa. |
| 13 | `orders` | Menetapkan tagihan | `payments` | 0..1 : 1..1 | `(order_id, amount) → orders(id, total_price)`. Satu pembayaran per pesanan dengan nominal yang sama dengan total pesanan. |
| 14 | `admins` | Mengonfirmasi refund | `payments` | 0..N : 0..1 | `(refund_confirmed_by_admin_id) → admins(id)`. Pengonfirmasi dana kembali dari akun Admin. |
| 15 | `users` | Mengonfirmasi refund | `payments` | 0..N : 0..1 | `(refund_confirmed_by_user_id) → users(id)`. Pengonfirmasi dana kembali dari akun mahasiswa. |
| 16 | `admins` | Memverifikasi pembayaran | `payments` | 0..N : 0..1 | `(verified_by_admin_id) → admins(id)`. Verifikator dari akun Admin. |
| 17 | `users` | Memverifikasi pembayaran | `payments` | 0..N : 0..1 | `(verified_by_user_id) → users(id)`. Verifikator dari akun mahasiswa. |
| 18 | `payment_proofs` | Menetapkan bukti terverifikasi | `payments` | 0..1 : 0..1 | `(verified_proof_id, id) → payment_proofs(id, payment_id)`. Bukti yang dipilih wajib merupakan bukti dari pembayaran yang sama. |
| 19 | `payments` | Menerima bukti | `payment_proofs` | 0..N : 1..1 | `(payment_id) → payments(id)`. Pembayaran yang menerima percobaan unggah. |
| 20 | `users` | Memeriksa bukti | `payment_proofs` | 0..N : 0..1 | `(reviewed_by_seller_id) → users(id)`. Seller pemeriksa bukti unggahan. |
| 21 | `orders` | Menerima permintaan revisi | `revisions` | 0..N : 1..1 | `(order_id) → orders(id)`. Pesanan induk permintaan revisi. |
| 22 | `orders` | Menerima kiriman hasil | `order_deliveries` | 0..N : 1..1 | `(order_id) → orders(id)`. Pesanan induk hasil awal atau hasil revisi. |
| 23 | `revisions` | Menghasilkan kiriman revisi | `order_deliveries` | 0..1 : 0..1 | `(revision_id, order_id) → revisions(id, order_id)`. FK komposit menjamin revisi berasal dari pesanan yang sama. |
| 24 | `admins` | Menyembunyikan ulasan | `reviews` | 0..N : 0..1 | `(hidden_by_admin_id) → admins(id)`. Admin yang menyembunyikan ulasan. |
| 25 | `orders` | Menerima ulasan | `reviews` | 0..1 : 1..1 | `(order_id) → orders(id)`. Satu ulasan maksimum per pesanan. |
| 26 | `users` | Memberikan ulasan | `reviews` | 0..N : 1..1 | `(reviewer_id) → users(id)`. Akun mahasiswa pengulas. |
| 27 | `users` | Berperan sebagai Seller | `reviews` | 0..N : 1..1 | `(seller_id) → users(id)`. Akun mahasiswa sebagai penyedia jasa. |
| 28 | `users` | Berperan sebagai Buyer | `chat_rooms` | 0..N : 1..1 | `(buyer_id) → users(id)`. Akun mahasiswa sebagai pemesan jasa. |
| 29 | `gigs` | Menjadi sumber ruang chat | `chat_rooms` | 0..N : 0..1 | `(gig_id) → gigs(id)`. Sumber ketika ruang berasal dari Gig. |
| 30 | `orders` | Menautkan ruang pesanan | `chat_rooms` | 0..1 : 0..1 | `(order_id) → orders(id)`. Satu ruang maksimum per pesanan. |
| 31 | `price_offers` | Menjadi sumber ruang chat | `chat_rooms` | 0..N : 0..1 | `(price_offer_id) → price_offers(id)`. Sumber ketika ruang berasal dari penawaran. |
| 32 | `users` | Berperan sebagai Seller | `chat_rooms` | 0..N : 1..1 | `(seller_id) → users(id)`. Akun mahasiswa sebagai penyedia jasa. |
| 33 | `chat_rooms` | Menautkan ruang chat | `chat_messages` | 0..N : 1..1 | `(chat_room_id) → chat_rooms(id)`. Ruang chat yang terkait. |
| 34 | `users` | Mengirim pesan | `chat_messages` | 0..N : 1..1 | `(sender_id) → users(id)`. Akun mahasiswa pengirim pesan. |
| 35 | `admins` | Menerima notifikasi | `notifications` | 0..N : 0..1 | `(admin_id) → admins(id)`. Akun Admin penerima notifikasi. |
| 36 | `orders` | Menautkan pesanan | `notifications` | 0..N : 0..1 | `(order_id) → orders(id)`. Pesanan yang terkait. |
| 37 | `reports` | Menautkan laporan | `notifications` | 0..N : 0..1 | `(report_id) → reports(id)`. Laporan yang terkait. |
| 38 | `users` | Menerima notifikasi | `notifications` | 0..N : 0..1 | `(user_id) → users(id)`. Akun mahasiswa penerima notifikasi. |
| 39 | `chat_rooms` | Menjadi target laporan | `reports` | 0..N : 0..1 | `(chat_room_id) → chat_rooms(id)`. Ruang chat yang terkait. |
| 40 | `gigs` | Menjadi target laporan | `reports` | 0..N : 0..1 | `(gig_id) → gigs(id)`. Gig yang terkait. |
| 41 | `admins` | Menangani laporan | `reports` | 0..N : 0..1 | `(handled_by_admin_id) → admins(id)`. Admin penangan laporan. |
| 42 | `orders` | Menjadi target laporan | `reports` | 0..N : 0..1 | `(order_id) → orders(id)`. Pesanan yang terkait. |
| 43 | `users` | Mengajukan laporan | `reports` | 0..N : 1..1 | `(reporter_id) → users(id)`. Akun mahasiswa yang membuat laporan. |
| 44 | `reviews` | Menjadi target laporan | `reports` | 0..N : 0..1 | `(review_id) → reviews(id)`. Ulasan yang dilaporkan. |
| 45 | `service_requests` | Menjadi target laporan | `reports` | 0..N : 0..1 | `(service_request_id) → service_requests(id)`. Permintaan Jasa yang terkait. |
| 46 | `users` | Menerima klarifikasi | `report_clarifications` | 0..N : 1..1 | `(recipient_user_id) → users(id)`. Mahasiswa penerima pertanyaan klarifikasi. |
| 47 | `reports` | Memuat klarifikasi | `report_clarifications` | 0..N : 1..1 | `(report_id) → reports(id)`. Laporan yang memerlukan pertanyaan klarifikasi. |
| 48 | `admins` | Meminta klarifikasi | `report_clarifications` | 0..N : 1..1 | `(requested_by_admin_id) → admins(id)`. Admin yang mengajukan pertanyaan klarifikasi. |
| 49 | `report_clarifications` | Menerima tanggapan | `report_clarification_responses` | 0..N : 1..1 | `(clarification_id) → report_clarifications(id)`. Pertanyaan klarifikasi yang dijawab. |
| 50 | `users` | Menjawab klarifikasi | `report_clarification_responses` | 0..N : 1..1 | `(respondent_id) → users(id)`. Mahasiswa yang mengirim jawaban. |
| 51 | `admins` | Memeriksa pengajuan KTM | `ktm_verification_requests` | 0..N : 0..1 | `(reviewed_by_admin_id) → admins(id)`. Admin pemeriksa hasil pengajuan KTM. |
| 52 | `users` | Mengajukan verifikasi KTM | `ktm_verification_requests` | 0..N : 1..1 | `(user_id) → users(id)`. Mahasiswa pemilik pengajuan. |
| 53 | `admins` | Menjadi aktor audit | `audit_logs` | 0..N : 0..1 | `(actor_admin_id) → admins(id)`. Aktor dari akun Admin. |
| 54 | `users` | Menjadi aktor audit | `audit_logs` | 0..N : 0..1 | `(actor_user_id) → users(id)`. Aktor dari akun mahasiswa. |
| 55 | `orders` | Menautkan pesanan | `audit_logs` | 0..N : 0..1 | `(order_id) → orders(id)`. Pesanan yang terkait. |
| 56 | `reports` | Menautkan laporan | `audit_logs` | 0..N : 0..1 | `(report_id) → reports(id)`. Laporan yang terkait. |

Secara konseptual, Seller dan Permintaan Jasa berhubungan M:N melalui `price_offers`, dengan paling banyak satu penawaran per pasangan dan satu penawaran berstatus `accepted` per permintaan. Tipe transaksi menentukan sumber tunggal pesanan. `reports` menargetkan tepat satu dari lima objek sesuai tipe laporan. `notifications` ditujukan kepada satu akun mahasiswa atau Admin. Aturan pemilihan target dan penerima diperiksa oleh `CHECK` masing-masing tabel. Kardinalitas fisik `orders` ke `payments` adalah 0..1, sementara pembentukan pembayaran bersama pesanan dijalankan oleh aplikasi.

# BAB 4 — NORMALISASI

## 4.1 Bentuk Tidak Normal (UNF)

Normalisasi dilakukan pada dua kasus. Nama atribut bertitik merujuk pada kolom fisik. Nama berakhiran `_tampil` adalah alias proyeksi. Kurung kurawal menandai kelompok berulang. Workbook `NORMALISASI_SBD_GIGKAMPUS.xlsx` menampilkan proyeksi kolom terpilih agar tabel mudah dibaca. Definisi seluruh kolom fisik disajikan pada Bab 5.

### 1. Kasus 1 — Pesanan Direct Gig, Bukti Pembayaran, Hasil, dan Revisi

Satu pesanan dapat mempunyai beberapa percobaan unggah bukti, beberapa kiriman hasil, dan beberapa permintaan revisi. Pada pesanan 101, percobaan pertama ditolak, percobaan kedua disahkan, dan dua kiriman hasil dicatat. Pada pesanan 102, permintaan revisi masih terbuka ketika tabel contoh disusun.

| Nama Atribut | Tipe Data |
| --- | --- |
| `order_id` | `BIGINT` |
| `orders.buyer_id` | `BIGINT` |
| `buyer_name_tampil` | `VARCHAR(100)` |
| `orders.seller_id` | `BIGINT` |
| `seller_name_tampil` | `VARCHAR(100)` |
| `orders.gig_id` | `BIGINT` |
| `gigs.category_id` | `BIGINT` |
| `category_name_tampil` | `VARCHAR(100)` |
| `orders.title_snapshot` | `VARCHAR(150)` |
| `orders.category_name_snapshot` | `VARCHAR(100)` |
| `orders.total_price` | `NUMERIC(12,0)` |
| `order_status_tampil` | `VARCHAR(32)` |
| `payment_id` | `BIGINT` |
| `payments.amount` | `NUMERIC(12,0)` |
| `payments.payment_method` | `VARCHAR(16)` |
| `payment_status_tampil` | `VARCHAR(16)` |
| {`payment_proofs.attempt_no`} | `INTEGER` |
| {`payment_proofs.original_filename`} | `VARCHAR(255)` |
| {`payment_proofs.seller_review_status`} | `VARCHAR(16)` |
| {`payment_proofs.rejection_reason`} | `TEXT` |
| {`revisions.revision_no`} | `SMALLINT` |
| {`revisions.revision_note`} | `TEXT` |
| {`revision_status_tampil`} | `VARCHAR(16)` |
| {`versi_hasil_tampil`} | `SMALLINT` |
| {`order_deliveries.result_url`} | `VARCHAR(2048)` |
| {`order_deliveries.delivery_note`} | `TEXT` |

[PLACEHOLDER GAMBAR: Screenshot Tabel UNF Kasus 1 dari Excel]

### 2. Kasus 2 — Permintaan Jasa, Penawaran Privat, dan Klarifikasi Laporan

Satu permintaan dapat menerima beberapa penawaran. Pesanan yang dibuat dari penawaran terpilih dapat menjadi objek komplain. Satu laporan memuat beberapa pertanyaan klarifikasi, dan satu pertanyaan dapat menerima beberapa jawaban. Permintaan 401 menerima dua penawaran dan terkait komplain 701 melalui pesanan 103. Permintaan 402 mempunyai penawaran tanpa laporan.

| Nama Atribut | Tipe Data |
| --- | --- |
| `service_request_id` | `BIGINT` |
| `service_requests.buyer_id` | `BIGINT` |
| `buyer_name_tampil` | `VARCHAR(100)` |
| `service_requests.category_id` | `BIGINT` |
| `category_name_tampil` | `VARCHAR(100)` |
| `service_requests.title` | `VARCHAR(150)` |
| `service_requests.deadline_date` | `DATE` |
| `request_status_tampil` | `VARCHAR(16)` |
| {`price_offers.seller_id`} | `BIGINT` |
| {`seller_name_tampil`} | `VARCHAR(100)` |
| {`price_offers.offered_price`} | `NUMERIC(12,0)` |
| {`offer_status_tampil`} | `VARCHAR(16)` |
| {`report_id`} | `BIGINT` |
| {`reports.order_id`} | `BIGINT` |
| {`reports.report_type`} | `VARCHAR(32)` |
| {`report_status_tampil`} | `VARCHAR(16)` |
| {`clarification_id`} | `BIGINT` |
| {`report_clarifications.requested_by_admin_id`} | `BIGINT` |
| {`admin_name_tampil`} | `VARCHAR(100)` |
| {`report_clarifications.recipient_user_id`} | `BIGINT` |
| {`recipient_name_tampil`} | `VARCHAR(100)` |
| {`report_clarifications.question`} | `TEXT` |
| {`report_clarifications.requested_at`} | `TIMESTAMPTZ` |
| {`report_clarifications.due_at`} | `TIMESTAMPTZ` |
| {`urutan_tanggapan_tampil`} | `BIGINT` (hasil ROW_NUMBER()) |
| {`report_clarification_responses.respondent_id`} | `BIGINT` |
| {`respondent_name_tampil`} | `VARCHAR(100)` |
| {`report_clarification_responses.response_text`} | `TEXT` |
| {`report_clarification_responses.submitted_at`} | `TIMESTAMPTZ` |

[PLACEHOLDER GAMBAR: Screenshot Tabel UNF Kasus 2 dari Excel]

## 4.2 Functional Dependency (FD)

FD dikelompokkan menurut determinan yang sama. *Full* berarti semua komponen kunci gabungan diperlukan, *partial* berarti sebagian kunci sudah cukup, dan *transitive* menjelaskan jalur penentuan melalui atribut nonkunci pada proyeksi gabungan. Dependensi di bawah berlaku pada tingkat data yang dinyatakan, termasuk data master saat ini dan proyeksi yang dibatasi pada jenis transaksi tertentu.

### 1. Kasus 1 — Pesanan Direct Gig, Bukti Pembayaran, Hasil, dan Revisi

| No | Determinan (A) | Bergantung (B) | Jenis (Full / Partial / Transitive) | Keterangan |
| --- | --- | --- | --- | --- |
| FD1 | `order_id` | `buyer_id, seller_id, gig_id, title_snapshot, category_name_snapshot, total_price, order_status_tampil` | Partial | Header hanya bergantung pada pesanan. |
| FD2 | `order_id` | `payment_id, amount, payment_method, payment_status_tampil` | Partial | UNIQUE pada payments.order_id membatasi satu pembayaran per pesanan. |
| FD3 | `order_id, attempt_no` | `original_filename, seller_review_status, rejection_reason` | Full | Nomor percobaan dapat digunakan kembali pada pembayaran lain. |
| FD4 | `order_id, revision_no` | `revision_note, revision_status_tampil` | Full | Nomor revisi unik dalam satu pesanan. |
| FD5 | `order_id, versi_hasil_tampil` | `result_url, delivery_note` | Full | Versi 0 adalah hasil awal. Versi positif mengikuti nomor revisi pesanan. |
| FD6 | `buyer_id` | `buyer_name_tampil` | Transitive | Nama Buyer dibaca melalui users.id. |
| FD7 | `seller_id` | `seller_name_tampil` | Transitive | Nama Seller dibaca melalui users.id. |
| FD8 | `gig_id` | `category_id` | Transitive | Kategori saat ini ditentukan oleh Gig pada proyeksi Direct Gig. |
| FD9 | `category_id` | `category_name_tampil` | Transitive | Nama kategori saat ini berasal dari categories. |
| FD10 | `payment_id, attempt_no` | `payment_proofs.id, original_filename, seller_review_status, rejection_reason` | Full | Kunci alternatif fisik pada payment_proofs. |

### 2. Kasus 2 — Permintaan Jasa, Penawaran Privat, dan Klarifikasi Laporan

| No | Determinan (A) | Bergantung (B) | Jenis (Full / Partial / Transitive) | Keterangan |
| --- | --- | --- | --- | --- |
| FD11 | `service_request_id` | `buyer_id, category_id, title, deadline_date, request_status_tampil` | Partial | Data header berlaku untuk semua penawaran pada satu permintaan. |
| FD12 | `service_request_id, seller_id` | `price_offers.id, offered_price, offer_status_tampil` | Full | Satu Seller dapat mengajukan satu penawaran per permintaan. |
| FD13 | `clarification_id` | `report_id, requested_by_admin_id, recipient_user_id, question, requested_at, due_at` | Partial | Pertanyaan dan tenggat tetap sama bagi seluruh tanggapan pada pertanyaan tersebut. |
| FD14 | `clarification_id, urutan_tanggapan_tampil` | `respondent_id, response_text, submitted_at` | Full | Satu pasangan menentukan satu jawaban pada himpunan contoh. |
| FD15 | `report_id` | `order_id, report_type, report_status_tampil` | Transitive | Data laporan berasal dari reports, melalui report_id pada klarifikasi. |
| FD16 | `buyer_id` | `buyer_name_tampil` | Transitive | Nama Buyer berasal dari users. |
| FD17 | `seller_id` | `seller_name_tampil` | Partial | seller_id adalah bagian dari kunci gabungan pada proyeksi penawaran. |
| FD18 | `category_id` | `category_name_tampil` | Transitive | Nama kategori saat ini berasal dari categories. |
| FD19 | `requested_by_admin_id` | `admin_name_tampil` | Transitive | Nama peminta klarifikasi berasal dari admins. |
| FD20 | `recipient_user_id` | `recipient_name_tampil` | Transitive | Nama penerima berasal dari users. |
| FD21 | `respondent_id` | `respondent_name_tampil` | Transitive | Nama pengirim jawaban berasal dari users. |
| FD22 | `order_id` | `price_offer_id` | Transitive | Untuk pesanan Custom Request, sumbernya adalah penawaran yang diterima. |
| FD23 | `price_offer_id` | `service_request_id` | Transitive | Setiap penawaran berasal dari satu permintaan. |
| FD24 | `requested_at` | `due_at` | Transitive | Tenggat disimpan dan dibatasi CHECK ke waktu permintaan ditambah 24 jam. |

## 4.3 Bentuk Normal Pertama (1NF)

### 1. Kasus 1 — Pesanan Direct Gig, Bukti Pembayaran, Hasil, dan Revisi

Percobaan bukti, revisi, dan kiriman hasil disusun masing-masing dalam satu proyeksi atomik. Kunci kandidat gabungan untuk proyeksi bukti adalah {`order_id`, `attempt_no`}, karena satu order hanya memiliki paling banyak satu payment dan nomor percobaan unik di dalam payment. Di tabel fisik, kunci alternatifnya adalah {`payment_id`, `attempt_no`}. Kunci kandidat proyeksi revisi adalah {`order_id`, `revision_no`}. Kunci kandidat proyeksi hasil adalah {`order_id`, `versi_hasil_tampil`}. Nilai tampilan 0 menandai hasil pertama, dan nilai positif mengikuti nomor revisi. Indeks hasil pertama dan keunikan `revision_id` menegakkan pemetaan tersebut. Proyeksi ini menggunakan kunci lokal tanpa membawa ID global detail. Pemisahan proyeksi mencegah produk Kartesius antarkelompok yang berulang secara independen.

[PLACEHOLDER GAMBAR: Screenshot Tabel 1NF Kasus 1 dari Excel]

### 2. Kasus 2 — Permintaan Jasa, Penawaran Privat, dan Klarifikasi Laporan

Setiap penawaran privat menempati satu baris dengan kunci kandidat {`service_request_id`, `seller_id`}. Setiap tanggapan menempati satu baris dengan kunci kandidat {`clarification_id`, `urutan_tanggapan_tampil`} pada proyeksi pedagogis. Urutan merupakan nomor baris per klarifikasi menurut `submitted_at` dan `id` pada himpunan contoh. PostgreSQL memakai PK `id` untuk tanggapan. Daftar klarifikasi atomik dipertahankan tersendiri agar pertanyaan 802 tetap tercatat ketika belum ada jawaban. Data permintaan dan identitas masih berulang dalam proyeksi gabungan.

[PLACEHOLDER GAMBAR: Screenshot Tabel 1NF Kasus 2 dari Excel]

## 4.4 Bentuk Normal Kedua (2NF)

Atribut yang hanya memerlukan sebagian kunci kandidat dipisahkan menurut tingkat data asalnya. Tabel antara berikut merupakan hasil analisis. Tanda `*` menandai PK proyeksi.

### 1. Kasus 1 — Pesanan Direct Gig, Bukti Pembayaran, Hasil, dan Revisi

| Nama Tabel Baru | Kolom-kolomnya (PK ditandai *) | Partial FD yang dipindahkan |
| --- | --- | --- |
| `orders_2nf` | `order_id*`, `buyer_id`, `buyer_name_tampil`, `seller_id`, `seller_name_tampil`, `gig_id`, `category_id`, `category_name_tampil`, `title_snapshot`, `total_price`, `order_status_tampil` | FD1. Header dipisahkan dari bukti, revisi, dan pengiriman. |
| `payments` | `id*`, `order_id`, `amount`, `payment_method`, `status` | FD2. Header pembayaran dipisahkan dari percobaan unggah. |
| `payment_proofs` | `id*`, `payment_id`, `attempt_no`, `original_filename`, `seller_review_status`, `rejection_reason` | FD3 dan FD10. Detail bergantung penuh pada pasangan payment dan nomor percobaan. |
| `revisions` | `id*`, `order_id`, `revision_no`, `revision_note`, `status` | FD4. Nomor revisi dibatasi pada satu pesanan. |
| `order_deliveries` | `id*`, `order_id`, `revision_id`, `result_url`, `delivery_note` | FD5. Versi diganti dengan rujukan revisi atau NULL untuk hasil pertama. |

[PLACEHOLDER GAMBAR: Screenshot Tabel 2NF Kasus 1 dari Excel]

### 2. Kasus 2 — Permintaan Jasa, Penawaran Privat, dan Klarifikasi Laporan

| Nama Tabel Baru | Kolom-kolomnya (PK ditandai *) | Partial FD yang dipindahkan |
| --- | --- | --- |
| `service_requests_2nf` | `service_request_id*`, `buyer_id`, `buyer_name_tampil`, `category_id`, `category_name_tampil`, `title`, `deadline_date`, `request_status_tampil` | FD11. Header permintaan dipisahkan dari penawaran. |
| `price_offers_2nf` | `id*`, `service_request_id`, `seller_id`, `offered_price`, `status` | FD12. Harga dan status bergantung pada pasangan permintaan dan Seller. |
| `users_seller_2nf` | `id*`, `name` | FD17. Nama Seller bergantung pada seller_id saja. |
| `report_clarifications_2nf` | `clarification_id*`, `report_id`, `order_id`, `report_type`, `report_status_tampil`, `requested_by_admin_id`, `admin_name_tampil`, `recipient_user_id`, `recipient_name_tampil`, `question`, `requested_at`, `due_at` | FD13. Header klarifikasi dipisahkan dari jawaban. |
| `report_clarification_responses_2nf` | `id*`, `clarification_id`, `respondent_id`, `respondent_name_tampil`, `response_text`, `submitted_at` | FD14. Satu baris per jawaban, dengan ID fisik sebagai identitas. |

[PLACEHOLDER GAMBAR: Screenshot Tabel 2NF Kasus 2 dari Excel]

## 4.5 Bentuk Normal Ketiga (3NF)

Atribut master ditempatkan pada tabel yang kuncinya menentukan nilai tersebut. Tabel transaksi menyimpan FK dan atribut yang berlaku pada kejadian transaksi. Tabel di bawah menampilkan proyeksi dari tabel fisik yang dibahas dalam workbook. Kamus data Bab 5 memuat kolom lengkap.

### 1. Kasus 1 — Pesanan Direct Gig, Bukti Pembayaran, Hasil, dan Revisi

| Nama Tabel Baru | Kolom-kolomnya (PK dan FK ditandai) | Transitive FD yang dihilangkan |
| --- | --- | --- |
| `orders` | `id(PK)`, `buyer_id(FK)`, `seller_id(FK)`, `gig_id(FK)`, `title_snapshot`, `category_name_snapshot`, `total_price`, `status` | FD6–FD9. Nama akun dan kategori saat ini dipisahkan. Snapshot tetap tersimpan. |
| `gigs` | `id(PK)`, `seller_id(FK)`, `category_id(FK)`, `title` | FD8. FK kategori dipindah ke relasi asalnya. |
| `users` | `id(PK)`, `name` | FD6 dan FD7. Menyimpan satu nama per akun. |
| `categories` | `id(PK)`, `name` | FD9. Menyimpan nama kategori saat ini. |
| `payments` | `id(PK/FK)`, `order_id(FK)`, `amount(FK)`, `payment_method`, `status`, `verified_proof_id(FK)` | FD2 menyusun relasi pembayaran. Nominal dipertahankan oleh FK komposit. |
| `payment_proofs` | `id(PK)`, `payment_id(FK)`, `attempt_no`, `original_filename`, `seller_review_status`, `rejection_reason` | FD3 dan FD10. Atribut percobaan tetap pada relasi bukti. |
| `revisions` | `id(PK)`, `order_id(FK)`, `revision_no`, `revision_note`, `status` | FD4. Atribut permintaan tetap pada relasi revisi. |
| `order_deliveries` | `id(PK)`, `order_id(FK)`, `revision_id(FK)`, `result_url`, `delivery_note` | FD5. Hasil menyimpan rujukan revisi pada order yang sama. |

[PLACEHOLDER GAMBAR: Screenshot Tabel 3NF Kasus 1 dari Excel]

### 2. Kasus 2 — Permintaan Jasa, Penawaran Privat, dan Klarifikasi Laporan

| Nama Tabel Baru | Kolom-kolomnya (PK dan FK ditandai) | Transitive FD yang dihilangkan |
| --- | --- | --- |
| `service_requests` | `id(PK)`, `buyer_id(FK)`, `category_id(FK)`, `title`, `deadline_date`, `status` | FD16 dan FD18. Nama master dibaca melalui FK. |
| `price_offers` | `id(PK)`, `service_request_id(FK)`, `seller_id(FK)`, `offered_price`, `status` | FD17 sudah dipisahkan pada 2NF. Penawaran menyimpan FK Seller. |
| `orders` | `id(PK)`, `price_offer_id(FK)`, `buyer_id(FK)`, `seller_id(FK)`, `status` | FD22–FD23. Pesanan menautkan offer dan permintaan ditelusuri melalui offer. |
| `reports` | `id(PK)`, `order_id(FK)`, `reporter_id(FK)`, `handled_by_admin_id(FK)`, `report_type`, `status` | FD15. Data laporan dipisahkan dari klarifikasi. |
| `report_clarifications` | `id(PK)`, `report_id(FK)`, `requested_by_admin_id(FK)`, `recipient_user_id(FK)`, `question`, `requested_at`, `due_at` | FD15, FD19, dan FD20. Laporan dan identitas dijangkau lewat FK. FD24 dipertahankan secara terkendali. |
| `report_clarification_responses` | `id(PK)`, `clarification_id(FK)`, `respondent_id(FK)`, `response_text`, `submitted_at` | FD21. Nama penjawab berasal dari users. |
| `admins` | `id(PK)`, `name` | FD19. Nama Admin berasal dari tabel akun pengelola. |
| `users` | `id(PK)`, `name` | FD16, FD20, dan FD21. Nama Buyer, penerima, dan penjawab bergabung dengan master yang telah menampung nama Seller (FD17). |
| `categories` | `id(PK)`, `name` | FD18. Nama kategori dipisahkan dari permintaan. |

[PLACEHOLDER GAMBAR: Screenshot Tabel 3NF Kasus 2 dari Excel]

Komplain 701 mengisi `reports.order_id`. Jalur ke Permintaan Jasa adalah `reports.order_id → orders.price_offer_id → price_offers.service_request_id`. Laporan bertipe `request_report` mengikuti jalur langsung melalui `reports.service_request_id`. Penyimpanan kedua target pada laporan yang sama ditolak oleh `reports_target_check`.

## 4.6 Tabel Pendukung dan Hasil Akhir Normalisasi

Tujuh tabel berikut melengkapi entitas pada kedua kasus. FD menunjukkan bahwa ID masing-masing baris menentukan atribut tersimpan pada tingkat data entitas tersebut.

| Tabel | Asal Data | Functional Dependency |
| --- | --- | --- |
| `banks` | Referensi bank untuk tujuan pembayaran. | `id → name` |
| `reviews` | Penilaian Buyer dan moderasi ulasan. | `id → order_id, reviewer_id, seller_id, rating, atribut ulasan dan moderasi` |
| `chat_rooms` | Ruang percakapan pra-pesan dan ruang terhubung pesanan. | `id → buyer_id, seller_id, gig_id, price_offer_id, order_id, atribut ruang` |
| `chat_messages` | Pesan, bukti refund, dan waktu baca. | `id → chat_room_id, sender_id, client_message_key, isi dan waktu pesan` |
| `ktm_verification_requests` | Berkas sintetis pengajuan, hasil OCR, dan pemeriksaan Admin. | `id → user_id, name_snapshot, status, metadata pengajuan dan pemeriksaan` |
| `notifications` | Inbox peristiwa mahasiswa dan pengelola. | `id → penerima, rujukan, isi dan status baca` |
| `audit_logs` | Jejak perubahan bisnis. | `id → aktor, aksi, objek, konteks, nilai sebelum/sesudah dan waktu` |

### Hasil Akhir 3NF (21 Tabel Bisnis)

| Tabel | Primary Key | Foreign Key |
| --- | --- | --- |
| `admins` | `id` | — |
| `users` | `id` | `(bank_id) → banks(id)` |
| `categories` | `id` | — |
| `banks` | `id` | — |
| `gigs` | `id` | `(category_id) → categories(id)` · `(seller_id) → users(id)` |
| `service_requests` | `id` | `(buyer_id) → users(id)` · `(category_id) → categories(id)` |
| `price_offers` | `id` | `(seller_id) → users(id)` · `(service_request_id) → service_requests(id)` |
| `orders` | `id` | `(buyer_id) → users(id)` · `(cancellation_requested_by_id) → users(id)` · `(gig_id) → gigs(id)` · `(price_offer_id) → price_offers(id)` · `(seller_id) → users(id)` |
| `payments` | `id` | `(order_id, amount) → orders(id, total_price)` · `(refund_confirmed_by_admin_id) → admins(id)` · `(refund_confirmed_by_user_id) → users(id)` · `(verified_by_admin_id) → admins(id)` · `(verified_by_user_id) → users(id)` · `(verified_proof_id, id) → payment_proofs(id, payment_id)` |
| `payment_proofs` | `id` | `(payment_id) → payments(id)` · `(reviewed_by_seller_id) → users(id)` |
| `revisions` | `id` | `(order_id) → orders(id)` |
| `order_deliveries` | `id` | `(order_id) → orders(id)` · `(revision_id, order_id) → revisions(id, order_id)` |
| `reviews` | `id` | `(hidden_by_admin_id) → admins(id)` · `(order_id) → orders(id)` · `(reviewer_id) → users(id)` · `(seller_id) → users(id)` |
| `chat_rooms` | `id` | `(buyer_id) → users(id)` · `(gig_id) → gigs(id)` · `(order_id) → orders(id)` · `(price_offer_id) → price_offers(id)` · `(seller_id) → users(id)` |
| `chat_messages` | `id` | `(chat_room_id) → chat_rooms(id)` · `(sender_id) → users(id)` |
| `notifications` | `id` | `(admin_id) → admins(id)` · `(order_id) → orders(id)` · `(report_id) → reports(id)` · `(user_id) → users(id)` |
| `reports` | `id` | `(chat_room_id) → chat_rooms(id)` · `(gig_id) → gigs(id)` · `(handled_by_admin_id) → admins(id)` · `(order_id) → orders(id)` · `(reporter_id) → users(id)` · `(review_id) → reviews(id)` · `(service_request_id) → service_requests(id)` |
| `report_clarifications` | `id` | `(recipient_user_id) → users(id)` · `(report_id) → reports(id)` · `(requested_by_admin_id) → admins(id)` |
| `report_clarification_responses` | `id` | `(clarification_id) → report_clarifications(id)` · `(respondent_id) → users(id)` |
| `ktm_verification_requests` | `id` | `(reviewed_by_admin_id) → admins(id)` · `(user_id) → users(id)` |
| `audit_logs` | `id` | `(actor_admin_id) → admins(id)` · `(actor_user_id) → users(id)` · `(order_id) → orders(id)` · `(report_id) → reports(id)` |

## 4.7 Catatan Denormalisasi (Opsional)

Snapshot mencatat keadaan pada saat peristiwa bisnis. Nilainya dapat berbeda dari master saat ini, sehingga `gig_id` atau `user_id` saja tidak menentukan nilai snapshot untuk semua kejadian historis. Sebagian nilai transaksi sengaja disalin untuk menjaga kesepakatan dan jejak audit. Rekap 3NF menggambarkan dekomposisi logis kasus. Skema fisik mempertahankan beberapa atribut turunan dan aturan redundansi, termasuk tenggat klarifikasi dan tipe target, sehingga tidak diklaim sebagai 3NF ketat untuk setiap dependensi yang ditegakkan.

| Tabel & Kolom | Jenis Denormalisasi | Alasan Teknis & Audit |
| --- | --- | --- |
| `orders.title_snapshot`, `scope_description_snapshot`, `category_name_snapshot` | Snapshot kontrak | Menyimpan judul, lingkup, dan kategori yang berlaku saat pesanan dibuat. Perubahan katalog tidak mengubah riwayat. |
| `orders.total_price`, `max_revisions_snapshot`, `delivery_days_snapshot` | Snapshot syarat transaksi | Menyimpan nominal, kuota revisi, dan durasi Direct Gig. Tenggat Direct Gig ditetapkan setelah verifikasi pembayaran pertama dengan durasi tersebut. Custom Request memakai tenggat kesepakatan dengan durasi snapshot NULL. |
| `orders.bank_name_snapshot`, `bank_account_number_snapshot`, `bank_account_holder_name_snapshot` | Snapshot rekening tujuan | Menyimpan tujuan transfer ketika transaksi dibuat agar perubahan profil pembayaran Seller tidak mengalihkan pesanan yang sudah tercatat. |
| `orders.qris_image_path_snapshot`, `qris_holder_name_snapshot` | Snapshot tujuan QRIS | Mempertahankan path QRIS dan identitas penerima yang disepakati untuk pemeriksaan transaksi. |
| `orders.seller_proposal_snapshot`, `orders.buyer_brief` | Isi kesepakatan transaksi | Proposal disalin untuk Custom Request. Brief dimasukkan Buyer saat Direct Gig. `orders_snapshot_immutable` melindungi keduanya setelah penyimpanan. |
| `ktm_verification_requests.name_snapshot` | Snapshot identitas pengajuan | Menyimpan nama untuk pemeriksaan KTM. Pengajuan baru berstatus `processing` atau `pending_review` divalidasi terhadap nama akun di bawah kunci baris. Perubahan snapshot ditolak oleh trigger riwayat pengajuan. |
| `payments.amount` | Duplikasi nominal terkendali | FK komposit `payments(order_id, amount) → orders(id, total_price)` menjamin nominal sama persis dengan kesepakatan. Kedua nilai dilindungi trigger. |
| `reports.order_status_before_dispute`, `order_stage_version` | Snapshot tahap pesanan | Menyimpan tahap dan versi saat komplain diajukan untuk menelusuri penanganan dan pemulihan status pesanan. |

| `report_clarifications.due_at` | Atribut turunan tersimpan | FD24 berlaku karena `report_clarifications_due_at_check` menetapkan tenggat tepat 24 jam setelah `requested_at`. Tenggat tersimpan dapat dipakai langsung pada indeks penerima dan tenggat. |
| `orders.transaction_type` dan `reports.report_type` | Diskriminator sumber atau target | Nilai tipe mempermudah pemilahan proses. `orders_source_check` dan `reports_target_check` menjaga korespondensi antara tipe dan FK yang terisi. |

# BAB 5 — HASIL TABEL

PostgreSQL menyimpan 21 tabel bisnis dengan PK `id` pada setiap tabel. Tiga tabel operasional Laravel, yaitu `migrations`, `jobs`, dan `failed_jobs`, berada di luar inventaris bisnis. Tipe `BIGSERIAL` pada migrasi direalisasikan sebagai `BIGINT` dengan default `nextval(...)`. Kamus data menampilkan nama `CHECK` untuk setiap kolom yang dirujuk. Satu `CHECK` atau kunci komposit dapat muncul di beberapa baris karena berlaku bersama pada beberapa kolom. Ekspresi lengkap ada pada DDL Subbab 6.1. `UK` berarti keunikan penuh, `UK parsial` menyatakan keunikan pada predikat indeks, dan `UK ekspresi` menandai keunikan ekspresi. Kolom yang hanya menjadi target FK dicatat melalui relasi Bab 3.

[PLACEHOLDER GAMBAR 2: Daftar 21 Tabel Bisnis pada Database gigkampus di pgAdmin]

*Gambar 2. Daftar tabel bisnis GigKampus pada pgAdmin.*

## 5.1 Tabel `admins`

Menyimpan akun pengelola untuk verifikasi identitas dan moderasi.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('admins_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `name` | `VARCHAR(100)` | — | `NOT NULL` · CHECK `admins_name_check` | Nama yang ditampilkan. |
| 3 | `email` | `VARCHAR(254)` | UK `(email)` | `NOT NULL` · CHECK `admins_email_check` | Alamat email akun. |
| 4 | `password_hash` | `VARCHAR(255)` | — | `NOT NULL` · CHECK `admins_password_hash_check` | Hash kata sandi Argon2id. |
| 5 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 6 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.2 Tabel `users`

Menyimpan akun mahasiswa. Buyer dan Seller merupakan peran kontekstual pada akun yang sama.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('users_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `name` | `VARCHAR(100)` | — | `NOT NULL` · CHECK `users_name_check` | Nama yang ditampilkan. |
| 3 | `email` | `VARCHAR(254)` | UK `(email)` | `NOT NULL` · CHECK `users_email_check` | Alamat email akun. |
| 4 | `password_hash` | `VARCHAR(255)` | — | `NOT NULL` · CHECK `users_password_hash_check` | Hash kata sandi Argon2id. |
| 5 | `phone_number` | `VARCHAR(16)` | — | `NOT NULL` · CHECK `users_phone_number_check` | Nomor telepon dengan awalan +. |
| 6 | `nim` | `VARCHAR(20)` | UK `(nim)` | `NULL` · CHECK `users_nim_check`, `users_verification_check` | NIM final yang terverifikasi, bila tersedia. |
| 7 | `avatar_path` | `TEXT` | — | `NULL` · CHECK `users_avatar_path_check` | Path foto profil. |
| 8 | `bio` | `VARCHAR(500)` | — | `NULL` · CHECK `users_bio_check` | Deskripsi singkat profil. |
| 9 | `is_verified` | `BOOLEAN` | — | `NOT NULL` · `DEFAULT false` · CHECK `users_verification_check` | Penanda akun telah diverifikasi. |
| 10 | `is_suspended` | `BOOLEAN` | — | `NOT NULL` · `DEFAULT false` | Penanda akun ditangguhkan. |
| 11 | `bank_id` | `BIGINT` | FK `(bank_id) → banks(id)` | `NULL` · CHECK `users_bank_fields_check` | Bank pada rekening penerima. |
| 12 | `bank_account_number` | `VARCHAR(50)` | — | `NULL` · CHECK `users_bank_fields_check` | Nomor rekening penerimaan. |
| 13 | `bank_account_holder_name` | `VARCHAR(100)` | — | `NULL` · CHECK `users_bank_fields_check` | Nama pemilik rekening penerimaan. |
| 14 | `qris_image_path` | `TEXT` | — | `NULL` · CHECK `users_qris_fields_check` | Path gambar QRIS. |
| 15 | `qris_holder_name` | `VARCHAR(100)` | — | `NULL` · CHECK `users_qris_fields_check` | Nama penerima QRIS. |
| 16 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 17 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.3 Tabel `categories`

Menyimpan kategori yang digunakan bersama oleh Gig dan Permintaan Jasa.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('categories_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `name` | `VARCHAR(100)` | UK ekspresi `categories_name_unique` | `NOT NULL` · CHECK `categories_name_check` | Nama yang ditampilkan. |
| 3 | `is_active` | `BOOLEAN` | — | `NOT NULL` · `DEFAULT true` | Penanda kategori tersedia. |

## 5.4 Tabel `banks`

Menyimpan referensi nama bank yang dapat dipilih pada profil pembayaran Seller.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('banks_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `name` | `VARCHAR(100)` | UK ekspresi `banks_name_unique` | `NOT NULL` · CHECK `banks_name_check` | Nama yang ditampilkan. |

## 5.5 Tabel `gigs`

Menyimpan katalog jasa Seller dengan harga dasar, durasi, dan kuota revisi.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('gigs_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `seller_id` | `BIGINT` | FK `(seller_id) → users(id)` | `NOT NULL` | Akun mahasiswa sebagai penyedia jasa. |
| 3 | `category_id` | `BIGINT` | FK `(category_id) → categories(id)` | `NOT NULL` | Kategori yang dipilih untuk katalog atau permintaan. |
| 4 | `title` | `VARCHAR(150)` | — | `NOT NULL` · CHECK `gigs_title_check` | Judul entri. |
| 5 | `description` | `TEXT` | — | `NOT NULL` · CHECK `gigs_description_check` | Uraian entri. |
| 6 | `base_price` | `NUMERIC(12,0)` | — | `NOT NULL` · CHECK `gigs_base_price_check` | Harga dasar jasa dalam rupiah. |
| 7 | `delivery_days` | `SMALLINT` | — | `NOT NULL` · CHECK `gigs_delivery_days_check` | Durasi pengerjaan dalam hari. |
| 8 | `max_revisions` | `SMALLINT` | — | `NOT NULL` · CHECK `gigs_max_revisions_check` | Kuota revisi. |
| 9 | `portfolio_path` | `TEXT` | — | `NULL` · CHECK `gigs_portfolio_path_check` | Path portofolio Gig. |
| 10 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'active'` · CHECK `gigs_status_check` | Status proses pada entitas ini. |
| 11 | `version` | `INTEGER` | — | `NOT NULL` · `DEFAULT 1` · CHECK `gigs_version_check` | Versi untuk pengendalian perubahan. |
| 12 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 13 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.6 Tabel `service_requests`

Menyimpan permintaan khusus Buyer dengan rentang anggaran dan tanggal tenggat.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('service_requests_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `buyer_id` | `BIGINT` | FK `(buyer_id) → users(id)` | `NOT NULL` | Akun mahasiswa sebagai pemesan jasa. |
| 3 | `category_id` | `BIGINT` | FK `(category_id) → categories(id)` | `NOT NULL` | Kategori yang dipilih untuk katalog atau permintaan. |
| 4 | `title` | `VARCHAR(150)` | — | `NOT NULL` · CHECK `service_requests_title_check` | Judul entri. |
| 5 | `description` | `TEXT` | — | `NOT NULL` · CHECK `service_requests_description_check` | Uraian entri. |
| 6 | `budget_min` | `NUMERIC(12,0)` | — | `NOT NULL` · CHECK `service_requests_budgets_check` | Batas bawah anggaran dalam rupiah. |
| 7 | `budget_max` | `NUMERIC(12,0)` | — | `NOT NULL` · CHECK `service_requests_budgets_check` | Batas atas anggaran dalam rupiah. |
| 8 | `deadline_date` | `DATE` | — | `NOT NULL` | Tanggal batas pengerjaan yang diminta. |
| 9 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'open'` · CHECK `service_requests_status_check` | Status proses pada entitas ini. |
| 10 | `is_hidden` | `BOOLEAN` | — | `NOT NULL` · `DEFAULT false` | Penanda entri disembunyikan oleh moderasi. |
| 11 | `version` | `INTEGER` | — | `NOT NULL` · `DEFAULT 1` · CHECK `service_requests_version_check` | Versi untuk pengendalian perubahan. |
| 12 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 13 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.7 Tabel `price_offers`

Menyimpan penawaran privat Seller kepada Buyer pada satu Permintaan Jasa.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('price_offers_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `service_request_id` | `BIGINT` | UK `(service_request_id, seller_id)` · FK `(service_request_id) → service_requests(id)` · UK parsial `price_offers_accepted_request_unique` | `NOT NULL` | Permintaan Jasa yang terkait. |
| 3 | `seller_id` | `BIGINT` | UK `(service_request_id, seller_id)` · FK `(seller_id) → users(id)` | `NOT NULL` | Akun mahasiswa sebagai penyedia jasa. |
| 4 | `offered_price` | `NUMERIC(12,0)` | — | `NOT NULL` · CHECK `price_offers_offered_price_check` | Nominal penawaran dalam rupiah. |
| 5 | `max_revisions` | `SMALLINT` | — | `NOT NULL` · CHECK `price_offers_max_revisions_check` | Kuota revisi. |
| 6 | `proposal_note` | `TEXT` | — | `NOT NULL` · CHECK `price_offers_proposal_note_check` | Usulan lingkup atau cara pengerjaan. |
| 7 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'pending'` · CHECK `price_offers_status_check`, `price_offers_status_reason_check` | Status proses pada entitas ini. |
| 8 | `status_reason` | `VARCHAR(255)` | — | `NULL` · CHECK `price_offers_status_reason_check` | Alasan perubahan status penawaran. |
| 9 | `version` | `INTEGER` | — | `NOT NULL` · `DEFAULT 1` · CHECK `price_offers_version_check` | Versi untuk pengendalian perubahan. |
| 10 | `offered_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu penawaran dibuat. |
| 11 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.8 Tabel `orders`

Menyimpan transaksi dari Direct Gig atau penawaran Custom Request, termasuk snapshot kesepakatan dan status pembatalan.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | UK `(id, total_price)` · PK | `NOT NULL` · `DEFAULT nextval('orders_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `creation_key` | `UUID` | UK `(creation_key)` | `NOT NULL` | Token UUID idempotensi pembentukan pesanan. |
| 3 | `buyer_id` | `BIGINT` | FK `(buyer_id) → users(id)` | `NOT NULL` · CHECK `orders_cancellation_request_check`, `orders_participants_check` | Akun mahasiswa sebagai pemesan jasa. |
| 4 | `seller_id` | `BIGINT` | FK `(seller_id) → users(id)` | `NOT NULL` · CHECK `orders_cancellation_request_check`, `orders_participants_check` | Akun mahasiswa sebagai penyedia jasa. |
| 5 | `transaction_type` | `VARCHAR(16)` | — | `NOT NULL` · CHECK `orders_buyer_brief_check`, `orders_delivery_snapshot_check`, `orders_seller_proposal_snapshot_check`, `orders_source_check`, `orders_transaction_type_check` | Jalur transaksi Direct Gig atau Custom Request. |
| 6 | `gig_id` | `BIGINT` | FK `(gig_id) → gigs(id)` | `NULL` · CHECK `orders_source_check` | Wajib khusus Direct Gig. |
| 7 | `price_offer_id` | `BIGINT` | FK `(price_offer_id) → price_offers(id)` · UK `(price_offer_id)` | `NULL` · CHECK `orders_source_check` | Wajib khusus Custom Request dan unik bila terisi. |
| 8 | `title_snapshot` | `VARCHAR(150)` | — | `NOT NULL` · CHECK `orders_title_snapshot_check` | Judul saat kesepakatan dicatat. |
| 9 | `scope_description_snapshot` | `TEXT` | — | `NOT NULL` · CHECK `orders_scope_description_snapshot_check` | Lingkup pekerjaan yang disepakati. |
| 10 | `buyer_brief` | `TEXT` | — | `NULL` · CHECK `orders_buyer_brief_check` | Arahan pengerjaan dari Buyer pada Direct Gig. |
| 11 | `seller_proposal_snapshot` | `TEXT` | — | `NULL` · CHECK `orders_seller_proposal_snapshot_check` | Salinan proposal Seller pada Custom Request. |
| 12 | `category_name_snapshot` | `VARCHAR(100)` | — | `NOT NULL` · CHECK `orders_category_name_snapshot_check` | Nama kategori saat pesanan dibuat. |
| 13 | `total_price` | `NUMERIC(12,0)` | UK `(id, total_price)` | `NOT NULL` · CHECK `orders_total_price_check` | Nominal yang disepakati dalam rupiah. |
| 14 | `max_revisions_snapshot` | `SMALLINT` | — | `NOT NULL` · CHECK `orders_max_revisions_snapshot_check` | Kuota revisi yang disepakati. |
| 15 | `delivery_days_snapshot` | `SMALLINT` | — | `NULL` · CHECK `orders_delivery_snapshot_check` | Salinan durasi Direct Gig. |
| 16 | `delivery_deadline_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `orders_delivery_snapshot_check` | Tenggat pengiriman hasil. |
| 17 | `status` | `VARCHAR(32)` | — | `NOT NULL` · `DEFAULT 'awaiting_payment'` · CHECK `orders_status_check` | Status proses pada entitas ini. |
| 18 | `stage_version` | `INTEGER` | — | `NOT NULL` · `DEFAULT 1` · CHECK `orders_stage_version_check` | Versi tahap pesanan. |
| 19 | `bank_name_snapshot` | `VARCHAR(100)` | — | `NULL` · CHECK `orders_bank_snapshot_check`, `orders_payment_destination_check` | Nama bank tujuan saat pesanan dibuat. |
| 20 | `bank_account_number_snapshot` | `VARCHAR(50)` | — | `NULL` · CHECK `orders_bank_snapshot_check` | Nomor rekening tujuan saat pesanan dibuat. |
| 21 | `bank_account_holder_name_snapshot` | `VARCHAR(100)` | — | `NULL` · CHECK `orders_bank_snapshot_check` | Nama pemilik rekening tujuan saat pesanan dibuat. |
| 22 | `qris_image_path_snapshot` | `TEXT` | — | `NULL` · CHECK `orders_payment_destination_check`, `orders_qris_snapshot_check` | Path QRIS tujuan saat pesanan dibuat. |
| 23 | `qris_holder_name_snapshot` | `VARCHAR(100)` | — | `NULL` · CHECK `orders_qris_snapshot_check` | Nama penerima QRIS saat pesanan dibuat. |
| 24 | `cancellation_status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'none'` · CHECK `orders_cancellation_closed_check`, `orders_cancellation_request_check`, `orders_cancellation_response_check`, `orders_cancellation_status_check` | Status permintaan pembatalan. |
| 25 | `cancellation_requested_by_id` | `BIGINT` | FK `(cancellation_requested_by_id) → users(id)` | `NULL` · CHECK `orders_cancellation_request_check` | Akun Buyer atau Seller yang meminta pembatalan. |
| 26 | `cancellation_reason` | `TEXT` | — | `NULL` · CHECK `orders_cancellation_request_check` | Alasan pengajuan pembatalan. |
| 27 | `cancellation_requested_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `orders_cancellation_request_check` | Waktu pembatalan diminta. |
| 28 | `cancellation_version` | `INTEGER` | — | `NOT NULL` · `DEFAULT 0` · CHECK `orders_cancellation_request_check` | Versi pengajuan pembatalan. |
| 29 | `cancellation_response_reason` | `TEXT` | — | `NULL` · CHECK `orders_cancellation_response_check` | Alasan tanggapan atas pembatalan. |
| 30 | `cancellation_closed_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `orders_cancellation_closed_check` | Waktu penutupan pengajuan pembatalan. |
| 31 | `order_date` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembentukan pesanan. |
| 32 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.9 Tabel `payments`

Menyimpan pembayaran utama per pesanan, verifikasi pembayaran, dan status pengembalian dana.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK · FK `(verified_proof_id, id) → payment_proofs(id, payment_id)` | `NOT NULL` · `DEFAULT nextval('payments_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `order_id` | `BIGINT` | FK `(order_id, amount) → orders(id, total_price)` · UK `(order_id)` | `NOT NULL` | Satu pembayaran per pesanan dengan nominal yang sama dengan total pesanan. |
| 3 | `amount` | `NUMERIC(12,0)` | FK `(order_id, amount) → orders(id, total_price)` | `NOT NULL` · CHECK `payments_amount_check` | Nominal pembayaran dalam rupiah, terikat pada total harga pesanan. |
| 4 | `payment_method` | `VARCHAR(16)` | — | `NOT NULL` · CHECK `payments_method_check` | Cara pembayaran yang dipilih. |
| 5 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'pending'` · CHECK `payments_refund_request_check`, `payments_status_check`, `payments_verification_check` | Status proses pada entitas ini. |
| 6 | `verified_proof_id` | `BIGINT` | FK `(verified_proof_id, id) → payment_proofs(id, payment_id)` | `NULL` · CHECK `payments_verification_check` | Bukti yang dipilih wajib merupakan bukti dari pembayaran yang sama. |
| 7 | `verified_by_user_id` | `BIGINT` | FK `(verified_by_user_id) → users(id)` | `NULL` · CHECK `payments_verification_check` | Verifikator dari akun mahasiswa. |
| 8 | `verified_by_admin_id` | `BIGINT` | FK `(verified_by_admin_id) → admins(id)` | `NULL` · CHECK `payments_verification_check` | Verifikator dari akun Admin. |
| 9 | `verified_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `payments_verification_check` | Waktu verifikasi pembayaran. |
| 10 | `refund_status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'none'` · CHECK `payments_refund_confirmation_check`, `payments_refund_request_check`, `payments_refund_status_check` | Status kewajiban pengembalian dana. |
| 11 | `refund_requested_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `payments_refund_request_check` | Waktu permintaan pengembalian dana. |
| 12 | `refund_confirmed_by_user_id` | `BIGINT` | FK `(refund_confirmed_by_user_id) → users(id)` | `NULL` · CHECK `payments_refund_confirmation_check` | Pengonfirmasi dana kembali dari akun mahasiswa. |
| 13 | `refund_confirmed_by_admin_id` | `BIGINT` | FK `(refund_confirmed_by_admin_id) → admins(id)` | `NULL` · CHECK `payments_refund_confirmation_check` | Pengonfirmasi dana kembali dari akun Admin. |
| 14 | `refund_confirmed_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `payments_refund_confirmation_check` | Waktu pengembalian dana dikonfirmasi. |
| 15 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 16 | `updated_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pembaruan baris. |

## 5.10 Tabel `payment_proofs`

Menyimpan setiap percobaan unggah bukti dan keputusan pemeriksaan Seller.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | UK `(id, payment_id)` · PK | `NOT NULL` · `DEFAULT nextval('payment_proofs_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `payment_id` | `BIGINT` | UK `(id, payment_id)` · UK `(payment_id, attempt_no)` · FK `(payment_id) → payments(id)` · UK parsial `payment_proofs_pending_payment_unique` | `NOT NULL` | Pembayaran yang menerima percobaan unggah. |
| 3 | `attempt_no` | `INTEGER` | UK `(payment_id, attempt_no)` | `NOT NULL` · CHECK `payment_proofs_attempt_check` | Nomor unggahan di dalam satu pembayaran. |
| 4 | `file_path` | `TEXT` | — | `NOT NULL` · CHECK `payment_proofs_file_check` | Path lampiran pada penyimpanan berkas. |
| 5 | `original_filename` | `VARCHAR(255)` | — | `NOT NULL` · CHECK `payment_proofs_file_check` | Nama asli berkas yang diunggah. |
| 6 | `mime_type` | `VARCHAR(100)` | — | `NOT NULL` · CHECK `payment_proofs_file_check` | Tipe MIME berkas. |
| 7 | `file_size` | `INTEGER` | — | `NOT NULL` · CHECK `payment_proofs_file_check` | Ukuran berkas dalam byte. |
| 8 | `seller_review_status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'pending'` · CHECK `payment_proofs_rejection_check`, `payment_proofs_review_check`, `payment_proofs_status_check` | Status pemeriksaan bukti oleh Seller. |
| 9 | `reviewed_by_seller_id` | `BIGINT` | FK `(reviewed_by_seller_id) → users(id)` | `NULL` · CHECK `payment_proofs_review_check` | Seller pemeriksa bukti unggahan. |
| 10 | `rejection_reason` | `TEXT` | — | `NULL` · CHECK `payment_proofs_rejection_check` | Alasan penolakan bukti. |
| 11 | `submitted_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pengajuan atau pengiriman. |
| 12 | `reviewed_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `payment_proofs_review_check` | Waktu pemeriksaan. |

## 5.11 Tabel `revisions`

Menyimpan permintaan revisi bernomor per pesanan dan status penyelesaiannya.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | UK `(id, order_id)` · PK | `NOT NULL` · `DEFAULT nextval('revisions_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `order_id` | `BIGINT` | UK `(id, order_id)` · FK `(order_id) → orders(id)` · UK `(order_id, revision_no)` · UK parsial `revisions_active_order_unique` | `NOT NULL` | Pesanan induk permintaan revisi. |
| 3 | `revision_no` | `SMALLINT` | UK `(order_id, revision_no)` | `NOT NULL` · CHECK `revisions_number_check` | Nomor revisi di dalam satu pesanan. |
| 4 | `revision_note` | `TEXT` | — | `NOT NULL` · CHECK `revisions_note_check` | Rincian perbaikan yang diminta Buyer. |
| 5 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'requested'` · CHECK `revisions_completion_check`, `revisions_status_check` | Status proses pada entitas ini. |
| 6 | `requested_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu permintaan diajukan. |
| 7 | `completed_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `revisions_completion_check` | Waktu revisi selesai. |

## 5.12 Tabel `order_deliveries`

Menyimpan hasil pertama dan kiriman hasil per revisi dalam bentuk berkas atau tautan.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('order_deliveries_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `order_id` | `BIGINT` | FK `(order_id) → orders(id)` · FK `(revision_id, order_id) → revisions(id, order_id)` · UK parsial `order_deliveries_first_order_unique` | `NOT NULL` | Pesanan induk hasil awal atau hasil revisi. |
| 3 | `revision_id` | `BIGINT` | UK `(revision_id)` · FK `(revision_id, order_id) → revisions(id, order_id)` | `NULL` | FK komposit menjamin revisi berasal dari pesanan yang sama. |
| 4 | `file_path` | `TEXT` | — | `NULL` · CHECK `order_deliveries_file_check`, `order_deliveries_result_check` | Path lampiran pada penyimpanan berkas. |
| 5 | `original_filename` | `VARCHAR(255)` | — | `NULL` · CHECK `order_deliveries_file_check` | Nama asli berkas yang diunggah. |
| 6 | `mime_type` | `VARCHAR(100)` | — | `NULL` · CHECK `order_deliveries_file_check` | Tipe MIME berkas. |
| 7 | `file_size` | `INTEGER` | — | `NULL` · CHECK `order_deliveries_file_check` | Ukuran berkas dalam byte. |
| 8 | `result_url` | `VARCHAR(2048)` | — | `NULL` · CHECK `order_deliveries_result_check`, `order_deliveries_url_check` | Tautan HTTPS ke hasil pengerjaan. |
| 9 | `delivery_note` | `TEXT` | — | `NULL` · CHECK `order_deliveries_note_check` | Catatan yang menyertai kiriman hasil. |
| 10 | `submitted_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pengajuan atau pengiriman. |

## 5.13 Tabel `reviews`

Menyimpan penilaian Buyer atas pesanan dan metadata moderasi ulasan.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('reviews_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `order_id` | `BIGINT` | FK `(order_id) → orders(id)` · UK `(order_id)` | `NOT NULL` | Satu ulasan maksimum per pesanan. |
| 3 | `reviewer_id` | `BIGINT` | FK `(reviewer_id) → users(id)` | `NOT NULL` | Akun mahasiswa pengulas. |
| 4 | `seller_id` | `BIGINT` | FK `(seller_id) → users(id)` | `NOT NULL` | Akun mahasiswa sebagai penyedia jasa. |
| 5 | `rating` | `SMALLINT` | — | `NOT NULL` · CHECK `reviews_rating_check` | Skor yang diberikan Buyer. |
| 6 | `comment` | `TEXT` | — | `NULL` · CHECK `reviews_comment_check` | Komentar ulasan Buyer. |
| 7 | `is_hidden` | `BOOLEAN` | — | `NOT NULL` · `DEFAULT false` · CHECK `reviews_hide_check` | Penanda entri disembunyikan oleh moderasi. |
| 8 | `hidden_by_admin_id` | `BIGINT` | FK `(hidden_by_admin_id) → admins(id)` | `NULL` · CHECK `reviews_hide_check` | Admin yang menyembunyikan ulasan. |
| 9 | `hide_reason` | `TEXT` | — | `NULL` · CHECK `reviews_hide_check` | Alasan penyembunyian ulasan. |
| 10 | `hidden_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `reviews_hide_check` | Waktu ulasan disembunyikan. |
| 11 | `review_date` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu ulasan diberikan. |

## 5.14 Tabel `chat_rooms`

Menyimpan ruang privat Buyer dan Seller dari Gig atau penawaran privat. Ruang dapat terhubung ke pesanan.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('chat_rooms_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `buyer_id` | `BIGINT` | FK `(buyer_id) → users(id)` · UK parsial `chat_rooms_active_gig_unique` · UK parsial `chat_rooms_active_offer_unique` | `NOT NULL` · CHECK `chat_rooms_participants_check` | Akun mahasiswa sebagai pemesan jasa. |
| 3 | `seller_id` | `BIGINT` | FK `(seller_id) → users(id)` · UK parsial `chat_rooms_active_gig_unique` · UK parsial `chat_rooms_active_offer_unique` | `NOT NULL` · CHECK `chat_rooms_participants_check` | Akun mahasiswa sebagai penyedia jasa. |
| 4 | `gig_id` | `BIGINT` | FK `(gig_id) → gigs(id)` · UK parsial `chat_rooms_active_gig_unique` | `NULL` · CHECK `chat_rooms_source_check` | Sumber ketika ruang berasal dari Gig. |
| 5 | `price_offer_id` | `BIGINT` | FK `(price_offer_id) → price_offers(id)` · UK parsial `chat_rooms_active_offer_unique` | `NULL` · CHECK `chat_rooms_source_check` | Sumber ketika ruang berasal dari penawaran. |
| 6 | `order_id` | `BIGINT` | FK `(order_id) → orders(id)` · UK `(order_id)` | `NULL` | Satu ruang maksimum per pesanan. |
| 7 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'active'` · CHECK `chat_rooms_archive_check`, `chat_rooms_status_check` | Status proses pada entitas ini. |
| 8 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 9 | `archived_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `chat_rooms_archive_check` | Waktu ruang diarsipkan. |

## 5.15 Tabel `chat_messages`

Menyimpan pesan, lampiran atau tautan, serta waktu baca di ruang chat.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('chat_messages_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `chat_room_id` | `BIGINT` | FK `(chat_room_id) → chat_rooms(id)` · UK `(chat_room_id, client_message_key)` | `NOT NULL` | Ruang chat yang terkait. |
| 3 | `sender_id` | `BIGINT` | FK `(sender_id) → users(id)` | `NOT NULL` | Akun mahasiswa pengirim pesan. |
| 4 | `client_message_key` | `UUID` | UK `(chat_room_id, client_message_key)` | `NOT NULL` | Token UUID idempotensi pesan dari klien. |
| 5 | `message_type` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'regular'` · CHECK `chat_messages_refund_proof_check`, `chat_messages_type_check` | Jenis pesan dalam ruang chat. |
| 6 | `message_body` | `TEXT` | — | `NULL` · CHECK `chat_messages_body_check`, `chat_messages_content_check` | Isi teks pesan. |
| 7 | `file_path` | `TEXT` | — | `NULL` · CHECK `chat_messages_content_check`, `chat_messages_file_check`, `chat_messages_refund_proof_check` | Path lampiran pada penyimpanan berkas. |
| 8 | `original_filename` | `VARCHAR(255)` | — | `NULL` · CHECK `chat_messages_file_check` | Nama asli berkas yang diunggah. |
| 9 | `mime_type` | `VARCHAR(100)` | — | `NULL` · CHECK `chat_messages_file_check`, `chat_messages_refund_proof_check` | Tipe MIME berkas. |
| 10 | `file_size` | `INTEGER` | — | `NULL` · CHECK `chat_messages_file_check`, `chat_messages_refund_proof_check` | Ukuran berkas dalam byte. |
| 11 | `link_url` | `VARCHAR(2048)` | — | `NULL` · CHECK `chat_messages_content_check`, `chat_messages_url_check` | Tautan yang menyertai pesan. |
| 12 | `sent_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pesan dikirim. |
| 13 | `read_at` | `TIMESTAMPTZ` | — | `NULL` | Waktu ditandai sudah dibaca. |

## 5.16 Tabel `notifications`

Menyimpan notifikasi untuk mahasiswa atau pengelola dengan referensi peristiwa opsional.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('notifications_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `user_id` | `BIGINT` | FK `(user_id) → users(id)` | `NULL` · CHECK `notifications_recipient_check` | Akun mahasiswa penerima notifikasi. |
| 3 | `admin_id` | `BIGINT` | FK `(admin_id) → admins(id)` | `NULL` · CHECK `notifications_recipient_check` | Akun Admin penerima notifikasi. |
| 4 | `type` | `VARCHAR(64)` | — | `NOT NULL` · CHECK `notifications_type_check` | Jenis peristiwa notifikasi. |
| 5 | `title` | `VARCHAR(150)` | — | `NOT NULL` · CHECK `notifications_title_check` | Judul entri. |
| 6 | `body` | `TEXT` | — | `NOT NULL` · CHECK `notifications_body_check` | Isi notifikasi. |
| 7 | `order_id` | `BIGINT` | FK `(order_id) → orders(id)` | `NULL` | Pesanan yang terkait. |
| 8 | `report_id` | `BIGINT` | FK `(report_id) → reports(id)` | `NULL` | Laporan yang terkait. |
| 9 | `data` | `JSONB` | — | `NOT NULL` · `DEFAULT '{}'::jsonb` · CHECK `notifications_data_check` | Payload tambahan notifikasi dalam JSONB. |
| 10 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 11 | `read_at` | `TIMESTAMPTZ` | — | `NULL` | Waktu ditandai sudah dibaca. |

## 5.17 Tabel `reports`

Menyimpan laporan moderasi atau komplain pesanan, bukti, penangan, dan putusan.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('reports_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `reporter_id` | `BIGINT` | FK `(reporter_id) → users(id)` · UK parsial `reports_pending_gig_unique` · UK parsial `reports_pending_request_unique` · UK parsial `reports_pending_review_unique` · UK parsial `reports_pending_room_unique` | `NOT NULL` | Akun mahasiswa yang membuat laporan. |
| 3 | `report_type` | `VARCHAR(32)` | — | `NOT NULL` · CHECK `reports_order_snapshot_check`, `reports_target_check`, `reports_type_check` | Tipe laporan yang menentukan target. |
| 4 | `gig_id` | `BIGINT` | FK `(gig_id) → gigs(id)` · UK parsial `reports_pending_gig_unique` | `NULL` · CHECK `reports_target_check` | Gig yang terkait. |
| 5 | `service_request_id` | `BIGINT` | FK `(service_request_id) → service_requests(id)` · UK parsial `reports_pending_request_unique` | `NULL` · CHECK `reports_target_check` | Permintaan Jasa yang terkait. |
| 6 | `review_id` | `BIGINT` | FK `(review_id) → reviews(id)` · UK parsial `reports_pending_review_unique` | `NULL` · CHECK `reports_target_check` | Ulasan yang dilaporkan. |
| 7 | `chat_room_id` | `BIGINT` | FK `(chat_room_id) → chat_rooms(id)` · UK parsial `reports_pending_room_unique` | `NULL` · CHECK `reports_target_check` | Ruang chat yang terkait. |
| 8 | `order_id` | `BIGINT` | FK `(order_id) → orders(id)` · UK parsial `reports_pending_order_unique` | `NULL` · CHECK `reports_target_check` | Pesanan yang terkait. |
| 9 | `category` | `VARCHAR(32)` | — | `NOT NULL` · CHECK `reports_category_check` | Kategori alasan pelaporan. |
| 10 | `description` | `TEXT` | — | `NOT NULL` · CHECK `reports_description_check` | Uraian entri. |
| 11 | `file_path` | `TEXT` | — | `NULL` · CHECK `reports_evidence_check`, `reports_file_check` | Path lampiran pada penyimpanan berkas. |
| 12 | `original_filename` | `VARCHAR(255)` | — | `NULL` · CHECK `reports_file_check` | Nama asli berkas yang diunggah. |
| 13 | `mime_type` | `VARCHAR(100)` | — | `NULL` · CHECK `reports_file_check` | Tipe MIME berkas. |
| 14 | `file_size` | `INTEGER` | — | `NULL` · CHECK `reports_file_check` | Ukuran berkas dalam byte. |
| 15 | `evidence_url` | `VARCHAR(2048)` | — | `NULL` · CHECK `reports_evidence_check`, `reports_url_check` | Tautan HTTPS ke bukti pendukung. |
| 16 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'pending'` · CHECK `reports_decision_check`, `reports_status_check` | Status proses pada entitas ini. |
| 17 | `handled_by_admin_id` | `BIGINT` | FK `(handled_by_admin_id) → admins(id)` | `NULL` · CHECK `reports_decision_check` | Admin penangan laporan. |
| 18 | `order_status_before_dispute` | `VARCHAR(32)` | — | `NULL` · CHECK `reports_order_snapshot_check`, `reports_previous_order_status_check` | Snapshot status pesanan sebelum komplain. |
| 19 | `order_stage_version` | `INTEGER` | — | `NULL` · CHECK `reports_order_snapshot_check` | Snapshot versi tahap pesanan saat komplain. |
| 20 | `decision_code` | `VARCHAR(64)` | — | `NULL` · CHECK `reports_decision_check` | Kode putusan penanganan laporan. |
| 21 | `decision_note` | `TEXT` | — | `NULL` · CHECK `reports_decision_check` | Catatan putusan laporan. |
| 22 | `created_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pencatatan awal. |
| 23 | `decided_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `reports_decision_check` | Waktu putusan dicatat. |

## 5.18 Tabel `report_clarifications`

Menyimpan pertanyaan Admin kepada mahasiswa pada satu laporan dengan tenggat 24 jam.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('report_clarifications_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `report_id` | `BIGINT` | FK `(report_id) → reports(id)` | `NOT NULL` | Laporan yang memerlukan pertanyaan klarifikasi. |
| 3 | `requested_by_admin_id` | `BIGINT` | FK `(requested_by_admin_id) → admins(id)` | `NOT NULL` | Admin yang mengajukan pertanyaan klarifikasi. |
| 4 | `recipient_user_id` | `BIGINT` | FK `(recipient_user_id) → users(id)` | `NOT NULL` | Mahasiswa penerima pertanyaan klarifikasi. |
| 5 | `question` | `TEXT` | — | `NOT NULL` · CHECK `report_clarifications_question_check` | Pertanyaan yang diajukan Admin. |
| 6 | `requested_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` · CHECK `report_clarifications_due_at_check` | Waktu permintaan diajukan. |
| 7 | `due_at` | `TIMESTAMPTZ` | — | `NOT NULL` · CHECK `report_clarifications_due_at_check` | Batas tanggapan, 24 jam setelah permintaan. |

## 5.19 Tabel `report_clarification_responses`

Menyimpan jawaban dan bukti susulan yang dikirim pada satu klarifikasi.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('report_clarification_responses_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `clarification_id` | `BIGINT` | FK `(clarification_id) → report_clarifications(id)` | `NOT NULL` | Pertanyaan klarifikasi yang dijawab. |
| 3 | `respondent_id` | `BIGINT` | FK `(respondent_id) → users(id)` | `NOT NULL` | Mahasiswa yang mengirim jawaban. |
| 4 | `response_text` | `TEXT` | — | `NULL` · CHECK `report_clarification_responses_content_check`, `report_clarification_responses_text_check` | Isi tanggapan klarifikasi. |
| 5 | `file_path` | `TEXT` | — | `NULL` · CHECK `report_clarification_responses_content_check`, `report_clarification_responses_file_check` | Path lampiran pada penyimpanan berkas. |
| 6 | `original_filename` | `VARCHAR(255)` | — | `NULL` · CHECK `report_clarification_responses_file_check` | Nama asli berkas yang diunggah. |
| 7 | `mime_type` | `VARCHAR(100)` | — | `NULL` · CHECK `report_clarification_responses_file_check` | Tipe MIME berkas. |
| 8 | `file_size` | `INTEGER` | — | `NULL` · CHECK `report_clarification_responses_file_check` | Ukuran berkas dalam byte. |
| 9 | `evidence_url` | `VARCHAR(2048)` | — | `NULL` · CHECK `report_clarification_responses_content_check`, `report_clarification_responses_url_check` | Tautan HTTPS ke bukti pendukung. |
| 10 | `submitted_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pengajuan atau pengiriman. |

## 5.20 Tabel `ktm_verification_requests`

Menyimpan riwayat pengajuan KTM, snapshot nama, hasil OCR, serta keputusan pemeriksaan.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('ktm_verification_requests_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `user_id` | `BIGINT` | FK `(user_id) → users(id)` · UK parsial `ktm_verification_requests_active_user_unique` · UK parsial `ktm_verification_requests_approved_user_unique` | `NOT NULL` | Mahasiswa pemilik pengajuan. |
| 3 | `name_snapshot` | `VARCHAR(100)` | — | `NOT NULL` · CHECK `ktm_verification_requests_name_check` | Nama mahasiswa pada saat pengajuan KTM. |
| 4 | `file_path` | `TEXT` | — | `NOT NULL` · CHECK `ktm_verification_requests_file_check` | Path lampiran pada penyimpanan berkas. |
| 5 | `original_filename` | `VARCHAR(255)` | — | `NOT NULL` · CHECK `ktm_verification_requests_file_check` | Nama asli berkas yang diunggah. |
| 6 | `mime_type` | `VARCHAR(100)` | — | `NOT NULL` · CHECK `ktm_verification_requests_file_check` | Tipe MIME berkas. |
| 7 | `file_size` | `INTEGER` | — | `NOT NULL` · CHECK `ktm_verification_requests_file_check` | Ukuran berkas dalam byte. |
| 8 | `ocr_nim_candidate` | `VARCHAR(20)` | — | `NULL` · CHECK `ktm_verification_requests_nim_check`, `ktm_verification_requests_ocr_check` | Kandidat NIM dari hasil OCR. |
| 9 | `status` | `VARCHAR(16)` | — | `NOT NULL` · `DEFAULT 'processing'` · CHECK `ktm_verification_requests_ocr_check`, `ktm_verification_requests_review_check`, `ktm_verification_requests_review_reason_check`, `ktm_verification_requests_status_check` | Status proses pada entitas ini. |
| 10 | `ocr_error` | `VARCHAR(1000)` | — | `NULL` · CHECK `ktm_verification_requests_ocr_check` | Pesan kegagalan proses OCR. |
| 11 | `reviewed_by_admin_id` | `BIGINT` | FK `(reviewed_by_admin_id) → admins(id)` | `NULL` · CHECK `ktm_verification_requests_review_check` | Admin pemeriksa hasil pengajuan KTM. |
| 12 | `review_reason` | `TEXT` | — | `NULL` · CHECK `ktm_verification_requests_review_check`, `ktm_verification_requests_review_reason_check` | Catatan keputusan pemeriksaan KTM. |
| 13 | `submitted_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu pengajuan atau pengiriman. |
| 14 | `ocr_finished_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `ktm_verification_requests_ocr_check` | Waktu OCR selesai. |
| 15 | `reviewed_at` | `TIMESTAMPTZ` | — | `NULL` · CHECK `ktm_verification_requests_review_check` | Waktu pemeriksaan. |

## 5.21 Tabel `audit_logs`

Menyimpan jejak audit peristiwa atas tindakan mahasiswa, Admin, atau sistem.

| No | Nama Kolom | Tipe Data | Key | Constraint | Keterangan |
| --- | --- | --- | --- | --- | --- |
| 1 | `id` | `BIGSERIAL (BIGINT)` | PK | `NOT NULL` · `DEFAULT nextval('audit_logs_id_seq'::regclass)` | Identitas baris yang dibangkitkan sequence. |
| 2 | `actor_type` | `VARCHAR(8)` | — | `NOT NULL` · CHECK `audit_logs_actor_check`, `audit_logs_actor_type_check` | Tipe aktor mahasiswa, Admin, atau sistem sesuai nilai CHECK. |
| 3 | `actor_user_id` | `BIGINT` | FK `(actor_user_id) → users(id)` | `NULL` · CHECK `audit_logs_actor_check` | Aktor dari akun mahasiswa. |
| 4 | `actor_admin_id` | `BIGINT` | FK `(actor_admin_id) → admins(id)` | `NULL` · CHECK `audit_logs_actor_check` | Aktor dari akun Admin. |
| 5 | `action` | `VARCHAR(64)` | — | `NOT NULL` · CHECK `audit_logs_action_check` | Jenis tindakan yang dicatat. |
| 6 | `entity_type` | `VARCHAR(64)` | — | `NOT NULL` · CHECK `audit_logs_entity_type_check` | Jenis objek logis yang menjadi objek audit. |
| 7 | `entity_id` | `BIGINT` | — | `NOT NULL` | ID objek logis audit. |
| 8 | `order_id` | `BIGINT` | FK `(order_id) → orders(id)` | `NULL` | Pesanan yang terkait. |
| 9 | `report_id` | `BIGINT` | FK `(report_id) → reports(id)` | `NULL` | Laporan yang terkait. |
| 10 | `before_data` | `JSONB` | — | `NULL` | Data sebelum tindakan dalam JSONB. |
| 11 | `after_data` | `JSONB` | — | `NULL` | Data sesudah tindakan dalam JSONB. |
| 12 | `reason` | `TEXT` | — | `NULL` · CHECK `audit_logs_reason_check` | Alasan yang menyertai tindakan. |
| 13 | `occurred_at` | `TIMESTAMPTZ` | — | `NOT NULL` · `DEFAULT CURRENT_TIMESTAMP` | Waktu peristiwa audit. |

# BAB 6 — SQL

## 6.1 DDL — Pembuatan Tabel

DDL memuat definisi dari migrasi bisnis `000003` hingga `000007`. Urutan mengikuti dependensi tabel. `payments` dan `payment_proofs` saling mereferensikan, sehingga `payments_verified_proof_fk` dipasang dengan `ALTER TABLE` setelah keduanya terbentuk. `gigkampus_valid_attachment` dibuat sebelum tabel pertama yang memanggilnya dalam `CHECK`. Seluruh indeks eksplisit migrasi disertakan, termasuk 13 indeks unik parsial. Indeks untuk PK dan `UNIQUE` yang dinyatakan dalam `CREATE TABLE` dibuat oleh PostgreSQL.

Jalankan blok Subbab 6.1 dan 6.2 secara berurutan bila merekonstruksi skema bisnis pada database uji kosong menggunakan `search_path` yang menunjuk ke `public`. Laravel menjalankan migrasinya sendiri pada instalasi aplikasi.

### a. Akun dan tabel referensi

```sql
CREATE TABLE banks (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,

    CONSTRAINT banks_name_check CHECK (
        name = btrim(name, E' \t\n\r') AND char_length(name) BETWEEN 2 AND 100
    )
);

CREATE UNIQUE INDEX banks_name_unique ON banks (lower(name));

CREATE TABLE categories (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    is_active BOOLEAN NOT NULL DEFAULT true,

    CONSTRAINT categories_name_check CHECK (
        name = btrim(name, E' \t\n\r') AND char_length(name) BETWEEN 2 AND 100
    )
);

CREATE UNIQUE INDEX categories_name_unique ON categories (lower(name));

CREATE TABLE admins (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT admins_name_check CHECK (char_length(btrim(name, E' \t\n\r')) BETWEEN 2 AND 100),
    CONSTRAINT admins_email_check CHECK (email ~ '^[^[:space:]@]+@[^[:space:]@]+$'),
    CONSTRAINT admins_password_hash_check CHECK (password_hash LIKE '$argon2id$%')
);

CREATE TABLE users (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone_number VARCHAR(16) NOT NULL,
    nim VARCHAR(20) UNIQUE,
    avatar_path TEXT,
    bio VARCHAR(500),
    is_verified BOOLEAN NOT NULL DEFAULT false,
    is_suspended BOOLEAN NOT NULL DEFAULT false,
    bank_id BIGINT REFERENCES banks (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    bank_account_number VARCHAR(50),
    bank_account_holder_name VARCHAR(100),
    qris_image_path TEXT,
    qris_holder_name VARCHAR(100),
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT users_name_check CHECK (char_length(btrim(name, E' \t\n\r')) BETWEEN 2 AND 100),
    CONSTRAINT users_email_check CHECK (email ~ '^[^[:space:]@]+@apps[.]ipb[.]ac[.]id$'),
    CONSTRAINT users_password_hash_check CHECK (password_hash LIKE '$argon2id$%'),
    CONSTRAINT users_phone_number_check CHECK (phone_number ~ '^[+][0-9]{10,15}$'),
    CONSTRAINT users_nim_check CHECK (nim ~ '^[A-Z0-9]{1,20}$'),
    CONSTRAINT users_verification_check CHECK (is_verified = (nim IS NOT NULL)),
    CONSTRAINT users_avatar_path_check CHECK (btrim(avatar_path, E' \t\n\r') <> ''),
    CONSTRAINT users_bio_check CHECK (btrim(bio, E' \t\n\r') <> ''),
    CONSTRAINT users_bank_fields_check CHECK (
        num_nonnulls(bank_id, bank_account_number, bank_account_holder_name) IN (0, 3)
        AND bank_account_number ~ '^[0-9]{1,50}$' IS NOT FALSE
        AND btrim(bank_account_holder_name, E' \t\n\r') <> '' IS NOT FALSE
    ),
    CONSTRAINT users_qris_fields_check CHECK (
        num_nonnulls(qris_image_path, qris_holder_name) IN (0, 2)
        AND btrim(qris_image_path, E' \t\n\r') <> '' IS NOT FALSE
        AND btrim(qris_holder_name, E' \t\n\r') <> '' IS NOT FALSE
    )
);

CREATE INDEX users_bank_id_index ON users (bank_id);
```

### b. Katalog, permintaan, penawaran, dan pesanan

```sql
CREATE TABLE gigs (
    id BIGSERIAL PRIMARY KEY,
    seller_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    category_id BIGINT NOT NULL REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    base_price NUMERIC(12,0) NOT NULL,
    delivery_days SMALLINT NOT NULL,
    max_revisions SMALLINT NOT NULL,
    portfolio_path TEXT,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    version INTEGER NOT NULL DEFAULT 1,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT gigs_title_check CHECK (char_length(btrim(title, E' \t\n\r')) BETWEEN 5 AND 150),
    CONSTRAINT gigs_description_check CHECK (char_length(btrim(description, E' \t\n\r')) BETWEEN 20 AND 5000),
    CONSTRAINT gigs_base_price_check CHECK (base_price BETWEEN 1 AND 100000000),
    CONSTRAINT gigs_delivery_days_check CHECK (delivery_days BETWEEN 1 AND 365),
    CONSTRAINT gigs_max_revisions_check CHECK (max_revisions BETWEEN 0 AND 20),
    CONSTRAINT gigs_portfolio_path_check CHECK (btrim(portfolio_path, E' \t\n\r') <> ''),
    CONSTRAINT gigs_status_check CHECK (status IN ('active', 'inactive', 'suspended')),
    CONSTRAINT gigs_version_check CHECK (version >= 1)
);

CREATE INDEX gigs_seller_id_index ON gigs (seller_id);
CREATE INDEX gigs_category_id_index ON gigs (category_id);
CREATE INDEX gigs_created_at_index ON gigs (created_at);

CREATE TABLE service_requests (
    id BIGSERIAL PRIMARY KEY,
    buyer_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    category_id BIGINT NOT NULL REFERENCES categories (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    budget_min NUMERIC(12,0) NOT NULL,
    budget_max NUMERIC(12,0) NOT NULL,
    deadline_date DATE NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'open',
    is_hidden BOOLEAN NOT NULL DEFAULT false,
    version INTEGER NOT NULL DEFAULT 1,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT service_requests_title_check CHECK (char_length(btrim(title, E' \t\n\r')) BETWEEN 5 AND 150),
    CONSTRAINT service_requests_description_check CHECK (
        char_length(btrim(description, E' \t\n\r')) BETWEEN 20 AND 5000
    ),
    CONSTRAINT service_requests_budgets_check CHECK (
        budget_min BETWEEN 0 AND 100000000
        AND budget_max BETWEEN 1 AND 100000000
        AND budget_min <= budget_max
    ),
    CONSTRAINT service_requests_status_check CHECK (status IN ('open', 'closed', 'ordered')),
    CONSTRAINT service_requests_version_check CHECK (version >= 1)
);

CREATE INDEX service_requests_buyer_id_index ON service_requests (buyer_id);
CREATE INDEX service_requests_category_id_index ON service_requests (category_id);
CREATE INDEX service_requests_deadline_date_index ON service_requests (deadline_date);
CREATE INDEX service_requests_created_at_index ON service_requests (created_at);

CREATE TABLE price_offers (
    id BIGSERIAL PRIMARY KEY,
    service_request_id BIGINT NOT NULL REFERENCES service_requests (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    seller_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    offered_price NUMERIC(12,0) NOT NULL,
    max_revisions SMALLINT NOT NULL,
    proposal_note TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    status_reason VARCHAR(255),
    version INTEGER NOT NULL DEFAULT 1,
    offered_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT price_offers_request_seller_unique UNIQUE (service_request_id, seller_id),
    CONSTRAINT price_offers_offered_price_check CHECK (offered_price BETWEEN 1 AND 100000000),
    CONSTRAINT price_offers_max_revisions_check CHECK (max_revisions BETWEEN 0 AND 20),
    CONSTRAINT price_offers_proposal_note_check CHECK (
        char_length(btrim(proposal_note, E' \t\n\r')) BETWEEN 20 AND 3000
    ),
    CONSTRAINT price_offers_status_check CHECK (status IN ('pending', 'accepted', 'rejected', 'withdrawn')),
    CONSTRAINT price_offers_status_reason_check CHECK (
        (status IN ('rejected', 'withdrawn') AND status_reason IS NOT NULL
            AND btrim(status_reason, E' \t\n\r') <> '')
        OR (status IN ('pending', 'accepted') AND status_reason IS NULL)
    ),
    CONSTRAINT price_offers_version_check CHECK (version >= 1)
);

CREATE UNIQUE INDEX price_offers_accepted_request_unique ON price_offers (service_request_id)
    WHERE status = 'accepted';
CREATE INDEX price_offers_seller_id_index ON price_offers (seller_id);

CREATE TABLE orders (
    id BIGSERIAL PRIMARY KEY,
    creation_key UUID NOT NULL UNIQUE,
    buyer_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    seller_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    transaction_type VARCHAR(16) NOT NULL,
    gig_id BIGINT REFERENCES gigs (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    price_offer_id BIGINT UNIQUE REFERENCES price_offers (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    title_snapshot VARCHAR(150) NOT NULL,
    scope_description_snapshot TEXT NOT NULL,
    buyer_brief TEXT,
    seller_proposal_snapshot TEXT,
    category_name_snapshot VARCHAR(100) NOT NULL,
    total_price NUMERIC(12,0) NOT NULL,
    max_revisions_snapshot SMALLINT NOT NULL,
    delivery_days_snapshot SMALLINT,
    delivery_deadline_at TIMESTAMPTZ,
    status VARCHAR(32) NOT NULL DEFAULT 'awaiting_payment',
    stage_version INTEGER NOT NULL DEFAULT 1,
    bank_name_snapshot VARCHAR(100),
    bank_account_number_snapshot VARCHAR(50),
    bank_account_holder_name_snapshot VARCHAR(100),
    qris_image_path_snapshot TEXT,
    qris_holder_name_snapshot VARCHAR(100),
    cancellation_status VARCHAR(16) NOT NULL DEFAULT 'none',
    cancellation_requested_by_id BIGINT REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    cancellation_reason TEXT,
    cancellation_requested_at TIMESTAMPTZ,
    cancellation_version INTEGER NOT NULL DEFAULT 0,
    cancellation_response_reason TEXT,
    cancellation_closed_at TIMESTAMPTZ,
    order_date TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT orders_id_total_price_unique UNIQUE (id, total_price),
    CONSTRAINT orders_participants_check CHECK (buyer_id <> seller_id),
    CONSTRAINT orders_transaction_type_check CHECK (transaction_type IN ('direct_gig', 'custom_request')),
    CONSTRAINT orders_source_check CHECK (
        (transaction_type = 'direct_gig' AND gig_id IS NOT NULL AND price_offer_id IS NULL)
        OR (transaction_type = 'custom_request' AND gig_id IS NULL AND price_offer_id IS NOT NULL)
    ),
    CONSTRAINT orders_buyer_brief_check CHECK (
        (transaction_type = 'direct_gig' AND buyer_brief IS NOT NULL
            AND buyer_brief = btrim(buyer_brief, E' \t\n\r')
            AND char_length(buyer_brief) BETWEEN 20 AND 5000)
        OR (transaction_type = 'custom_request' AND buyer_brief IS NULL)
    ),
    CONSTRAINT orders_title_snapshot_check CHECK (
        char_length(btrim(title_snapshot, E' \t\n\r')) BETWEEN 5 AND 150
    ),
    CONSTRAINT orders_scope_description_snapshot_check CHECK (
        char_length(btrim(scope_description_snapshot, E' \t\n\r')) BETWEEN 20 AND 5000
    ),
    CONSTRAINT orders_seller_proposal_snapshot_check CHECK (
        (transaction_type = 'direct_gig' AND seller_proposal_snapshot IS NULL)
        OR (transaction_type = 'custom_request' AND seller_proposal_snapshot IS NOT NULL
            AND char_length(btrim(seller_proposal_snapshot, E' \t\n\r')) BETWEEN 20 AND 3000)
    ),
    CONSTRAINT orders_category_name_snapshot_check CHECK (
        char_length(btrim(category_name_snapshot, E' \t\n\r')) BETWEEN 2 AND 100
    ),
    CONSTRAINT orders_total_price_check CHECK (total_price BETWEEN 1 AND 100000000),
    CONSTRAINT orders_max_revisions_snapshot_check CHECK (max_revisions_snapshot BETWEEN 0 AND 20),
    CONSTRAINT orders_delivery_snapshot_check CHECK (
        (transaction_type = 'direct_gig' AND delivery_days_snapshot IS NOT NULL
            AND delivery_days_snapshot BETWEEN 1 AND 365)
        OR (transaction_type = 'custom_request' AND delivery_days_snapshot IS NULL
            AND delivery_deadline_at IS NOT NULL)
    ),
    CONSTRAINT orders_status_check CHECK (status IN (
        'awaiting_payment', 'awaiting_validation', 'in_progress', 'delivered',
        'revision', 'completed', 'cancelled', 'disputed'
    )),
    CONSTRAINT orders_stage_version_check CHECK (stage_version >= 1),
    CONSTRAINT orders_bank_snapshot_check CHECK (
        num_nonnulls(bank_name_snapshot, bank_account_number_snapshot, bank_account_holder_name_snapshot) IN (0, 3)
        AND (char_length(btrim(bank_name_snapshot, E' \t\n\r')) BETWEEN 2 AND 100) IS NOT FALSE
        AND (bank_account_number_snapshot ~ '^[0-9]{1,50}$') IS NOT FALSE
        AND (btrim(bank_account_holder_name_snapshot, E' \t\n\r') <> '') IS NOT FALSE
    ),
    CONSTRAINT orders_qris_snapshot_check CHECK (
        num_nonnulls(qris_image_path_snapshot, qris_holder_name_snapshot) IN (0, 2)
        AND (btrim(qris_image_path_snapshot, E' \t\n\r') <> '') IS NOT FALSE
        AND (btrim(qris_holder_name_snapshot, E' \t\n\r') <> '') IS NOT FALSE
    ),
    CONSTRAINT orders_payment_destination_check CHECK (
        bank_name_snapshot IS NOT NULL OR qris_image_path_snapshot IS NOT NULL
    ),
    CONSTRAINT orders_cancellation_status_check CHECK (
        cancellation_status IN ('none', 'pending', 'approved', 'rejected', 'withdrawn', 'voided')
    ),
    CONSTRAINT orders_cancellation_request_check CHECK (
        (cancellation_status = 'none' AND cancellation_version = 0
            AND num_nonnulls(cancellation_requested_by_id, cancellation_reason, cancellation_requested_at) = 0)
        OR (cancellation_status <> 'none' AND cancellation_version >= 1
            AND num_nonnulls(cancellation_requested_by_id, cancellation_reason, cancellation_requested_at) = 3
            AND cancellation_requested_by_id IN (buyer_id, seller_id)
            AND char_length(btrim(cancellation_reason, E' \t\n\r')) BETWEEN 5 AND 1000)
    ),
    CONSTRAINT orders_cancellation_closed_check CHECK (
        (cancellation_closed_at IS NOT NULL) = (cancellation_status IN ('approved', 'rejected', 'withdrawn', 'voided'))
    ),
    CONSTRAINT orders_cancellation_response_check CHECK (
        (cancellation_status IN ('rejected', 'voided') AND cancellation_response_reason IS NOT NULL
            AND char_length(btrim(cancellation_response_reason, E' \t\n\r')) BETWEEN 5 AND 1000)
        OR (cancellation_status NOT IN ('rejected', 'voided') AND cancellation_response_reason IS NULL)
    )
);

CREATE INDEX orders_buyer_status_date_index ON orders (buyer_id, status, order_date);
CREATE INDEX orders_seller_status_date_index ON orders (seller_id, status, order_date);
CREATE INDEX orders_gig_id_index ON orders (gig_id);
CREATE INDEX orders_cancellation_requester_index ON orders (cancellation_requested_by_id);
```

### c. Pembayaran, bukti, revisi, dan hasil

```sql
CREATE TABLE payments (
    id BIGSERIAL PRIMARY KEY,
    order_id BIGINT NOT NULL UNIQUE,
    amount NUMERIC(12,0) NOT NULL,
    payment_method VARCHAR(16) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    verified_proof_id BIGINT,
    verified_by_user_id BIGINT REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    verified_by_admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    verified_at TIMESTAMPTZ,
    refund_status VARCHAR(16) NOT NULL DEFAULT 'none',
    refund_requested_at TIMESTAMPTZ,
    refund_confirmed_by_user_id BIGINT REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    refund_confirmed_by_admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    refund_confirmed_at TIMESTAMPTZ,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT payments_order_amount_fk FOREIGN KEY (order_id, amount)
        REFERENCES orders (id, total_price) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT payments_amount_check CHECK (amount BETWEEN 1 AND 100000000),
    CONSTRAINT payments_method_check CHECK (payment_method IN ('bank_transfer', 'qris')),
    CONSTRAINT payments_status_check CHECK (status IN ('pending', 'verified', 'rejected')),
    CONSTRAINT payments_verification_check CHECK (
        (status = 'verified' AND verified_proof_id IS NOT NULL AND verified_at IS NOT NULL
            AND num_nonnulls(verified_by_user_id, verified_by_admin_id) = 1)
        OR (status IN ('pending', 'rejected')
            AND num_nonnulls(verified_proof_id, verified_by_user_id, verified_by_admin_id, verified_at) = 0)
    ),
    CONSTRAINT payments_refund_status_check CHECK (refund_status IN ('none', 'pending', 'confirmed')),
    CONSTRAINT payments_refund_request_check CHECK (
        (refund_status = 'none' AND refund_requested_at IS NULL)
        OR (refund_status IN ('pending', 'confirmed') AND status = 'verified' AND refund_requested_at IS NOT NULL)
    ),
    CONSTRAINT payments_refund_confirmation_check CHECK (
        (refund_status = 'confirmed' AND refund_confirmed_at IS NOT NULL
            AND num_nonnulls(refund_confirmed_by_user_id, refund_confirmed_by_admin_id) = 1)
        OR (refund_status IN ('none', 'pending')
            AND num_nonnulls(refund_confirmed_by_user_id, refund_confirmed_by_admin_id, refund_confirmed_at) = 0)
    )
);

CREATE INDEX payments_verified_proof_id_index ON payments (verified_proof_id);
CREATE INDEX payments_verified_by_user_id_index ON payments (verified_by_user_id);
CREATE INDEX payments_verified_by_admin_id_index ON payments (verified_by_admin_id);
CREATE INDEX payments_refund_status_index ON payments (refund_status);
CREATE INDEX payments_refund_confirmed_by_user_id_index ON payments (refund_confirmed_by_user_id);
CREATE INDEX payments_refund_confirmed_by_admin_id_index ON payments (refund_confirmed_by_admin_id);

CREATE TABLE payment_proofs (
    id BIGSERIAL PRIMARY KEY,
    payment_id BIGINT NOT NULL REFERENCES payments (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    attempt_no INTEGER NOT NULL,
    file_path TEXT NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INTEGER NOT NULL,
    seller_review_status VARCHAR(16) NOT NULL DEFAULT 'pending',
    reviewed_by_seller_id BIGINT REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    rejection_reason TEXT,
    submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_at TIMESTAMPTZ,

    CONSTRAINT payment_proofs_payment_attempt_unique UNIQUE (payment_id, attempt_no),
    CONSTRAINT payment_proofs_id_payment_unique UNIQUE (id, payment_id),
    CONSTRAINT payment_proofs_attempt_check CHECK (attempt_no >= 1),
    CONSTRAINT payment_proofs_file_check CHECK (
        btrim(file_path, E' \t\n\r') <> '' AND btrim(original_filename, E' \t\n\r') <> ''
        AND mime_type IN ('image/jpeg', 'image/png') AND file_size BETWEEN 1 AND 5242880
    ),
    CONSTRAINT payment_proofs_status_check CHECK (seller_review_status IN ('pending', 'verified', 'rejected')),
    CONSTRAINT payment_proofs_review_check CHECK (
        (seller_review_status = 'pending' AND num_nonnulls(reviewed_by_seller_id, reviewed_at) = 0)
        OR (seller_review_status IN ('verified', 'rejected') AND num_nonnulls(reviewed_by_seller_id, reviewed_at) = 2)
    ),
    CONSTRAINT payment_proofs_rejection_check CHECK (
        (seller_review_status = 'rejected' AND rejection_reason IS NOT NULL
            AND char_length(btrim(rejection_reason, E' \t\n\r')) BETWEEN 5 AND 1000)
        OR (seller_review_status IN ('pending', 'verified') AND rejection_reason IS NULL)
    )
);

CREATE UNIQUE INDEX payment_proofs_pending_payment_unique ON payment_proofs (payment_id)
    WHERE seller_review_status = 'pending';
CREATE INDEX payment_proofs_reviewed_by_seller_id_index ON payment_proofs (reviewed_by_seller_id);

ALTER TABLE payments ADD CONSTRAINT payments_verified_proof_fk
    FOREIGN KEY (verified_proof_id, id) REFERENCES payment_proofs (id, payment_id)
    ON DELETE RESTRICT ON UPDATE RESTRICT;

CREATE TABLE revisions (
    id BIGSERIAL PRIMARY KEY,
    order_id BIGINT NOT NULL REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    revision_no SMALLINT NOT NULL,
    revision_note TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'requested',
    requested_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMPTZ,

    CONSTRAINT revisions_order_number_unique UNIQUE (order_id, revision_no),
    CONSTRAINT revisions_id_order_unique UNIQUE (id, order_id),
    CONSTRAINT revisions_number_check CHECK (revision_no BETWEEN 1 AND 20),
    CONSTRAINT revisions_note_check CHECK (char_length(btrim(revision_note, E' \t\n\r')) BETWEEN 20 AND 5000),
    CONSTRAINT revisions_status_check CHECK (status IN ('requested', 'in_progress', 'completed')),
    CONSTRAINT revisions_completion_check CHECK ((status = 'completed') = (completed_at IS NOT NULL))
);

CREATE UNIQUE INDEX revisions_active_order_unique ON revisions (order_id)
    WHERE status IN ('requested', 'in_progress');

CREATE OR REPLACE FUNCTION gigkampus_valid_attachment(file_path TEXT, original_filename TEXT, mime_type TEXT, file_size INTEGER)
    RETURNS BOOLEAN LANGUAGE sql IMMUTABLE PARALLEL SAFE AS $$
    SELECT num_nonnulls(file_path, original_filename, mime_type, file_size) = 0
        OR (num_nonnulls(file_path, original_filename, mime_type, file_size) = 4
            AND btrim(file_path, E' \t\n\r') <> '' AND btrim(original_filename, E' \t\n\r') <> ''
            AND mime_type IN (
                'application/pdf',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                'text/plain', 'text/csv', 'application/csv', 'text/x-csv',
                'image/jpeg', 'image/png', 'application/zip', 'application/x-zip-compressed'
            )
            AND file_size BETWEEN 1 AND 20971520);
$$;

CREATE TABLE order_deliveries (
    id BIGSERIAL PRIMARY KEY,
    order_id BIGINT NOT NULL REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    revision_id BIGINT UNIQUE,
    file_path TEXT,
    original_filename VARCHAR(255),
    mime_type VARCHAR(100),
    file_size INTEGER,
    result_url VARCHAR(2048),
    delivery_note TEXT,
    submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT order_deliveries_revision_order_fk FOREIGN KEY (revision_id, order_id)
        REFERENCES revisions (id, order_id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT order_deliveries_result_check CHECK (num_nonnulls(file_path, result_url) = 1),
    CONSTRAINT order_deliveries_file_check CHECK (
        gigkampus_valid_attachment(file_path, original_filename, mime_type, file_size)
    ),
    CONSTRAINT order_deliveries_url_check CHECK (result_url ~* '^https://[^/?#[:space:]]+([/?#][^[:space:]]*)?$'),
    CONSTRAINT order_deliveries_note_check CHECK (
        char_length(delivery_note) <= 2000 AND btrim(delivery_note, E' \t\n\r') <> ''
    )
);

CREATE UNIQUE INDEX order_deliveries_first_order_unique ON order_deliveries (order_id)
    WHERE revision_id IS NULL;
CREATE INDEX order_deliveries_order_submitted_at_index ON order_deliveries (order_id, submitted_at);
```

### d. Ulasan dan percakapan

```sql
CREATE TABLE reviews (
    id BIGSERIAL PRIMARY KEY,
    order_id BIGINT NOT NULL UNIQUE REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    reviewer_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    seller_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    rating SMALLINT NOT NULL,
    comment TEXT,
    is_hidden BOOLEAN NOT NULL DEFAULT false,
    hidden_by_admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    hide_reason TEXT,
    hidden_at TIMESTAMPTZ,
    review_date TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT reviews_rating_check CHECK (rating BETWEEN 1 AND 5),
    CONSTRAINT reviews_comment_check CHECK (char_length(comment) <= 2000 AND btrim(comment, E' \t\n\r') <> ''),
    CONSTRAINT reviews_hide_check CHECK (
        (is_hidden AND num_nonnulls(hidden_by_admin_id, hide_reason, hidden_at) = 3
            AND char_length(btrim(hide_reason, E' \t\n\r')) BETWEEN 5 AND 1000)
        OR (NOT is_hidden AND num_nonnulls(hidden_by_admin_id, hide_reason, hidden_at) = 0)
    )
);

CREATE INDEX reviews_reviewer_id_index ON reviews (reviewer_id);
CREATE INDEX reviews_seller_hidden_index ON reviews (seller_id, is_hidden);
CREATE INDEX reviews_hidden_by_admin_id_index ON reviews (hidden_by_admin_id);

CREATE TABLE chat_rooms (
    id BIGSERIAL PRIMARY KEY,
    buyer_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    seller_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    gig_id BIGINT REFERENCES gigs (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    price_offer_id BIGINT REFERENCES price_offers (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    order_id BIGINT UNIQUE REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    status VARCHAR(16) NOT NULL DEFAULT 'active',
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    archived_at TIMESTAMPTZ,

    CONSTRAINT chat_rooms_participants_check CHECK (buyer_id <> seller_id),
    CONSTRAINT chat_rooms_source_check CHECK (num_nonnulls(gig_id, price_offer_id) = 1),
    CONSTRAINT chat_rooms_status_check CHECK (status IN ('active', 'archived')),
    CONSTRAINT chat_rooms_archive_check CHECK ((status = 'archived') = (archived_at IS NOT NULL))
);

CREATE UNIQUE INDEX chat_rooms_active_gig_unique ON chat_rooms (buyer_id, seller_id, gig_id)
    WHERE order_id IS NULL AND status = 'active' AND gig_id IS NOT NULL;
CREATE UNIQUE INDEX chat_rooms_active_offer_unique ON chat_rooms (buyer_id, seller_id, price_offer_id)
    WHERE order_id IS NULL AND status = 'active' AND price_offer_id IS NOT NULL;
CREATE INDEX chat_rooms_buyer_created_at_index ON chat_rooms (buyer_id, created_at);
CREATE INDEX chat_rooms_seller_created_at_index ON chat_rooms (seller_id, created_at);
CREATE INDEX chat_rooms_gig_id_index ON chat_rooms (gig_id);
CREATE INDEX chat_rooms_price_offer_id_index ON chat_rooms (price_offer_id);

CREATE TABLE chat_messages (
    id BIGSERIAL PRIMARY KEY,
    chat_room_id BIGINT NOT NULL REFERENCES chat_rooms (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    sender_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    client_message_key UUID NOT NULL,
    message_type VARCHAR(16) NOT NULL DEFAULT 'regular',
    message_body TEXT,
    file_path TEXT,
    original_filename VARCHAR(255),
    mime_type VARCHAR(100),
    file_size INTEGER,
    link_url VARCHAR(2048),
    sent_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMPTZ,

    CONSTRAINT chat_messages_room_client_key_unique UNIQUE (chat_room_id, client_message_key),
    CONSTRAINT chat_messages_type_check CHECK (message_type IN ('regular', 'refund_proof')),
    CONSTRAINT chat_messages_content_check CHECK (
        num_nonnulls(message_body, file_path, link_url) >= 1 AND num_nonnulls(file_path, link_url) <= 1
    ),
    CONSTRAINT chat_messages_body_check CHECK (
        char_length(message_body) <= 5000 AND btrim(message_body, E' \t\n\r') <> ''
    ),
    CONSTRAINT chat_messages_file_check CHECK (
        gigkampus_valid_attachment(file_path, original_filename, mime_type, file_size)
    ),
    CONSTRAINT chat_messages_url_check CHECK (link_url ~* '^https://[^/?#[:space:]]+([/?#][^[:space:]]*)?$'),
    CONSTRAINT chat_messages_refund_proof_check CHECK (
        message_type <> 'refund_proof'
        OR (num_nonnulls(file_path, mime_type, file_size) = 3
            AND mime_type IN ('image/jpeg', 'image/png') AND file_size BETWEEN 1 AND 5242880)
    )
);

CREATE INDEX chat_messages_room_sent_at_index ON chat_messages (chat_room_id, sent_at);
CREATE INDEX chat_messages_sender_id_index ON chat_messages (sender_id);
CREATE INDEX chat_messages_room_read_at_index ON chat_messages (chat_room_id, read_at);
```

### e. Moderasi, notifikasi, dan audit

```sql
CREATE TABLE reports (
    id BIGSERIAL PRIMARY KEY,
    reporter_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    report_type VARCHAR(32) NOT NULL,
    gig_id BIGINT REFERENCES gigs (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    service_request_id BIGINT REFERENCES service_requests (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    review_id BIGINT REFERENCES reviews (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    chat_room_id BIGINT REFERENCES chat_rooms (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    order_id BIGINT REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    category VARCHAR(32) NOT NULL,
    description TEXT NOT NULL,
    file_path TEXT,
    original_filename VARCHAR(255),
    mime_type VARCHAR(100),
    file_size INTEGER,
    evidence_url VARCHAR(2048),
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    handled_by_admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    order_status_before_dispute VARCHAR(32),
    order_stage_version INTEGER,
    decision_code VARCHAR(64),
    decision_note TEXT,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at TIMESTAMPTZ,

    CONSTRAINT reports_type_check CHECK (report_type IN (
        'gig_report', 'request_report', 'review_report', 'chat_report', 'order_complaint'
    )),
    CONSTRAINT reports_target_check CHECK (
        num_nonnulls(gig_id, service_request_id, review_id, chat_room_id, order_id) = 1
        AND (CASE report_type
            WHEN 'gig_report' THEN gig_id
            WHEN 'request_report' THEN service_request_id
            WHEN 'review_report' THEN review_id
            WHEN 'chat_report' THEN chat_room_id
            WHEN 'order_complaint' THEN order_id
        END) IS NOT NULL
    ),
    CONSTRAINT reports_category_check CHECK (category IN (
        'academic_integrity', 'illegal_dangerous', 'copyright_privacy', 'misleading_spam',
        'transaction_issue', 'harassment_sara', 'identity_feature_abuse'
    )),
    CONSTRAINT reports_description_check CHECK (char_length(btrim(description, E' \t\n\r')) BETWEEN 20 AND 5000),
    CONSTRAINT reports_evidence_check CHECK (num_nonnulls(file_path, evidence_url) <= 1),
    CONSTRAINT reports_file_check CHECK (gigkampus_valid_attachment(file_path, original_filename, mime_type, file_size)),
    CONSTRAINT reports_url_check CHECK (evidence_url ~* '^https://[^/?#[:space:]]+([/?#][^[:space:]]*)?$'),
    CONSTRAINT reports_status_check CHECK (status IN ('pending', 'resolved', 'dismissed')),
    CONSTRAINT reports_previous_order_status_check CHECK (order_status_before_dispute IN (
        'awaiting_payment', 'awaiting_validation', 'in_progress', 'delivered', 'revision', 'cancelled'
    )),
    CONSTRAINT reports_order_snapshot_check CHECK (
        (report_type = 'order_complaint' AND order_status_before_dispute IS NOT NULL
            AND order_stage_version IS NOT NULL AND order_stage_version >= 1)
        OR (report_type <> 'order_complaint' AND num_nonnulls(order_status_before_dispute, order_stage_version) = 0)
    ),
    CONSTRAINT reports_decision_check CHECK (
        (status = 'pending' AND num_nonnulls(decision_code, decision_note, decided_at) = 0)
        OR (status IN ('resolved', 'dismissed')
            AND num_nonnulls(handled_by_admin_id, decision_code, decision_note, decided_at) = 4
            AND btrim(decision_code, E' \t\n\r') <> ''
            AND char_length(btrim(decision_note, E' \t\n\r')) BETWEEN 5 AND 5000)
    )
);

CREATE UNIQUE INDEX reports_pending_order_unique ON reports (order_id)
    WHERE order_id IS NOT NULL AND status = 'pending';
CREATE UNIQUE INDEX reports_pending_gig_unique ON reports (reporter_id, gig_id)
    WHERE gig_id IS NOT NULL AND status = 'pending';
CREATE UNIQUE INDEX reports_pending_request_unique ON reports (reporter_id, service_request_id)
    WHERE service_request_id IS NOT NULL AND status = 'pending';
CREATE UNIQUE INDEX reports_pending_review_unique ON reports (reporter_id, review_id)
    WHERE review_id IS NOT NULL AND status = 'pending';
CREATE UNIQUE INDEX reports_pending_room_unique ON reports (reporter_id, chat_room_id)
    WHERE chat_room_id IS NOT NULL AND status = 'pending';

CREATE INDEX reports_reporter_created_at_index ON reports (reporter_id, created_at);
CREATE INDEX reports_handler_status_created_at_index ON reports (handled_by_admin_id, status, created_at);
CREATE INDEX reports_order_stage_reporter_index ON reports (order_id, order_stage_version, reporter_id);
CREATE INDEX reports_gig_id_index ON reports (gig_id);
CREATE INDEX reports_service_request_id_index ON reports (service_request_id);
CREATE INDEX reports_review_id_index ON reports (review_id);
CREATE INDEX reports_chat_room_id_index ON reports (chat_room_id);

CREATE TABLE report_clarifications (
    id BIGSERIAL PRIMARY KEY,
    report_id BIGINT NOT NULL REFERENCES reports (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    requested_by_admin_id BIGINT NOT NULL REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    recipient_user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    question TEXT NOT NULL,
    requested_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    due_at TIMESTAMPTZ NOT NULL,

    CONSTRAINT report_clarifications_question_check CHECK (char_length(btrim(question, E' \t\n\r')) BETWEEN 5 AND 2000),
    CONSTRAINT report_clarifications_due_at_check CHECK (due_at = requested_at + INTERVAL '24 hours')
);

CREATE INDEX report_clarifications_report_requested_at_index ON report_clarifications (report_id, requested_at);
CREATE INDEX report_clarifications_admin_index ON report_clarifications (requested_by_admin_id);
CREATE INDEX report_clarifications_recipient_due_at_index ON report_clarifications (recipient_user_id, due_at);

CREATE TABLE report_clarification_responses (
    id BIGSERIAL PRIMARY KEY,
    clarification_id BIGINT NOT NULL REFERENCES report_clarifications (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    respondent_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    response_text TEXT,
    file_path TEXT,
    original_filename VARCHAR(255),
    mime_type VARCHAR(100),
    file_size INTEGER,
    evidence_url VARCHAR(2048),
    submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT report_clarification_responses_content_check CHECK (
        num_nonnulls(response_text, file_path, evidence_url) >= 1 AND num_nonnulls(file_path, evidence_url) <= 1
    ),
    CONSTRAINT report_clarification_responses_text_check CHECK (
        char_length(response_text) <= 5000 AND btrim(response_text, E' \t\n\r') <> ''
    ),
    CONSTRAINT report_clarification_responses_file_check CHECK (
        gigkampus_valid_attachment(file_path, original_filename, mime_type, file_size)
    ),
    CONSTRAINT report_clarification_responses_url_check CHECK (evidence_url ~* '^https://[^/?#[:space:]]+([/?#][^[:space:]]*)?$')
);

CREATE INDEX report_clarification_responses_clarification_submitted_at_index
    ON report_clarification_responses (clarification_id, submitted_at);
CREATE INDEX report_clarification_responses_respondent_id_index ON report_clarification_responses (respondent_id);

CREATE TABLE ktm_verification_requests (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT NOT NULL REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    name_snapshot VARCHAR(100) NOT NULL,
    file_path TEXT NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size INTEGER NOT NULL,
    ocr_nim_candidate VARCHAR(20),
    status VARCHAR(16) NOT NULL DEFAULT 'processing',
    ocr_error VARCHAR(1000),
    reviewed_by_admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    review_reason TEXT,
    submitted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ocr_finished_at TIMESTAMPTZ,
    reviewed_at TIMESTAMPTZ,

    CONSTRAINT ktm_verification_requests_name_check CHECK (char_length(btrim(name_snapshot, E' \t\n\r')) BETWEEN 2 AND 100),
    CONSTRAINT ktm_verification_requests_file_check CHECK (
        btrim(file_path, E' \t\n\r') <> '' AND btrim(original_filename, E' \t\n\r') <> ''
        AND mime_type IN ('image/jpeg', 'image/png') AND file_size BETWEEN 1 AND 5242880
    ),
    CONSTRAINT ktm_verification_requests_nim_check CHECK (ocr_nim_candidate ~ '^[A-Z0-9]{1,20}$'),
    CONSTRAINT ktm_verification_requests_status_check CHECK (
        status IN ('processing', 'ocr_failed', 'pending_review', 'approved', 'rejected')
    ),
    CONSTRAINT ktm_verification_requests_ocr_check CHECK (
        (status = 'processing' AND num_nonnulls(ocr_nim_candidate, ocr_error, ocr_finished_at) = 0)
        OR (status = 'ocr_failed' AND ocr_nim_candidate IS NULL AND ocr_finished_at IS NOT NULL
            AND btrim(ocr_error, E' \t\n\r') <> '' IS NOT FALSE)
        OR (status IN ('pending_review', 'approved', 'rejected')
            AND ocr_nim_candidate IS NOT NULL AND ocr_finished_at IS NOT NULL AND ocr_error IS NULL)
    ),
    CONSTRAINT ktm_verification_requests_review_check CHECK (
        (status IN ('approved', 'rejected') AND num_nonnulls(reviewed_by_admin_id, reviewed_at) = 2)
        OR (status NOT IN ('approved', 'rejected') AND num_nonnulls(reviewed_by_admin_id, review_reason, reviewed_at) = 0)
    ),
    CONSTRAINT ktm_verification_requests_review_reason_check CHECK (
        (status <> 'rejected' OR review_reason IS NOT NULL)
        AND (char_length(btrim(review_reason, E' \t\n\r')) BETWEEN 5 AND 1000) IS NOT FALSE
    )
);

CREATE UNIQUE INDEX ktm_verification_requests_active_user_unique ON ktm_verification_requests (user_id)
    WHERE status IN ('processing', 'pending_review');
CREATE UNIQUE INDEX ktm_verification_requests_approved_user_unique ON ktm_verification_requests (user_id)
    WHERE status = 'approved';
CREATE INDEX ktm_verification_requests_user_submitted_at_index ON ktm_verification_requests (user_id, submitted_at);
CREATE INDEX ktm_verification_requests_reviewed_by_admin_id_index ON ktm_verification_requests (reviewed_by_admin_id);

CREATE TABLE notifications (
    id BIGSERIAL PRIMARY KEY,
    user_id BIGINT REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    type VARCHAR(64) NOT NULL,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    order_id BIGINT REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    report_id BIGINT REFERENCES reports (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    data JSONB NOT NULL DEFAULT '{}'::jsonb,
    created_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,
    read_at TIMESTAMPTZ,

    CONSTRAINT notifications_recipient_check CHECK (num_nonnulls(user_id, admin_id) = 1),
    CONSTRAINT notifications_type_check CHECK (btrim(type, E' \t\n\r') <> ''),
    CONSTRAINT notifications_title_check CHECK (btrim(title, E' \t\n\r') <> ''),
    CONSTRAINT notifications_body_check CHECK (char_length(btrim(body, E' \t\n\r')) BETWEEN 1 AND 2000),
    CONSTRAINT notifications_data_check CHECK (jsonb_typeof(data) = 'object')
);

CREATE INDEX notifications_user_read_created_at_index ON notifications (user_id, read_at, created_at);
CREATE INDEX notifications_admin_read_created_at_index ON notifications (admin_id, read_at, created_at);
CREATE INDEX notifications_order_id_index ON notifications (order_id);
CREATE INDEX notifications_report_id_index ON notifications (report_id);

CREATE TABLE audit_logs (
    id BIGSERIAL PRIMARY KEY,
    actor_type VARCHAR(8) NOT NULL,
    actor_user_id BIGINT REFERENCES users (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    actor_admin_id BIGINT REFERENCES admins (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    action VARCHAR(64) NOT NULL,
    entity_type VARCHAR(64) NOT NULL,
    entity_id BIGINT NOT NULL,
    order_id BIGINT REFERENCES orders (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    report_id BIGINT REFERENCES reports (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
    before_data JSONB,
    after_data JSONB,
    reason TEXT,
    occurred_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT audit_logs_actor_type_check CHECK (actor_type IN ('user', 'admin', 'system')),
    CONSTRAINT audit_logs_actor_check CHECK (
        (actor_type = 'user' AND actor_user_id IS NOT NULL AND actor_admin_id IS NULL)
        OR (actor_type = 'admin' AND actor_user_id IS NULL AND actor_admin_id IS NOT NULL)
        OR (actor_type = 'system' AND num_nonnulls(actor_user_id, actor_admin_id) = 0)
    ),
    CONSTRAINT audit_logs_action_check CHECK (btrim(action, E' \t\n\r') <> ''),
    CONSTRAINT audit_logs_entity_type_check CHECK (btrim(entity_type, E' \t\n\r') <> ''),
    CONSTRAINT audit_logs_reason_check CHECK (btrim(reason, E' \t\n\r') <> '')
);

CREATE INDEX audit_logs_entity_occurred_at_index ON audit_logs (entity_type, entity_id, occurred_at);
CREATE INDEX audit_logs_order_occurred_at_index ON audit_logs (order_id, occurred_at);
CREATE INDEX audit_logs_report_occurred_at_index ON audit_logs (report_id, occurred_at);
CREATE INDEX audit_logs_actor_user_id_index ON audit_logs (actor_user_id);
CREATE INDEX audit_logs_actor_admin_id_index ON audit_logs (actor_admin_id);
```

## 6.2 Trigger dan Function

Pada 21 tabel bisnis terdapat 73 trigger buatan migrasi. Jumlah tersebut mencakup 31 trigger khusus dan 42 trigger umum, yaitu satu penjaga ID dan satu penjaga penghapusan pada setiap tabel. Trigger internal PostgreSQL untuk menegakkan FK dihitung terpisah dari inventaris ini.

| No | Trigger | Waktu & Tabel | Fungsi |
| --- | --- | --- | --- |
| 1 | `admins_global_email` | `BEFORE INSERT OR UPDATE OF email` pada `admins` | `gigkampus_check_global_email`. Menormalkan email, menjaga email mahasiswa tetap, serta mencegah benturan lintas tabel dengan advisory lock per email. |
| 2 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `admins` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 3 | `gigkampus_keep_history` | `AFTER DELETE` pada `admins` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 4 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `users` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 5 | `gigkampus_keep_history` | `AFTER DELETE` pada `users` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 6 | `users_global_email` | `BEFORE INSERT OR UPDATE OF email` pada `users` | `gigkampus_check_global_email`. Menormalkan email, menjaga email mahasiswa tetap, serta mencegah benturan lintas tabel dengan advisory lock per email. |
| 7 | `users_verified_identity_immutable` | `BEFORE UPDATE OF name, nim, is_verified` pada `users` | `gigkampus_keep_verified_identity`. Melindungi nama, NIM, dan status verifikasi yang telah disahkan serta nama ketika verifikasi sedang berjalan. |
| 8 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `categories` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 9 | `gigkampus_keep_history` | `AFTER DELETE` pada `categories` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 10 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `banks` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 11 | `gigkampus_keep_history` | `AFTER DELETE` pada `banks` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 12 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `gigs` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 13 | `gigkampus_keep_history` | `AFTER DELETE` pada `gigs` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 14 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `service_requests` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 15 | `gigkampus_keep_history` | `AFTER DELETE` pada `service_requests` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 16 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `price_offers` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 17 | `gigkampus_keep_history` | `AFTER DELETE` pada `price_offers` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 18 | `price_offers_contract_fields_immutable` | `BEFORE UPDATE` pada `price_offers` | `gigkampus_only_change`. Identitas, sumber, dan waktu pengajuan tetap. Harga, revisi, proposal, status, alasan, versi, dan updated_at dapat berubah selama aturan status mengizinkan. |
| 19 | `price_offers_terminal_immutable` | `BEFORE UPDATE` pada `price_offers` | `gigkampus_keep_terminal_row`. Aktif ketika status lama selain pending. |
| 20 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `orders` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 21 | `gigkampus_keep_history` | `AFTER DELETE` pada `orders` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 22 | `orders_deadline_immutable` | `BEFORE INSERT OR UPDATE OF delivery_deadline_at` pada `orders` | `gigkampus_guard_order_deadline`. Memeriksa penetapan pertama tenggat Direct Gig dan melindungi tenggat yang sudah terbentuk. |
| 23 | `orders_snapshot_immutable` | `BEFORE UPDATE` pada `orders` | `gigkampus_only_change`. Melindungi peserta, sumber, brief, dan snapshot kontrak. Mengizinkan perubahan tahap, tenggat yang lolos validasi, pembatalan, dan updated_at. |
| 24 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `payments` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 25 | `gigkampus_keep_history` | `AFTER DELETE` pada `payments` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 26 | `payments_contract_fields_immutable` | `BEFORE UPDATE` pada `payments` | `gigkampus_only_change`. Melindungi ID, keterikatan pesanan, nominal, dan waktu pembuatan. Mengizinkan metadata pembayaran dan refund sesuai aturan. |
| 27 | `payments_decisions_immutable` | `BEFORE UPDATE` pada `payments` | `gigkampus_keep_payment_decisions`. Melindungi verifikasi pembayaran dan riwayat refund yang sudah ditetapkan. |
| 28 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `payment_proofs` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 29 | `gigkampus_keep_history` | `AFTER DELETE` pada `payment_proofs` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 30 | `payment_proofs_decision_immutable` | `BEFORE UPDATE` pada `payment_proofs` | `gigkampus_keep_terminal_row`. Aktif ketika status pemeriksaan lama selain pending. |
| 31 | `payment_proofs_upload_immutable` | `BEFORE UPDATE` pada `payment_proofs` | `gigkampus_only_change`. Melindungi metadata unggahan. Hanya kolom pemeriksaan yang dapat berubah. |
| 32 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `revisions` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 33 | `gigkampus_keep_history` | `AFTER DELETE` pada `revisions` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 34 | `revisions_keep_progress` | `BEFORE UPDATE` pada `revisions` | `gigkampus_keep_revision_progress`. Mencegah status in_progress kembali ke requested. |
| 35 | `revisions_request_immutable` | `BEFORE UPDATE` pada `revisions` | `gigkampus_only_change`. Hanya status dan completed_at dapat berubah. |
| 36 | `revisions_terminal_immutable` | `BEFORE UPDATE` pada `revisions` | `gigkampus_keep_terminal_row`. Aktif ketika status lama completed. |
| 37 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `order_deliveries` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 38 | `gigkampus_keep_history` | `AFTER DELETE` pada `order_deliveries` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 39 | `order_deliveries_immutable` | `BEFORE UPDATE` pada `order_deliveries` | `gigkampus_only_change`. Menolak setiap UPDATE pada pengiriman hasil. |
| 40 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `reviews` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 41 | `gigkampus_keep_history` | `AFTER DELETE` pada `reviews` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 42 | `reviews_content_immutable` | `BEFORE UPDATE` pada `reviews` | `gigkampus_only_change`. Hanya metadata penyembunyian ulasan dapat berubah. |
| 43 | `chat_rooms_archive_immutable` | `BEFORE UPDATE` pada `chat_rooms` | `gigkampus_keep_terminal_row`. Aktif ketika status lama archived. |
| 44 | `chat_rooms_link_immutable` | `BEFORE UPDATE` pada `chat_rooms` | `gigkampus_keep_room_link`. Melindungi hubungan ruang chat ke pesanan yang sudah terpasang. |
| 45 | `chat_rooms_participants_and_source_immutable` | `BEFORE UPDATE` pada `chat_rooms` | `gigkampus_only_change`. Hanya tautan order, status, dan archived_at dapat berubah. |
| 46 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `chat_rooms` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 47 | `gigkampus_keep_history` | `AFTER DELETE` pada `chat_rooms` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 48 | `chat_messages_content_immutable` | `BEFORE UPDATE` pada `chat_messages` | `gigkampus_only_change`. Hanya read_at dapat berubah. |
| 49 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `chat_messages` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 50 | `gigkampus_keep_history` | `AFTER DELETE` pada `chat_messages` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 51 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `notifications` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 52 | `gigkampus_keep_history` | `AFTER DELETE` pada `notifications` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 53 | `notifications_content_immutable` | `BEFORE UPDATE` pada `notifications` | `gigkampus_only_change`. Hanya read_at dapat berubah. |
| 54 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `reports` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 55 | `gigkampus_keep_history` | `AFTER DELETE` pada `reports` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 56 | `reports_decision_immutable` | `BEFORE UPDATE` pada `reports` | `gigkampus_keep_terminal_row`. Aktif ketika status lama selain pending. |
| 57 | `reports_handler_immutable` | `BEFORE UPDATE` pada `reports` | `gigkampus_keep_report_handler`. Melindungi Admin penangan yang sudah ditetapkan. |
| 58 | `reports_submission_immutable` | `BEFORE UPDATE` pada `reports` | `gigkampus_only_change`. Hanya status, penangan, dan metadata putusan dapat berubah. |
| 59 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `report_clarifications` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 60 | `gigkampus_keep_history` | `AFTER DELETE` pada `report_clarifications` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 61 | `report_clarifications_immutable` | `BEFORE UPDATE` pada `report_clarifications` | `gigkampus_only_change`. Menolak setiap UPDATE pada pertanyaan klarifikasi. |
| 62 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `report_clarification_responses` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 63 | `gigkampus_keep_history` | `AFTER DELETE` pada `report_clarification_responses` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 64 | `report_clarification_responses_immutable` | `BEFORE UPDATE` pada `report_clarification_responses` | `gigkampus_only_change`. Menolak setiap UPDATE pada tanggapan klarifikasi. |
| 65 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `ktm_verification_requests` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 66 | `gigkampus_keep_history` | `AFTER DELETE` pada `ktm_verification_requests` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |
| 67 | `ktm_verification_requests_lock_name` | `BEFORE INSERT` pada `ktm_verification_requests` | `gigkampus_guard_ktm_submission`. Aktif untuk INSERT berstatus processing atau pending_review. |
| 68 | `ktm_verification_requests_ocr_result_immutable` | `BEFORE UPDATE` pada `ktm_verification_requests` | `gigkampus_keep_ktm_ocr_result`. Menjaga tahap OCR awal dan melindungi hasil OCR yang sudah tercatat. |
| 69 | `ktm_verification_requests_photo_immutable` | `BEFORE UPDATE` pada `ktm_verification_requests` | `gigkampus_only_change`. Melindungi pemilik, snapshot nama, dan berkas. Mengizinkan atribut OCR dan keputusan pemeriksaan. |
| 70 | `ktm_verification_requests_terminal_immutable` | `BEFORE UPDATE` pada `ktm_verification_requests` | `gigkampus_keep_terminal_row`. Aktif ketika status lama ocr_failed, approved, atau rejected. |
| 71 | `audit_logs_immutable` | `BEFORE UPDATE` pada `audit_logs` | `gigkampus_only_change`. Menolak setiap UPDATE pada catatan audit. |
| 72 | `gigkampus_immutable_id` | `BEFORE UPDATE OF id` pada `audit_logs` | `gigkampus_keep_id`. Menolak perubahan PK yang nilainya berubah. |
| 73 | `gigkampus_keep_history` | `AFTER DELETE` pada `audit_logs` | `gigkampus_keep_row`. Menolak penghapusan baris bisnis. |

Migrasi mendefinisikan 14 function, terdiri atas 13 function yang mengembalikan `trigger` dan satu function validasi lampiran yang mengembalikan `boolean`. Kata kunci `IMMUTABLE` pada function SQL validasi lampiran menyatakan sifat hasil function untuk input yang sama. Aturan riwayat bisnis dieksekusi oleh function trigger.

| No | Function | Hasil | Fungsi |
| --- | --- | --- | --- |
| 1 | `gigkampus_check_global_email` | `trigger` | Menormalkan email, menjaga email mahasiswa tetap, serta mencegah benturan lintas tabel dengan advisory lock per email. |
| 2 | `gigkampus_guard_ktm_submission` | `trigger` | Mengunci baris mahasiswa dan memeriksa kecocokan nama saat pengajuan KTM aktif. |
| 3 | `gigkampus_guard_order_deadline` | `trigger` | Memeriksa penetapan pertama tenggat Direct Gig dan melindungi tenggat yang sudah terbentuk. |
| 4 | `gigkampus_keep_id` | `trigger` | Menolak perubahan PK yang nilainya berubah. |
| 5 | `gigkampus_keep_ktm_ocr_result` | `trigger` | Menjaga tahap OCR awal dan melindungi hasil OCR yang sudah tercatat. |
| 6 | `gigkampus_keep_payment_decisions` | `trigger` | Melindungi verifikasi pembayaran dan riwayat refund yang sudah ditetapkan. |
| 7 | `gigkampus_keep_report_handler` | `trigger` | Melindungi Admin penangan yang sudah ditetapkan. |
| 8 | `gigkampus_keep_revision_progress` | `trigger` | Mencegah status in_progress kembali ke requested. |
| 9 | `gigkampus_keep_room_link` | `trigger` | Melindungi hubungan ruang chat ke pesanan yang sudah terpasang. |
| 10 | `gigkampus_keep_row` | `trigger` | Menolak penghapusan baris bisnis. |
| 11 | `gigkampus_keep_terminal_row` | `trigger` | Menolak perubahan nilai pada baris yang telah mencapai tahap final. |
| 12 | `gigkampus_keep_verified_identity` | `trigger` | Melindungi nama, NIM, dan status verifikasi yang telah disahkan serta nama ketika verifikasi sedang berjalan. |
| 13 | `gigkampus_only_change` | `trigger` | Membandingkan OLD dan NEW setelah mengecualikan daftar kolom yang diizinkan. Tanpa argumen, setiap UPDATE ditolak. |
| 14 | `gigkampus_valid_attachment` | `boolean` | Memeriksa kelengkapan empat atribut lampiran, daftar MIME, serta ukuran 1–20.971.520 byte ketika lampiran ada. |

### a. Keunikan email lintas akun

Trigger email menormalkan email dan mengambil advisory lock transaksional berdasarkan hasil hash email. Pada `READ COMMITTED`, pemeriksaan setelah menunggu kunci dapat melihat commit transaksi lain. Keunikan lokal masing-masing tabel tetap dijaga oleh `UNIQUE`. Benturan lintas tabel dilaporkan sebagai SQLSTATE `23505`.

```sql
CREATE OR REPLACE FUNCTION gigkampus_check_global_email() RETURNS trigger
LANGUAGE plpgsql VOLATILE AS $$
BEGIN
    NEW.email := lower(btrim(NEW.email, E' \t\n\r'));

    IF TG_OP = 'UPDATE' AND NEW.email IS NOT DISTINCT FROM OLD.email THEN
        RETURN NEW;
    END IF;

    IF TG_TABLE_NAME = 'users' AND TG_OP = 'UPDATE' THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Student email is immutable';
    END IF;

    -- Under READ COMMITTED the query after waiting on the lock sees the other writer's commit.
    PERFORM pg_advisory_xact_lock(hashtextextended(NEW.email, 0));

    IF (TG_TABLE_NAME = 'admins' AND EXISTS (SELECT 1 FROM users WHERE email = NEW.email))
        OR (TG_TABLE_NAME = 'users' AND EXISTS (SELECT 1 FROM admins WHERE email = NEW.email))
    THEN
        RAISE EXCEPTION USING
            ERRCODE = '23505',
            CONSTRAINT = 'gigkampus_global_email_unique',
            MESSAGE = 'Email is already registered';
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER admins_global_email
    BEFORE INSERT OR UPDATE OF email ON admins
    FOR EACH ROW EXECUTE FUNCTION gigkampus_check_global_email();

CREATE TRIGGER users_global_email
    BEFORE INSERT OR UPDATE OF email ON users
    FOR EACH ROW EXECUTE FUNCTION gigkampus_check_global_email();
```

### b. Function pelindung riwayat bisnis

Function di bawah melindungi PK, snapshot, verifikasi pembayaran, tenggat, identitas, status terminal, dan relasi yang sudah ditetapkan. Trigger mengikat function pada kejadian tabel yang relevan.

```sql
CREATE OR REPLACE FUNCTION gigkampus_keep_id() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = format('%I primary key is immutable', TG_TABLE_NAME);
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_row() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = format('%I records cannot be deleted', TG_TABLE_NAME);
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_only_change() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF TG_NARGS = 0 OR (to_jsonb(OLD) - TG_ARGV) IS DISTINCT FROM (to_jsonb(NEW) - TG_ARGV) THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = format('%I record contains immutable fields', TG_TABLE_NAME);
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_verified_identity() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.is_verified AND ROW(NEW.name, NEW.nim, NEW.is_verified)
        IS DISTINCT FROM ROW(OLD.name, OLD.nim, OLD.is_verified)
    THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Verified identity is immutable';
    END IF;

    IF NEW.name IS DISTINCT FROM OLD.name AND EXISTS (
        SELECT 1 FROM ktm_verification_requests
        WHERE user_id = OLD.id AND status IN ('processing', 'pending_review')
    ) THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Student name is immutable while KTM verification is underway';
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_guard_ktm_submission() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    current_name VARCHAR(100);
BEGIN
    -- Serialize the name snapshot and a competing account name edit on the same user row.
    SELECT name INTO current_name FROM users WHERE id = NEW.user_id FOR NO KEY UPDATE;

    IF FOUND AND NEW.name_snapshot IS DISTINCT FROM current_name THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'KTM name snapshot must match the current student name';
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_guard_order_deadline() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    first_verified_at TIMESTAMPTZ;
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.transaction_type = 'direct_gig' AND NEW.delivery_deadline_at IS NOT NULL THEN
            RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Direct order deadline requires verified payment';
        END IF;
        RETURN NEW;
    END IF;

    IF NEW.delivery_deadline_at IS NOT DISTINCT FROM OLD.delivery_deadline_at THEN
        RETURN NEW;
    END IF;

    IF OLD.transaction_type <> 'direct_gig' OR OLD.delivery_deadline_at IS NOT NULL THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Order deadline is immutable once established';
    END IF;

    SELECT verified_at INTO first_verified_at
        FROM payments WHERE order_id = OLD.id AND status = 'verified';

    IF first_verified_at IS NULL OR NEW.delivery_deadline_at IS DISTINCT FROM
        (first_verified_at + make_interval(hours => OLD.delivery_days_snapshot * 24))
    THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Direct order deadline must match the first verification plus the snapshot duration';
    END IF;

    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_payment_decisions() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status = 'verified' AND ROW(NEW.status, NEW.payment_method, NEW.verified_proof_id,
        NEW.verified_by_user_id, NEW.verified_by_admin_id, NEW.verified_at)
        IS DISTINCT FROM ROW(OLD.status, OLD.payment_method, OLD.verified_proof_id,
        OLD.verified_by_user_id, OLD.verified_by_admin_id, OLD.verified_at)
    THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Payment verification is immutable';
    END IF;

    IF (OLD.refund_requested_at IS NOT NULL AND NEW.refund_requested_at IS DISTINCT FROM OLD.refund_requested_at)
        OR (OLD.refund_status = 'confirmed' AND ROW(NEW.refund_status, NEW.refund_confirmed_by_user_id,
            NEW.refund_confirmed_by_admin_id, NEW.refund_confirmed_at)
            IS DISTINCT FROM ROW(OLD.refund_status, OLD.refund_confirmed_by_user_id,
            OLD.refund_confirmed_by_admin_id, OLD.refund_confirmed_at))
    THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Established refund history is immutable';
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_terminal_row() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW IS DISTINCT FROM OLD THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = format('%I record is final', TG_TABLE_NAME);
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_revision_progress() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status = 'in_progress' AND NEW.status = 'requested' THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Revision status cannot return to requested';
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_room_link() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.order_id IS NOT NULL AND NEW.order_id IS DISTINCT FROM OLD.order_id THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Chat room order link is immutable once established';
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_report_handler() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.handled_by_admin_id IS NOT NULL AND NEW.handled_by_admin_id IS DISTINCT FROM OLD.handled_by_admin_id THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'Report handler is immutable once established';
    END IF;
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION gigkampus_keep_ktm_ocr_result() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status = 'processing' AND NEW.status NOT IN ('processing', 'ocr_failed', 'pending_review') THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'KTM initially requires an OCR result';
    END IF;

    IF OLD.status = 'pending_review' AND (
        NEW.status NOT IN ('pending_review', 'approved', 'rejected')
        OR ROW(NEW.ocr_nim_candidate, NEW.ocr_error, NEW.ocr_finished_at)
            IS DISTINCT FROM ROW(OLD.ocr_nim_candidate, OLD.ocr_error, OLD.ocr_finished_at)
    ) THEN
        RAISE EXCEPTION USING ERRCODE = '23514', MESSAGE = 'KTM OCR result is immutable once established';
    END IF;
    RETURN NEW;
END;
$$;
```

### c. Trigger khusus per proses bisnis

Trigger khusus menentukan kejadian, kondisi baris, dan daftar kolom yang dapat berubah. Kode berikut diambil dari migrasi pelindung riwayat.

```sql
CREATE TRIGGER users_verified_identity_immutable BEFORE UPDATE OF name, nim, is_verified ON users
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_verified_identity();

CREATE TRIGGER price_offers_contract_fields_immutable BEFORE UPDATE ON price_offers
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change(
        'offered_price', 'max_revisions', 'proposal_note', 'status', 'status_reason', 'version', 'updated_at'
    );
CREATE TRIGGER price_offers_terminal_immutable BEFORE UPDATE ON price_offers
    FOR EACH ROW WHEN (OLD.status <> 'pending') EXECUTE FUNCTION gigkampus_keep_terminal_row();

CREATE TRIGGER orders_deadline_immutable BEFORE INSERT OR UPDATE OF delivery_deadline_at ON orders
    FOR EACH ROW EXECUTE FUNCTION gigkampus_guard_order_deadline();
CREATE TRIGGER orders_snapshot_immutable BEFORE UPDATE ON orders
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change(
        'delivery_deadline_at', 'status', 'stage_version', 'cancellation_status', 'cancellation_requested_by_id',
        'cancellation_reason', 'cancellation_requested_at', 'cancellation_version', 'cancellation_response_reason',
        'cancellation_closed_at', 'updated_at'
    );

CREATE TRIGGER payments_contract_fields_immutable BEFORE UPDATE ON payments
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change(
        'payment_method', 'status', 'verified_proof_id', 'verified_by_user_id', 'verified_by_admin_id', 'verified_at',
        'refund_status', 'refund_requested_at', 'refund_confirmed_by_user_id', 'refund_confirmed_by_admin_id',
        'refund_confirmed_at', 'updated_at'
    );
CREATE TRIGGER payments_decisions_immutable BEFORE UPDATE ON payments
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_payment_decisions();

CREATE TRIGGER payment_proofs_upload_immutable BEFORE UPDATE ON payment_proofs
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change(
        'seller_review_status', 'reviewed_by_seller_id', 'rejection_reason', 'reviewed_at'
    );
CREATE TRIGGER payment_proofs_decision_immutable BEFORE UPDATE ON payment_proofs
    FOR EACH ROW WHEN (OLD.seller_review_status <> 'pending') EXECUTE FUNCTION gigkampus_keep_terminal_row();

CREATE TRIGGER revisions_request_immutable BEFORE UPDATE ON revisions
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('status', 'completed_at');
CREATE TRIGGER revisions_keep_progress BEFORE UPDATE ON revisions
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_revision_progress();
CREATE TRIGGER revisions_terminal_immutable BEFORE UPDATE ON revisions
    FOR EACH ROW WHEN (OLD.status = 'completed') EXECUTE FUNCTION gigkampus_keep_terminal_row();

CREATE TRIGGER order_deliveries_immutable BEFORE UPDATE ON order_deliveries
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change();

CREATE TRIGGER reviews_content_immutable BEFORE UPDATE ON reviews
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('is_hidden', 'hidden_by_admin_id', 'hide_reason', 'hidden_at');

CREATE TRIGGER chat_rooms_participants_and_source_immutable BEFORE UPDATE ON chat_rooms
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('order_id', 'status', 'archived_at');
CREATE TRIGGER chat_rooms_link_immutable BEFORE UPDATE ON chat_rooms
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_room_link();
CREATE TRIGGER chat_rooms_archive_immutable BEFORE UPDATE ON chat_rooms
    FOR EACH ROW WHEN (OLD.status = 'archived') EXECUTE FUNCTION gigkampus_keep_terminal_row();

CREATE TRIGGER chat_messages_content_immutable BEFORE UPDATE ON chat_messages
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('read_at');

CREATE TRIGGER reports_submission_immutable BEFORE UPDATE ON reports
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('status', 'handled_by_admin_id', 'decision_code', 'decision_note', 'decided_at');
CREATE TRIGGER reports_handler_immutable BEFORE UPDATE ON reports
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_report_handler();
CREATE TRIGGER reports_decision_immutable BEFORE UPDATE ON reports
    FOR EACH ROW WHEN (OLD.status <> 'pending') EXECUTE FUNCTION gigkampus_keep_terminal_row();

CREATE TRIGGER report_clarifications_immutable BEFORE UPDATE ON report_clarifications
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change();

CREATE TRIGGER report_clarification_responses_immutable BEFORE UPDATE ON report_clarification_responses
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change();

CREATE TRIGGER ktm_verification_requests_lock_name BEFORE INSERT ON ktm_verification_requests
    FOR EACH ROW WHEN (NEW.status IN ('processing', 'pending_review'))
    EXECUTE FUNCTION gigkampus_guard_ktm_submission();
CREATE TRIGGER ktm_verification_requests_photo_immutable BEFORE UPDATE ON ktm_verification_requests
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('status', 'ocr_nim_candidate', 'ocr_error', 'ocr_finished_at',
        'reviewed_by_admin_id', 'review_reason', 'reviewed_at');
CREATE TRIGGER ktm_verification_requests_ocr_result_immutable BEFORE UPDATE ON ktm_verification_requests
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_ktm_ocr_result();
CREATE TRIGGER ktm_verification_requests_terminal_immutable BEFORE UPDATE ON ktm_verification_requests
    FOR EACH ROW WHEN (OLD.status IN ('ocr_failed', 'approved', 'rejected')) EXECUTE FUNCTION gigkampus_keep_terminal_row();

CREATE TRIGGER notifications_content_immutable BEFORE UPDATE ON notifications
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change('read_at');

CREATE TRIGGER audit_logs_immutable BEFORE UPDATE ON audit_logs
    FOR EACH ROW EXECUTE FUNCTION gigkampus_only_change();
```

### d. Trigger ID dan penghapusan pada 21 tabel

Migrasi menghasilkan kedua deklarasi berikut untuk setiap tabel bisnis melalui perulangan. Daftar di bawah menampilkan hasil ekspansinya. Penjaga penghapusan bekerja setelah aksi `DELETE` per baris. Pada pengujian atas kategori yang masih dirujuk, FK `ON DELETE RESTRICT` menghentikan penghapusan dengan SQLSTATE `23503`.

```sql
CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON admins
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON admins
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON users
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON users
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON banks
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON banks
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON categories
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON categories
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON gigs
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON gigs
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON service_requests
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON service_requests
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON price_offers
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON price_offers
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON orders
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON orders
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON payments
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON payments
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON payment_proofs
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON payment_proofs
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON revisions
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON revisions
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON order_deliveries
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON order_deliveries
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON reviews
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON reviews
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON chat_rooms
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON chat_rooms
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON chat_messages
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON chat_messages
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON reports
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON reports
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON report_clarifications
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON report_clarifications
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON report_clarification_responses
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON report_clarification_responses
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON ktm_verification_requests
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON ktm_verification_requests
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON notifications
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON notifications
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON audit_logs
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON audit_logs
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();
```

## 6.3 DML — Data Awal (INSERT)

Blok data awal dan data uji membentuk contoh fiktif pada database kosong yang telah menjalankan Subbab 6.1 dan 6.2. Subset ini menghasilkan baris yang dipakai pada workbook Bab 4. Jalankan data awal satu kali pada database uji kosong. Tabel lain dapat ditelusuri melalui `database/seeders/DemoSeeder.php`, yang juga memasang fixture sintetis. Pengujian di Subbab 6.4 menggunakan hasil `DemoSeeder` pada database uji terpisah.

### a. Data Awal

Bank dan kategori menjadi master. Tiga akun mahasiswa dan satu akun Admin menggunakan hash Argon2id yang valid untuk kredensial demonstrasi. Seluruh pengenal mahasiswa dalam contoh adalah sintetis.

```sql
INSERT INTO banks (name) VALUES ('BCA'), ('BNI');

INSERT INTO categories (name) VALUES ('Desain & UI/UX'), ('Olah Data');

INSERT INTO admins (name, email, password_hash, created_at, updated_at)
VALUES ('Admin Demo', 'admin@gigkampus.test', '$argon2id$v=19$m=65536,t=4,p=1$SUs4SnlWTWt3enBDNzlBcw$8yn4TylaphKhWzCxYiK3rIgoBa7DOn2XY8ZRuP8yYdM',
        '2026-11-16 09:00+07', '2026-11-16 09:00+07');

INSERT INTO users (
    name, email, password_hash, phone_number, nim, is_verified,
    bank_id, bank_account_number, bank_account_holder_name, created_at, updated_at
)
SELECT v.name, v.email, a.password_hash, '+620000000000', v.nim, true,
       b.id, v.account_no, v.account_holder, TIMESTAMPTZ '2026-11-16 09:00+07',
       TIMESTAMPTZ '2026-11-16 09:00+07'
FROM (VALUES
    ('Pembeli Demo', 'buyer.demo@apps.ipb.ac.id', 'DEMOIPB111', NULL, NULL, NULL),
    ('Desainer Demo', 'seller.demo@apps.ipb.ac.id', 'DEMOIPB112', 'BCA', '0000000000', 'Penerima Desain Demo'),
    ('Analis Demo', 'seller2.demo@apps.ipb.ac.id', 'DEMOIPB113', 'BNI', '0000000001', 'Penerima Analisis Demo')
) AS v(name, email, nim, bank, account_no, account_holder)
CROSS JOIN admins AS a
LEFT JOIN banks AS b ON b.name = v.bank
WHERE a.email = 'admin@gigkampus.test'
ORDER BY v.nim;
```

### b. Data Uji

Data uji memuat dua pesanan Direct Gig dan satu pesanan Custom Request. Pembayaran dibuat sebelum bukti. Setelah bukti yang tepat tersedia, verifikasi menunjuk bukti tersebut dan tenggat Direct Gig ditetapkan berdasarkan waktu verifikasi pertama. Kiriman hasil revisi menunjuk revisi pada pesanan yang sama. Laporan dan klarifikasi disisipkan sesudah pesanan terbentuk. Path bukti dan tautan hasil merupakan nilai fiktif untuk pengujian struktur data.

```sql
BEGIN;

INSERT INTO gigs (id, seller_id, category_id, title, description,
                  base_price, delivery_days, max_revisions, created_at, updated_at)
VALUES (101, 2, 1, 'Desain Poster Acara Kampus',
        'Desain satu poster digital berdasarkan brief dan aset pemesan.',
        150000, 3, 2, '2026-11-17 09:00+07', '2026-11-17 09:00+07');

INSERT INTO service_requests (id, buyer_id, category_id, title, description,
                              budget_min, budget_max, deadline_date, status, created_at, updated_at)
VALUES
    (401, 1, 2, 'Olah Data Survei Perpustakaan',
     'Rapikan data survei fiktif dan buat satu grafik kunjungan.',
     100000, 250000, DATE '2026-11-26', 'ordered', '2026-11-18 09:00+07', '2026-11-19 12:00+07'),
    (402, 1, 1, 'Ilustrasi Peta Kegiatan Kampus',
     'Buat ilustrasi digital dari denah dan daftar lokasi kegiatan.',
     100000, 250000, DATE '2026-11-28', 'open', '2026-11-19 08:00+07', '2026-11-19 08:00+07');

INSERT INTO price_offers (id, service_request_id, seller_id, offered_price, max_revisions,
                          proposal_note, status, status_reason, offered_at, updated_at)
VALUES
    (601, 401, 3, 180000, 1, 'Saya akan mengirim ringkasan dan grafik dalam satu berkas.',
     'accepted', NULL, '2026-11-18 11:00+07', '2026-11-19 12:00+07'),
    (602, 401, 2, 190000, 1, 'Saya akan mengirim ringkasan visual dan satu grafik kunjungan.',
     'rejected', 'Pemilik menerima penawaran lain.', '2026-11-18 12:00+07', '2026-11-19 12:00+07'),
    (603, 402, 2, 160000, 2, 'Saya akan membuat peta digital dengan penanda tiap lokasi.',
     'pending', NULL, '2026-11-19 10:00+07', '2026-11-19 10:00+07');

INSERT INTO orders (
    id, creation_key, buyer_id, seller_id, transaction_type, gig_id,
    title_snapshot, scope_description_snapshot, buyer_brief, category_name_snapshot,
    total_price, max_revisions_snapshot, delivery_days_snapshot,
    bank_name_snapshot, bank_account_number_snapshot, bank_account_holder_name_snapshot,
    order_date, updated_at
)
SELECT v.id, v.creation_key::uuid, 1, g.seller_id, 'direct_gig', g.id,
       g.title, g.description, v.brief, c.name,
       g.base_price, g.max_revisions, g.delivery_days,
       b.name, s.bank_account_number, s.bank_account_holder_name, v.order_date, v.order_date
FROM (VALUES
    (101, '00000000-0000-4000-8000-000000000001', 'Gunakan logo panitia dan jadwal kegiatan.',
     TIMESTAMPTZ '2026-11-18 09:00+07'),
    (102, '00000000-0000-4000-8000-000000000002', 'Gunakan palet hijau untuk poster kedua.',
     TIMESTAMPTZ '2026-11-19 09:00+07')
) AS v(id, creation_key, brief, order_date)
CROSS JOIN gigs AS g
JOIN categories AS c ON c.id = g.category_id
JOIN users AS s ON s.id = g.seller_id
JOIN banks AS b ON b.id = s.bank_id
WHERE g.id = 101;

INSERT INTO orders (
    id, creation_key, buyer_id, seller_id, transaction_type, price_offer_id,
    title_snapshot, scope_description_snapshot, seller_proposal_snapshot, category_name_snapshot,
    total_price, max_revisions_snapshot, delivery_deadline_at,
    bank_name_snapshot, bank_account_number_snapshot, bank_account_holder_name_snapshot,
    order_date, updated_at
)
SELECT 103, '00000000-0000-4000-8000-000000000003', r.buyer_id, o.seller_id, 'custom_request', o.id,
       r.title, r.description, o.proposal_note, c.name, o.offered_price, o.max_revisions,
       (r.deadline_date::timestamp + INTERVAL '1 day' - INTERVAL '1 microsecond') AT TIME ZONE 'Asia/Jakarta',
       b.name, s.bank_account_number, s.bank_account_holder_name,
       '2026-11-19 12:00+07', '2026-11-19 12:00+07'
FROM price_offers AS o
JOIN service_requests AS r ON r.id = o.service_request_id
JOIN categories AS c ON c.id = r.category_id
JOIN users AS s ON s.id = o.seller_id
JOIN banks AS b ON b.id = s.bank_id
WHERE o.id = 601;

INSERT INTO payments (id, order_id, amount, payment_method, created_at, updated_at)
SELECT id + 100, id, total_price, 'bank_transfer', order_date, order_date
FROM orders WHERE id IN (101, 102, 103);

INSERT INTO payment_proofs (
    id, payment_id, attempt_no, file_path, original_filename, mime_type, file_size,
    seller_review_status, reviewed_by_seller_id, rejection_reason, submitted_at, reviewed_at
)
VALUES
    (301, 201, 1, 'demo/sbd/bukti-101-1.png', 'bukti-101-1.png', 'image/png', 15000,
     'rejected', 2, 'Nominal bukti belum sesuai.', '2026-11-18 10:00+07', '2026-11-18 10:05+07'),
    (302, 201, 2, 'demo/sbd/bukti-101-2.png', 'bukti-101-2.png', 'image/png', 18000,
     'verified', 2, NULL, '2026-11-18 10:30+07', '2026-11-18 10:40+07'),
    (303, 202, 1, 'demo/sbd/bukti-102-1.png', 'bukti-102-1.png', 'image/png', 16000,
     'verified', 2, NULL, '2026-11-19 10:00+07', '2026-11-19 10:15+07');

UPDATE payments AS p
SET status = 'verified', verified_proof_id = b.id, verified_by_user_id = b.reviewed_by_seller_id,
    verified_at = b.reviewed_at, updated_at = b.reviewed_at
FROM payment_proofs AS b
WHERE b.payment_id = p.id AND b.id IN (302, 303);

UPDATE orders AS o
SET delivery_deadline_at = p.verified_at + make_interval(hours => o.delivery_days_snapshot * 24),
    status = 'in_progress', stage_version = 3, updated_at = p.verified_at
FROM payments AS p
WHERE p.order_id = o.id AND o.id IN (101, 102);

INSERT INTO order_deliveries (id, order_id, result_url, delivery_note, submitted_at)
VALUES
    (501, 101, 'https://example.test/hasil/poster-101', 'Poster versi pertama.', '2026-11-19 12:00+07'),
    (503, 102, 'https://example.test/hasil/poster-102', 'Poster dengan palet hijau.', '2026-11-20 10:00+07');

INSERT INTO revisions (id, order_id, revision_no, revision_note, status, requested_at, completed_at)
VALUES
    (451, 101, 1, 'Perbesar judul dan perjelas jadwal kegiatan.', 'completed',
     '2026-11-19 13:00+07', '2026-11-19 17:00+07'),
    (452, 102, 1, 'Tambahkan keterangan lokasi di bagian bawah poster.', 'requested',
     '2026-11-20 11:00+07', NULL);

INSERT INTO order_deliveries (id, order_id, revision_id, result_url, delivery_note, submitted_at)
VALUES (502, 101, 451, 'https://example.test/hasil/poster-101-r1',
        'Judul dan jadwal telah diperbarui.', '2026-11-19 17:00+07');

UPDATE orders SET status = 'completed', stage_version = 7, updated_at = '2026-11-19 18:00+07'
WHERE id = 101;
UPDATE orders SET status = 'revision', stage_version = 5, updated_at = '2026-11-20 11:00+07'
WHERE id = 102;

INSERT INTO reports (
    id, reporter_id, report_type, order_id, category, description, handled_by_admin_id,
    order_status_before_dispute, order_stage_version, created_at
)
VALUES (701, 1, 'order_complaint', 103, 'transaction_issue',
        'Pemesan meminta klarifikasi rekening tujuan sebelum pembayaran.', 1,
        'awaiting_payment', 1, '2026-11-20 08:00+07');

UPDATE orders SET status = 'disputed', stage_version = 2, updated_at = '2026-11-20 08:00+07'
WHERE id = 103;

INSERT INTO report_clarifications (id, report_id, requested_by_admin_id, recipient_user_id,
                                   question, requested_at, due_at)
VALUES
    (801, 701, 1, 3, 'Mohon konfirmasi rekening pembayaran.',
     '2026-11-20 09:00+07', '2026-11-21 09:00+07'),
    (802, 701, 1, 1, 'Mohon jelaskan perbedaan yang Anda lihat.',
     '2026-11-20 09:30+07', '2026-11-21 09:30+07');

INSERT INTO report_clarification_responses (id, clarification_id, respondent_id, response_text, submitted_at)
VALUES
    (901, 801, 3, 'Rekening tujuan masih sesuai kesepakatan.', '2026-11-20 10:00+07'),
    (902, 801, 3, 'Nama penerima pada rekening sudah saya periksa.', '2026-11-20 10:30+07');

-- Sinkronkan sequence tabel yang menerima ID eksplisit agar INSERT berikutnya aman.
SELECT setval(pg_get_serial_sequence(x.tbl, 'id'), x.last_id)
FROM (VALUES
    ('gigs', 101), ('service_requests', 402), ('price_offers', 603), ('orders', 103),
    ('payments', 203), ('payment_proofs', 303), ('revisions', 452),
    ('order_deliveries', 503), ('reports', 701), ('report_clarifications', 802),
    ('report_clarification_responses', 902)
) AS x(tbl, last_id);

COMMIT;
```

## 6.4 Query Pengujian

Pengujian dijalankan dengan `psql` pada PostgreSQL lokal 16.3 dengan database uji `gigkampus_sbd_test`. Migrasi Laravel dan `DemoSeeder` dijalankan langsung dari repositori. Konfigurasi Compose proyek menetapkan PostgreSQL 18.7. Keluaran di bawah berasal dari instance uji 16.3. Angka mengikuti kondisi awal setelah seeding.

Skrip lengkap tersedia di `docs/gigkampus_sbd_queries.sql`. Pada pgAdmin, pilih satu blok utuh. Query 1–3 ditampilkan pada **Data Output**, sedangkan Query 4–6 menampilkan `NOTICE` pada **Messages**. Blok tulis memeriksa pelanggaran yang diharapkan dan diakhiri `ROLLBACK`. Kondisi yang meleset akan memunculkan galat.

### 1. SELECT + JOIN — Daftar pesanan dan pembayaran

```sql
SELECT o.id AS order_id, o.title_snapshot AS judul,
       buyer.name AS buyer, seller.name AS seller,
       p.payment_method AS metode_bayar, o.status AS status_pesanan,
       p.status AS status_pembayaran
FROM public.orders AS o
INNER JOIN public.users AS buyer ON buyer.id = o.buyer_id
INNER JOIN public.users AS seller ON seller.id = o.seller_id
LEFT JOIN public.payments AS p ON p.order_id = o.id
ORDER BY o.id;
```

[PLACEHOLDER GAMBAR: Screenshot Hasil Eksekusi Query 1 di pgAdmin]

Dua `INNER JOIN` memperoleh nama Buyer dan Seller dari `users`. `LEFT JOIN` mempertahankan pesanan jika pembayaran belum tersedia pada himpunan yang dibaca. Uji menghasilkan **16 baris**. Hasil representatif ditampilkan di bawah.

| order_id | judul | buyer | seller | metode_bayar | status_pesanan | status_pembayaran |
| --- | --- | --- | --- | --- | --- | --- |
| 1 | Desain Poster Acara Kampus | Pembeli Demo | Desainer Demo | `qris` | `awaiting_payment` | `pending` |
| 2 | Desain Poster Acara Kampus | Pembeli Demo | Desainer Demo | `bank_transfer` | `awaiting_validation` | `pending` |
| 7 | Desain Poster Acara Kampus | Pembeli Demo | Desainer Demo | `bank_transfer` | `completed` | `verified` |
| 13 | Olah Data Survei Perpustakaan | Pembeli Demo | Analis Demo | `bank_transfer` | `completed` | `verified` |
| 16 | Desain Poster Pameran Kampus | Pembeli Demo | Desainer Demo | `bank_transfer` | `delivered` | `verified` |

### 2. Agregasi — Jumlah pesanan dan nilai per Seller

```sql
SELECT seller.id AS seller_id, seller.name AS seller,
       COUNT(*) AS jumlah_pesanan, SUM(o.total_price) AS total_nilai_pesanan
FROM public.orders AS o
INNER JOIN public.users AS seller ON seller.id = o.seller_id
GROUP BY seller.id, seller.name
ORDER BY total_nilai_pesanan DESC, seller.id;
```

[PLACEHOLDER GAMBAR: Screenshot Hasil Eksekusi Query 2 di pgAdmin]

`COUNT(*)` menghitung pesanan dan `SUM(o.total_price)` menjumlahkan nominal yang disepakati. `GROUP BY` mengelompokkan hasil menurut Seller. Perhitungan mencakup semua status pesanan. Total tersebut adalah nilai pesanan tercatat, termasuk pesanan yang pembayarannya belum disahkan atau yang sudah dibatalkan.

| seller_id | seller | jumlah_pesanan | total_nilai_pesanan (Rp) |
| --- | --- | --- | --- |
| 2 | Desainer Demo | 15 | 2.250.000 |
| 3 | Analis Demo | 1 | 180.000 |

### 3. Subquery — Seller dengan nilai pesanan di atas rata-rata

```sql
WITH total_seller AS (
    SELECT seller_id, SUM(total_price) AS total_nilai_pesanan
    FROM public.orders
    GROUP BY seller_id
)
SELECT seller.name AS seller, t.total_nilai_pesanan,
       (SELECT ROUND(AVG(total_nilai_pesanan), 2) FROM total_seller) AS rata_rata
FROM total_seller AS t
INNER JOIN public.users AS seller ON seller.id = t.seller_id
WHERE t.total_nilai_pesanan > (SELECT AVG(total_nilai_pesanan) FROM total_seller)
ORDER BY t.total_nilai_pesanan DESC, seller.id;
```

[PLACEHOLDER GAMBAR: Screenshot Hasil Eksekusi Query 3 di pgAdmin]

CTE `total_seller` menghitung total untuk setiap Seller yang memiliki pesanan. Subquery menghitung rata-rata dari dua total tersebut. Query utama menghasilkan **satu baris**, yaitu Desainer Demo dengan Rp2.250.000, melampaui rata-rata Rp1.215.000,00.

### 4. UPDATE — Perlindungan snapshot harga

```sql
BEGIN;
DO $uji$
DECLARE
    target_id bigint;
    kode text;
    pesan text;
BEGIN
    SELECT id INTO STRICT target_id
    FROM public.orders
    WHERE creation_key = '00000000-0000-4000-8000-000000000001';

    BEGIN
        UPDATE public.orders
        SET total_price = total_price + 1
        WHERE id = target_id;
        RAISE EXCEPTION 'Uji 4 gagal: UPDATE snapshot diterima.';
    EXCEPTION WHEN check_violation THEN
        GET STACKED DIAGNOSTICS kode = RETURNED_SQLSTATE, pesan = MESSAGE_TEXT;
        IF pesan <> 'orders record contains immutable fields' THEN RAISE; END IF;
        RAISE NOTICE 'Uji 4 | SQLSTATE % | %', kode, pesan;
    END;
END
$uji$;
ROLLBACK;
```

[PLACEHOLDER GAMBAR: Screenshot Hasil Eksekusi Query 4 di pgAdmin]

Percobaan menaikkan `orders.total_price` sebesar Rp1 pada pesanan demo 1 ditolak oleh `orders_snapshot_immutable`. Blok menampilkan `Uji 4 | SQLSTATE 23514 | orders record contains immutable fields`. Total pesanan tetap Rp150.000.

### 5. DELETE — Integritas referensial kategori

```sql
BEGIN;
DO $uji$
DECLARE
    target_id bigint;
    kode text;
    pesan text;
    nama_constraint text;
BEGIN
    SELECT g.category_id INTO STRICT target_id
    FROM public.orders AS o
    INNER JOIN public.gigs AS g ON g.id = o.gig_id
    WHERE o.creation_key = '00000000-0000-4000-8000-000000000001';

    BEGIN
        DELETE FROM public.categories WHERE id = target_id;
        RAISE EXCEPTION 'Uji 5 gagal: DELETE kategori diterima.';
    EXCEPTION WHEN foreign_key_violation THEN
        GET STACKED DIAGNOSTICS kode = RETURNED_SQLSTATE, pesan = MESSAGE_TEXT,
            nama_constraint = CONSTRAINT_NAME;
        RAISE NOTICE 'Uji 5 | SQLSTATE % | % | %', kode, nama_constraint, pesan;
    END;
END
$uji$;
ROLLBACK;
```

[PLACEHOLDER GAMBAR: Screenshot Hasil Eksekusi Query 5 di pgAdmin]

Query memilih kategori Gig yang dipakai pesanan demo 1, lalu mencoba menghapus baris induknya. PostgreSQL menolak penghapusan dengan SQLSTATE `23503` pada `gigs_category_id_fkey`. Pesan yang muncul adalah `update or delete on table "categories" violates foreign key constraint "gigs_category_id_fkey" on table "gigs"`. Baris kategori tetap tersedia.

### 6. INSERT — Keunikan email lintas tabel

```sql
BEGIN;
DO $uji$
DECLARE
    demo_hash varchar(255);
    email_uji varchar(254) := 'uji-sbd-lintas-tabel@apps.ipb.ac.id';
    kode text;
    pesan text;
    nama_constraint text;
BEGIN
    SELECT password_hash INTO STRICT demo_hash
    FROM public.admins WHERE email = 'admin@gigkampus.test';

    INSERT INTO public.admins (id, name, email, password_hash)
    SELECT LEAST(COALESCE(MIN(id), 0), 0) - 1, 'Admin Uji SBD', email_uji, demo_hash
    FROM public.admins;

    BEGIN
        INSERT INTO public.users (id, name, email, password_hash, phone_number)
        SELECT LEAST(COALESCE(MIN(id), 0), 0) - 1, 'Mahasiswa Uji SBD',
               upper(email_uji), demo_hash, '+620000000000'
        FROM public.users;
        RAISE EXCEPTION 'Uji 6 gagal: INSERT email lintas tabel diterima.';
    EXCEPTION WHEN unique_violation THEN
        GET STACKED DIAGNOSTICS kode = RETURNED_SQLSTATE, pesan = MESSAGE_TEXT,
            nama_constraint = CONSTRAINT_NAME;
        IF nama_constraint <> 'gigkampus_global_email_unique' THEN RAISE; END IF;
        RAISE NOTICE 'Uji 6 | SQLSTATE % | % | %', kode, nama_constraint, pesan;
    END;
END
$uji$;
ROLLBACK;
```

[PLACEHOLDER GAMBAR: Screenshot Hasil Eksekusi Query 6 di pgAdmin]

Blok menyisipkan Admin sementara dengan email berformat kampus, lalu mencoba email yang sama dengan huruf kapital pada `users`. Trigger menormalkan nilai tersebut sebelum pencarian. Output yang dihasilkan adalah `Uji 6 | SQLSTATE 23505 | gigkampus_global_email_unique | Email is already registered`. `ROLLBACK` membatalkan Admin sementara. ID eksplisit digunakan pada uji ini agar sequence kedua tabel tidak bertambah.

# BAB 7 — PENUTUP

## 7.1 Kesimpulan

1. ERD GigKampus mencakup 21 entitas bisnis dengan 56 FK. Hubungan antara Seller dan Permintaan Jasa diselesaikan melalui `price_offers`. Buyer dan Seller merujuk pada akun mahasiswa sesuai perannya pada setiap relasi.
2. Analisis mengidentifikasi 24 kelompok FD bernomor pada dua kasus, terdiri atas 10 pada kasus Direct Gig dan 14 pada kasus Permintaan Jasa dan klarifikasi. Tujuh FD tingkat entitas disajikan terpisah untuk tabel pendukung.
3. Normalisasi dari UNF melalui 1NF, 2NF, dan 3NF memisahkan kelompok berulang, dependensi parsial, dan dependensi transitif utama. Dekomposisi menghasilkan inventaris 21 tabel bisnis pada rancangan 3NF dengan pengecualian fisik yang didokumentasikan.
4. Snapshot kontrak dan tujuan pembayaran, nama pengajuan KTM, nominal pembayaran, serta data tahap sengketa dipertahankan untuk audit. FK komposit menyamakan nominal pembayaran dengan harga kesepakatan.
5. Implementasi PostgreSQL memuat PK, FK `RESTRICT`, `NOT NULL`, `UNIQUE`, `DEFAULT`, `CHECK`, dan 13 indeks unik parsial untuk aturan keunikan yang berlaku pada status atau kondisi tertentu.
6. Katalog mencatat 73 trigger buatan migrasi dan 14 function. Enam skenario SQL pada PostgreSQL lokal menghasilkan 16 baris pesanan, dua kelompok Seller, satu Seller di atas rata-rata, serta tiga penolakan integritas yang diharapkan pada `UPDATE`, `DELETE`, dan `INSERT`.

## 7.2 Saran

1. Evaluasi indeks GIN untuk pencarian katalog saat volumenya meningkat. Gunakan `tsvector` untuk pencarian leksikal atau `pg_trgm` untuk pencarian kemiripan judul. Bandingkan rencana dan waktu query dengan `EXPLAIN (ANALYZE, BUFFERS)`.
2. Evaluasi partisi waktu pada `audit_logs` dan `notifications` setelah pola pertumbuhan terukur. Perhitungkan dampak kunci partisi PostgreSQL terhadap PK `id`, indeks, serta kompatibilitas migrasi.
3. Pertimbangkan penyimpanan cache dan sesi terpusat untuk penerapan Laravel multi-instance, dengan PostgreSQL tetap menyimpan transaksi dan jejak bisnis.
4. Tetapkan retensi dan pengarsipan bukti, notifikasi, dan catatan audit berdasarkan umur data, kebutuhan penyelesaian sengketa, dan pembatasan akses. Uji integritas arsip dan pemulihannya pada instance terpisah.
5. Pantau statistik query dan pertumbuhan indeks melalui `pg_stat_statements` dan katalog statistik PostgreSQL. Gunakan beban pencarian, inbox, dan penanganan laporan sebagai dasar penyesuaian indeks.

# LAMPIRAN

## Lampiran 1. Repository Proyek

[Repository GigKampus](https://github.com/RAFIFEFZET/GigKampus)

- Migrasi skema PostgreSQL berada di `database/migrations/`.
- Fixture sintetis didefinisikan di `database/seeders/DemoSeeder.php`.
- Rancangan awal dan petunjuk lingkungan demo tersedia pada `ERD_ARCHITECTURE.md` dan `README.md`.
- Skrip query pengujian tersedia di `docs/gigkampus_sbd_queries.sql`.

## Lampiran 2. Link Website

[Isi tautan deployment jika tersedia — Demo Lokal: http://localhost:8000]

## Lampiran 3. Tangkapan Layar

- [PLACEHOLDER: Tangkapan layar penuh ERD GigKampus dengan 21 entitas bisnis]
- [PLACEHOLDER: Tangkapan layar penuh struktur 21 tabel bisnis pada pgAdmin]
