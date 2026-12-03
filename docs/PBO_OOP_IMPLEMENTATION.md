# Implementasi PBO di GigKampus

Nomor baris mengikuti working tree saat audit. Setiap cuplikan terhubung ke file sumber dan baris awalnya. Contoh mencakup Panel Admin, model akun, checkout, dan antrean OCR.

## 1. Class, object, dan pemisahan tanggung jawab

`Order` adalah class yang mendefinisikan relasi, tipe atribut, dan perilaku pesanan. `$order` pada iterasi Blade adalah satu instance hasil query Eloquent. `$order->reference()` menghasilkan nomor berdasarkan ID dan tahun WIB milik objek tersebut. Alur pembacaan di Admin berjalan dari route view ke Livewire `Orders\Index`, lalu ke `OrderQuery::listing()` dan objek `Order` yang dirender. [verification.php](../routes/verification.php#L33), [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L42), [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L16), [orders/index.blade.php](../resources/views/livewire/admin/orders/index.blade.php#L27).

| Folder di `app/` | Deklarasi | Tanggung jawab |
| --- | --- | --- |
| `Models/`, `Models/Concerns/` | 22 class, 3 trait | Model Eloquent untuk persistensi, relasi, cast, dan perilaku domain. Contoh `Order`, `User`, `Admin`, dan `KtmVerificationRequest`. [Order.php](../app/Models/Order.php#L21), [User.php](../app/Models/User.php#L13) |
| `Livewire/` | 14 class, 1 trait | State, render, dan aksi reaktif untuk Admin, Chat, Inbox, KTM, Orders, Reports, dan badge komunikasi. [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L13), [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L11) |
| `Http/Controllers/` | 23 class | Titik masuk HTTP, otorisasi, validasi, respons, dan delegasi. Mencakup controller Admin dan subfolder Catalog, Identity, serta Orders. [AdminKtmController.php](../app/Http/Controllers/AdminKtmController.php#L13), [CheckoutController.php](../app/Http/Controllers/Orders/CheckoutController.php#L20) |
| `Services/` | 36 class | Query dan orkestrasi bisnis. Ada 17 class langsung di folder ini, 8 di `Services/Admin/` dan 11 di `Services/Orders/`. [KtmVerification.php](../app/Services/KtmVerification.php#L16), [AuditQuery.php](../app/Services/Admin/AuditQuery.php#L11), [DirectCheckoutService.php](../app/Services/Orders/DirectCheckoutService.php#L14) |
| `Policies/` | 8 class | Otorisasi ChatRoom, Gig, pengajuan KTM, Order, PriceOffer, Report, berkas QRIS, dan ServiceRequest. [OrderPolicy.php](../app/Policies/OrderPolicy.php#L11), [QrisFilePolicy.php](../app/Policies/QrisFilePolicy.php#L8) |
| `Jobs/` | 1 class | `ProcessKtmOcr` memproses kandidat NIM di antrean `ocr`. [ProcessKtmOcr.php](../app/Jobs/ProcessKtmOcr.php#L15) |
| `Enums/` | 18 enum | Nilai bertipe untuk status, aktor, jenis transaksi/laporan, metode pembayaran, dan jenis pesan. [OrderStatus.php](../app/Enums/OrderStatus.php#L5), [PaymentMethod.php](../app/Enums/PaymentMethod.php#L5) |
| `Contracts/` | 2 interface | Kapabilitas pembeli dan penjual. [BuyerInterface.php](../app/Contracts/BuyerInterface.php#L8), [SellerInterface.php](../app/Contracts/SellerInterface.php#L8) |
| `Events/` | 2 class | `ChatChanged` dan `NotificationChanged` menyiarkan sinyal pembaruan lewat kanal privat. [ChatChanged.php](../app/Events/ChatChanged.php#L9), [NotificationChanged.php](../app/Events/NotificationChanged.php#L10) |
| `Actions/Fortify/` | 2 class | `CreateNewUser` dan `UpdateUserPassword` memenuhi kontrak Fortify. [CreateNewUser.php](../app/Actions/Fortify/CreateNewUser.php#L18), [UpdateUserPassword.php](../app/Actions/Fortify/UpdateUserPassword.php#L15) |
| `Casts/`, `Rules/`, `Support/` | 3 class | `WholeRupiah` untuk nominal, `PasswordText` untuk aturan kata sandi, dan `StudentPhone` untuk penanganan nomor telepon mahasiswa. [WholeRupiah.php](../app/Casts/WholeRupiah.php#L12), [PasswordText.php](../app/Rules/PasswordText.php#L9), [StudentPhone.php](../app/Support/StudentPhone.php#L5) |
| `Exceptions/`, `Providers/` | 3 class | `CheckoutConflict` dan `StaleOffer` mewakili kegagalan alur. `AppServiceProvider` mendaftarkan Gate dan integrasi Fortify. [CheckoutConflict.php](../app/Exceptions/CheckoutConflict.php#L7), [StaleOffer.php](../app/Exceptions/StaleOffer.php#L7), [AppServiceProvider.php](../app/Providers/AppServiceProvider.php#L14) |

Jumlahnya **114 class**, termasuk **2 abstract class** dan **36 class service**, ditambah **4 trait**, **2 interface**, dan **18 enum**. Inventaris `app/` tidak menemukan class DTO khusus. Contoh struktur data yang diteruskan adalah array dari `Dashboard::overview()`, model Eloquent, builder, dan paginator. [Dashboard.php](../app/Services/Admin/Dashboard.php#L32), [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L16), [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L93).

[`app/Models/Order.php`](../app/Models/Order.php#L137), baris 137–145.

```php
    public function reference(): string
    {
        return '#ORD-'.$this->order_date->timezone('Asia/Jakarta')->year.'-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT);
    }

    public function hasSeller(User $user): bool
    {
        return $user->hasId($this->seller_id);
    }
```

Pada dashboard, controller memilih respons, service menyiapkan data, dan Blade menampilkan KPI. Pada Kategori, `CategoryQuery` menangani pembacaan dan `AdminCategoryController` menangani validasi serta transaksi mutasi. [Dashboard.php](../app/Services/Admin/Dashboard.php#L32), [dashboard.blade.php](../resources/views/pages/admin/dashboard.blade.php#L11), [CategoryQuery.php](../app/Services/Admin/CategoryQuery.php#L10), [AdminCategoryController.php](../app/Http/Controllers/AdminCategoryController.php#L23).

[`app/Http/Controllers/AdminDashboardController.php`](../app/Http/Controllers/AdminDashboardController.php#L9), baris 9–15.

```php
class AdminDashboardController extends Controller
{
    public function __invoke(Request $request, Dashboard $dashboard): View
    {
        return view('pages.admin.dashboard', $dashboard->overview($request->user('admin')));
    }
}
```

## 2. Enkapsulasi

- **`public`** menyediakan API pemanggil seperti `Order::reference()` dan `ModerationService::apply()`. **`protected`** memberi ruang bagi class dan turunannya, misalnya `User::casts()` dan `Notifications::recipient()`. **`private`** menyimpan detail di dalam class yang mendeklarasikannya, seperti `AuditQuery::publicState()` dan `ModerationService::moderateGig()`. [Order.php](../app/Models/Order.php#L137), [User.php](../app/Models/User.php#L38), [Notifications.php](../app/Livewire/Inbox/Notifications.php#L43), [AuditQuery.php](../app/Services/Admin/AuditQuery.php#L75), [ModerationService.php](../app/Services/ModerationService.php#L62).
- **`$fillable`** mendefinisikan daftar atribut untuk pengisian massal. Pada `User` isinya `name`, `phone_number`, dan `bio`. Alur persetujuan KTM memakai `forceFill()` untuk mengisi `nim` dan `is_verified` secara eksplisit. **`$hidden`** menyaring atribut saat model diserialisasi ke array/JSON. Konfigurasi cast yang biasa disebut **`$casts`** ditulis dengan **`protected function casts(): array`** pada model proyek, misalnya boolean di `User`, serta enum status dan `WholeRupiah` untuk total di `Order`. [User.php](../app/Models/User.php#L24), [KtmVerification.php](../app/Services/KtmVerification.php#L56), [Order.php](../app/Models/Order.php#L36).
- **Batas service.** `App\Livewire\Admin\Moderation\Index::apply()` memeriksa target dan aksi, lalu memanggil `ModerationService::apply()`. Service memvalidasi alasan, membuka transaksi, mengunci record melalui method internal, mengubah state, menulis audit, dan membuat notifikasi. Pada review KTM, controller memvalidasi input HTTP, sementara `KtmVerification::review()` menjaga kondisi status dan konsistensi data saat mutasi. [Moderation/Index.php](../app/Livewire/Admin/Moderation/Index.php#L114), [ModerationService.php](../app/Services/ModerationService.php#L34), [AdminKtmController.php](../app/Http/Controllers/AdminKtmController.php#L42), [KtmVerification.php](../app/Services/KtmVerification.php#L56).

[`app/Models/User.php`](../app/Models/User.php#L24), baris 24–36.

```php
    protected $fillable = ['name', 'phone_number', 'bio'];

    protected $hidden = [
        'password_hash',
        'email',
        'phone_number',
        'nim',
        'bank_id',
        'bank_account_number',
        'bank_account_holder_name',
        'qris_image_path',
        'qris_holder_name',
    ];
```

[`app/Services/ModerationService.php`](../app/Services/ModerationService.php#L32), baris 32–44.

```php
    public function __construct(private readonly RequestBoard $requests) {}

    public function apply(Admin $admin, string $action, int $targetId, string $reason, ?Report $report = null): void
    {
        $reason = Str::trim($reason);
        $minimum = $action === 'hide_review' ? 5 : 1;
        Validator::make(compact('action', 'reason'), [
            'action' => ['required', Rule::in(array_keys(self::ACTION_LABELS))],
            'reason' => ['required', 'string', 'between:'.$minimum.',1000', 'not_regex:/\x00/'],
        ], [
            'reason.required' => 'Isi alasan tindakan moderasi.',
            'reason.between' => "Alasan moderasi harus {$minimum}–1.000 karakter.",
        ])->validate();
```

## 3. Pewarisan

| Hierarki | Perilaku yang diwarisi dan penyesuaian |
| --- | --- |
| `Order extends Model` | Menggunakan API Eloquent seperti `query()`, `saveOrFail()` dan method pembentuk relasi `belongsTo()`, `hasMany()`, serta `hasOne()`. `Order` memasok `$table`, nilai awal `$attributes`, `casts()`, dan mengganti konstanta `CREATED_AT` menjadi `order_date`. `reference()` adalah perilaku domain tambahan. [Order.php](../app/Models/Order.php#L21), [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L20) |
| `User` dan `Admin` → `BaseAccount` → `Illuminate\Foundation\Auth\User` (diimpor sebagai `Authenticatable`) | Kedua akun mewarisi `hasId()`, kolom password `password_hash`, konfigurasi token, dan format timestamp. `Admin` memakai cast dan `$hidden` dari kelas dasar. `User` mengganti `$hidden` serta meng-override `casts()` dengan menyertakan `parent::casts()`. Kedua subclass menetapkan tabelnya masing-masing. [BaseAccount.php](../app/Models/BaseAccount.php#L6), [User.php](../app/Models/User.php#L13), [Admin.php](../app/Models/Admin.php#L7) |
| `App\Livewire\Admin\Orders\Index extends Component` | Memakai siklus hidup Livewire dan mendefinisikan `render()` untuk view yang sesuai. API pagination berasal dari `WithPagination` melalui trait tabel. Untuk pewarisan antarkelas aplikasi, `AdminNotifications extends Notifications` meng-override `render()`, `recipient()`, `markRead()`, dan `markAllRead()`. [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L13), [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L11), [AdminNotifications.php](../app/Livewire/Inbox/AdminNotifications.php#L12) |
| `AdminDashboardController extends Controller` | `Controller` merupakan abstract class lokal kosong. `__invoke()` didefinisikan di kelas konkret dan dipetakan sebagai action route. `AuthenticationController` adalah contoh controller yang berdiri sendiri. [Controller.php](../app/Http/Controllers/Controller.php#L5), [AdminDashboardController.php](../app/Http/Controllers/AdminDashboardController.php#L9), [verification.php](../routes/verification.php#L21), [AuthenticationController.php](../app/Http/Controllers/Identity/AuthenticationController.php#L16) |

Audit deklarasi `app/` tidak menemukan subclass `FormRequest`. Contoh validasi yang ada ialah `$request->validate()` di controller dan `Validator::make()` di service. [AdminKtmController.php](../app/Http/Controllers/AdminKtmController.php#L42), [ModerationService.php](../app/Services/ModerationService.php#L34).

[`app/Models/BaseAccount.php`](../app/Models/BaseAccount.php#L8), baris 8–22.

```php
abstract class BaseAccount extends Authenticatable
{
    use HasPreciseTimestamps;

    protected $authPasswordName = 'password_hash';

    protected $rememberTokenName = null;

    protected $hidden = ['password_hash'];

    protected function casts(): array
    {
        return [
            'password_hash' => 'hashed',
            'created_at' => 'immutable_datetime',
```

[`app/Models/User.php`](../app/Models/User.php#L38), baris 38–47.

```php
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'is_verified' => 'boolean',
            'is_suspended' => 'boolean',
            'bank_id' => 'integer',
            'bank_account_number' => 'string',
        ];
    }
```

## 4. Abstraksi

### Seluruh interface, abstract class, dan trait lokal

| Jenis dan nama | Kontrak atau perilaku yang dirangkum |
| --- | --- |
| Interface `BuyerInterface` | `canCreateNewTransaction()`, `canBuyGig()`, dan `canAccessExistingOrder()` menyatakan kapabilitas pembeli. `User` mengimplementasikannya, dengan `canBuyGig()` dipasok oleh `HasBuyerCapabilities`. [BuyerInterface.php](../app/Contracts/BuyerInterface.php#L8), [User.php](../app/Models/User.php#L109), [HasBuyerCapabilities.php](../app/Models/Concerns/HasBuyerCapabilities.php#L35) |
| Interface `SellerInterface` | `hasCompletePaymentMethod()`, `canPublishGig()`, dan `canSubmitPriceOffer()` menyatakan kapabilitas penjual. `HasSellerCapabilities` memasok implementasinya kepada `User`. [SellerInterface.php](../app/Contracts/SellerInterface.php#L8), [HasSellerCapabilities.php](../app/Models/Concerns/HasSellerCapabilities.php#L53), [User.php](../app/Models/User.php#L13) |
| Abstract class `BaseAccount` | Memusatkan konfigurasi autentikasi, cast bersama, dan pemeriksaan ID untuk dua jenis akun. [BaseAccount.php](../app/Models/BaseAccount.php#L8) |
| Abstract class `Controller` | Menyediakan kelas induk lokal bagi sejumlah controller HTTP. Badan kelas kosong dan action ada pada kelas konkret. [Controller.php](../app/Http/Controllers/Controller.php#L5) |
| Trait `HasBuyerCapabilities` | Mengelompokkan relasi pembeli seperti `buyerOrders()` dan `serviceRequests()`, serta pemeriksaan `canBuyGig()`. [HasBuyerCapabilities.php](../app/Models/Concerns/HasBuyerCapabilities.php#L13) |
| Trait `HasSellerCapabilities` | Mengelompokkan relasi penjual serta aturan profil pembayaran, publikasi Gig, dan penawaran. [HasSellerCapabilities.php](../app/Models/Concerns/HasSellerCapabilities.php#L14) |
| Trait `HasPreciseTimestamps` | Memakai `$dateFormat` bersama agar penulisan `TIMESTAMPTZ` mempertahankan offset dan mikrodetik. Dipakai antara lain oleh `BaseAccount`, `Order`, dan `AuditLog`. [HasPreciseTimestamps.php](../app/Models/Concerns/HasPreciseTimestamps.php#L5), [BaseAccount.php](../app/Models/BaseAccount.php#L8), [Order.php](../app/Models/Order.php#L21), [AuditLog.php](../app/Models/AuditLog.php#L10) |
| Trait `InteractsWithAdminTable` | Menyatukan pemeriksaan guard, state URL, reset filter, kolom urut yang diizinkan, dan pagination. Komponen wajib menyediakan `sortableFields()` dan `filterDefaults()`, serta dapat mengganti `defaultSortDirection()`. [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L11) |

**Service layer.** `KtmReviewQuery::listing()`, `OrderQuery::listing()`, dan `AuditQuery::listing()` memberi komponen builder sesuai kebutuhan halaman agar algoritme sorting dan pagination bisa dipakai bersama. `AuditQuery::changes()` mengembalikan JSON yang sudah diproyeksikan untuk tampilan. `KtmOcrService::candidates()` menyembunyikan detail pemanggilan OCR di balik API kandidat NIM. [KtmReviewQuery.php](../app/Services/Admin/KtmReviewQuery.php#L14), [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L16), [AuditQuery.php](../app/Services/Admin/AuditQuery.php#L59), [KtmOcrService.php](../app/Services/KtmOcrService.php#L18).

[`app/Contracts/BuyerInterface.php`](../app/Contracts/BuyerInterface.php#L8), baris 8–15.

```php
interface BuyerInterface
{
    public function canCreateNewTransaction(): bool;

    public function canBuyGig(Gig $gig): bool;

    public function canAccessExistingOrder(Order $order): bool;
}
```

[`app/Livewire/Admin/Concerns/InteractsWithAdminTable.php`](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L24), baris 24–38.

```php
    #[Url]
    public int $perPage = 10;

    abstract protected function sortableFields(): array;

    abstract protected function filterDefaults(): array;

    protected function defaultSortDirection(): string
    {
        return 'desc';
    }

    public function bootInteractsWithAdminTable(): void
    {
        abort_unless(auth('admin')->check(), 403);
```

## 5. Polimorfisme

**Override antarkelas.** `Notifications::markRead()` memanggil `$this->recipient()`. Pada objek `AdminNotifications`, PHP memilih override `recipient(): Admin` yang menggunakan guard `admin`. Tipe kembaliannya lebih spesifik dibanding `User|Admin` pada induk. Override aksi baca menggunakan implementasi induk dan menyesuaikan halaman saat filter belum dibaca aktif. [Notifications.php](../app/Livewire/Inbox/Notifications.php#L18), [Notifications::recipient()](../app/Livewire/Inbox/Notifications.php#L43), [AdminNotifications.php](../app/Livewire/Inbox/AdminNotifications.php#L32).

[`app/Livewire/Inbox/AdminNotifications.php`](../app/Livewire/Inbox/AdminNotifications.php#L32), baris 32–46.

```php
    public function markRead(int $id): void
    {
        parent::markRead($id);
        if ($this->readStatus === 'unread' && $this->getPage() > 1) {
            $this->resetPage();
        }
    }

    public function markAllRead(): void
    {
        parent::markAllRead();
        if ($this->readStatus === 'unread') {
            $this->resetPage();
        }
    }
```

**Hook pada trait.** Algoritme `effectiveSortField()` dan `tablePage()` memakai hook yang disediakan oleh objek komponen. Query konkret dipilih melalui `render()` masing-masing komponen. [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L79).

| Komponen | Service query | Urutan awal dan filter khas |
| --- | --- | --- |
| `App\Livewire\Admin\Ktm\Queue` | `KtmReviewQuery` | `submitted_at desc`, status dan tanggal pengajuan. [Queue.php](../app/Livewire/Admin/Ktm/Queue.php#L24) |
| `App\Livewire\Admin\Categories\Index` | `CategoryQuery` | `name asc`, filter status dan opsi sort jumlah relasi. [Index.php](../app/Livewire/Admin/Categories/Index.php#L18) |
| `App\Livewire\Admin\Reports\Queue` | `ReportQueue` | `created_at asc`, berubah menjadi `decided_at desc` pada riwayat. Filter jenis, kategori, status, penangan, dan tanggal. [Queue.php](../app/Livewire/Admin/Reports/Queue.php#L37) |
| `App\Livewire\Admin\Moderation\Index` | `ModerationTable` | `id desc`, pilihan kolom dan filter mengikuti tab. [Index.php](../app/Livewire/Admin/Moderation/Index.php#L68), [ModerationTable.php](../app/Services/Admin/ModerationTable.php#L36) |
| `App\Livewire\Inbox\AdminNotifications` | `NotificationQuery` | `created_at desc`, filter status baca dan jenis. [AdminNotifications.php](../app/Livewire/Inbox/AdminNotifications.php#L16) |
| `App\Livewire\Admin\Orders\Index` | `OrderQuery` | `order_date desc`, filter status, jenis transaksi, pembayaran, refund, dan metode bayar. [Index.php](../app/Livewire/Admin/Orders/Index.php#L17) |
| `App\Livewire\Admin\Audit\Index` | `AuditQuery` | `occurred_at desc`, filter tipe pelaku, entitas, tindakan, ID pesanan, dan tanggal. [Index.php](../app/Livewire/Admin/Audit/Index.php#L17) |

[`app/Livewire/Admin/Reports/Queue.php`](../app/Livewire/Admin/Reports/Queue.php#L37), baris 37–47.

```php
    protected function sortableFields(): array
    {
        $date = $this->filter === 'history' ? 'decided_at' : 'created_at';

        return [$date, 'id', 'report_type', 'category', 'status', 'created_at'];
    }

    protected function defaultSortDirection(): string
    {
        return $this->filter === 'history' ? 'desc' : 'asc';
    }
```

**Pemilihan berdasarkan kontrak di framework.** Gate memanggil ability `view` pada policy sesuai model. `KtmVerificationRequestPolicy::view()` memeriksa admin atau pemilik. `OrderPolicy::view()` memeriksa peserta atau komplain pending yang ditangani admin. Dua provider autentikasi memuat model akun berbeda melalui guard masing-masing, dan model-model tersebut memakai implementasi autentikasi dari hierarki yang sama. [PrivateFileController.php](../app/Http/Controllers/PrivateFileController.php#L34), [KtmVerificationRequestPolicy.php](../app/Policies/KtmVerificationRequestPolicy.php#L11), [OrderPolicy.php](../app/Policies/OrderPolicy.php#L13), [auth.php](../config/auth.php#L41).

`ChatChanged` dan `NotificationChanged` sama-sama mengimplementasikan `ShouldBroadcast` dan `ShouldDispatchAfterCommit`, dengan kanal dan payload masing-masing pada `broadcastOn()` dan `broadcastWith()`. `ProcessKtmOcr` adalah satu-satunya job lokal, memakai `ShouldQueue` sebagai interface penanda dan `Queueable` sebagai trait framework. Dua interface peran lokal sama-sama diimplementasikan oleh satu class, `User`. Untuk mendemokan implementasi yang berbeda, gunakan override inbox atau hook tabel. [ChatChanged.php](../app/Events/ChatChanged.php#L9), [NotificationChanged.php](../app/Events/NotificationChanged.php#L10), [ProcessKtmOcr.php](../app/Jobs/ProcessKtmOcr.php#L15), [User.php](../app/Models/User.php#L13).

## 6. Komposisi, agregasi, dan dependency injection

- **Komposisi sebagai kepemilikan domain.** `Order::deliveries()` ialah `hasMany` dan `OrderDelivery::order()` ialah `belongsTo`. Pengiriman hasil wajib punya `order_id` yang menunjuk pesanan. Foreign key memakai `ON DELETE RESTRICT`, sehingga keberadaan detail mencegah penghapusan pesanan melalui aturan tersebut. `Order::payment()` ialah `hasOne` dan `Payment::order()` memberi arah balik. [Order.php](../app/Models/Order.php#L87), [OrderDelivery.php](../app/Models/OrderDelivery.php#L27), [Payment.php](../app/Models/Payment.php#L50), [migrasi pembayaran dan pekerjaan](../database/migrations/0001_01_01_000005_create_gigkampus_payments_and_work_tables.php#L137).
- **Agregasi sebagai asosiasi objek yang dapat dipakai bersama.** `Order::buyer()` dan `Order::seller()` merujuk ke objek `User` lewat foreign key berbeda. Satu akun bisa terkait dengan banyak pesanan melalui `HasBuyerCapabilities::buyerOrders()` dan `HasSellerCapabilities::sellerOrders()`. `User::bank()` mengaitkan akun dengan data referensi `Bank`. Kardinalitas ORM sendiri belum menentukan kepemilikan objek. [Order.php](../app/Models/Order.php#L62), [HasBuyerCapabilities.php](../app/Models/Concerns/HasBuyerCapabilities.php#L15), [HasSellerCapabilities.php](../app/Models/Concerns/HasSellerCapabilities.php#L26), [User.php](../app/Models/User.php#L49).
- **Injeksi method.** Laravel memasok `Dashboard` ke `AdminDashboardController::__invoke()`, `KtmReviewQuery` ke `AdminKtmController::show()`, dan `KtmOcrService` ke `ProcessKtmOcr::handle()`. Livewire juga menerima `Dashboard` di sidebar, `KtmReviewQuery` di antrean KTM, `OrderQuery` di tabel pesanan, serta `AuditQuery` di tabel audit melalui `render()`. Inbox Admin memperoleh `NotificationQuery` dengan resolusi eksplisit `app(NotificationQuery::class)`. [AdminDashboardController.php](../app/Http/Controllers/AdminDashboardController.php#L11), [AdminKtmController.php](../app/Http/Controllers/AdminKtmController.php#L20), [ProcessKtmOcr.php](../app/Jobs/ProcessKtmOcr.php#L30), [Sidebar.php](../app/Livewire/Admin/Sidebar.php#L33), [Ktm/Queue.php](../app/Livewire/Admin/Ktm/Queue.php#L34), [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L42), [Audit/Index.php](../app/Livewire/Admin/Audit/Index.php#L45), [AdminNotifications.php](../app/Livewire/Inbox/AdminNotifications.php#L48).
- **Injeksi konstruktor dan komposisi service.** `CheckoutController` menerima `DirectCheckoutService`, `OfferAcceptanceService`, dan `CheckoutOrder`. Dua service pertama juga menerima `CheckoutOrder` untuk alur yang berbeda. `private readonly` membatasi akses dan penggantian referensi setelah inisialisasi. [CheckoutController.php](../app/Http/Controllers/Orders/CheckoutController.php#L20), [DirectCheckoutService.php](../app/Services/Orders/DirectCheckoutService.php#L14), [OfferAcceptanceService.php](../app/Services/Orders/OfferAcceptanceService.php#L19).

[`app/Models/Order.php`](../app/Models/Order.php#L87), baris 87–100.

```php
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class, 'order_id');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(Revision::class, 'order_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(OrderDelivery::class, 'order_id');
    }
```

[`app/Http/Controllers/Orders/CheckoutController.php`](../app/Http/Controllers/Orders/CheckoutController.php#L20), baris 20–28.

```php
final class CheckoutController extends Controller
{
    private const VERSION_RULES = ['required', 'integer', 'between:1,2147483647'];

    public function __construct(
        private readonly DirectCheckoutService $direct,
        private readonly OfferAcceptanceService $offers,
        private readonly CheckoutOrder $orders,
    ) {}
```

## 7. Sepuluh pertanyaan pancingan dosen

1. **Di mana terlihat class dan object?** Tunjukkan deklarasi `class Order` dan instance `$order` pada iterasi Blade. Panggil `reference()` pada objek baris tersebut. [Order.php](../app/Models/Order.php#L21), [Order::reference()](../app/Models/Order.php#L137), [orders/index.blade.php](../resources/views/livewire/admin/orders/index.blade.php#L27).
2. **Mengapa controller dashboard singkat?** Controller menerima request dan dependency, service menghitung KPI dan antrean, lalu Blade menyajikan hasil. [AdminDashboardController.php](../app/Http/Controllers/AdminDashboardController.php#L11), [Dashboard.php](../app/Services/Admin/Dashboard.php#L32), [dashboard.blade.php](../resources/views/pages/admin/dashboard.blade.php#L11).
3. **Apa perbedaan `$fillable`, `$hidden`, dan `casts()`?** Ketiganya mengatur pengisian massal, serialisasi, dan konversi nilai atribut. Tunjukkan model `User` dan contoh cast status pada `Order`. [User.php](../app/Models/User.php#L24), [Order.php](../app/Models/Order.php#L36).
4. **Di mana konsistensi dijaga saat dua admin mereview KTM yang sama?** Service mengunci baris mahasiswa dan pengajuan di dalam transaksi, lalu memeriksa ulang status sebelum memutuskan. [KtmVerification.php](../app/Services/KtmVerification.php#L56).
5. **Apa yang diwarisi `User` dan `Admin`?** Keduanya mewarisi `hasId()`, konfigurasi `password_hash`, dan cast bersama. `User` menambah cast dengan `parent::casts()`. [BaseAccount.php](../app/Models/BaseAccount.php#L8), [User.php](../app/Models/User.php#L38), [Admin.php](../app/Models/Admin.php#L7).
6. **Bagaimana satu mahasiswa bisa membeli dan menjual?** `User` memenuhi dua interface. Trait menambahkan metode dan relasi peran, sementara `canCreateNewTransaction()` memeriksa verifikasi dan suspend. [User.php](../app/Models/User.php#L13), [User::canCreateNewTransaction()](../app/Models/User.php#L109), [BuyerInterface.php](../app/Contracts/BuyerInterface.php#L8), [SellerInterface.php](../app/Contracts/SellerInterface.php#L8).
7. **Bisa tunjukkan polimorfisme lewat override?** Saat action induk memanggil `$this->recipient()`, instance inbox menentukan apakah penerima berasal dari guard `web` atau `admin`. Turunan juga menyesuaikan pagination setelah aksi baca. [Notifications.php](../app/Livewire/Inbox/Notifications.php#L18), [Notifications::recipient()](../app/Livewire/Inbox/Notifications.php#L43), [AdminNotifications.php](../app/Livewire/Inbox/AdminNotifications.php#L32).
8. **Bagaimana dua tabel berbagi algoritme dengan kolom berbeda?** Trait mengatur sorting dan pagination. Kategori menyediakan `name asc`, Riwayat Laporan menyediakan `decided_at desc`, dan masing-masing memakai builder dari query sendiri. [InteractsWithAdminTable.php](../app/Livewire/Admin/Concerns/InteractsWithAdminTable.php#L79), [Categories/Index.php](../app/Livewire/Admin/Categories/Index.php#L18), [Reports/Queue.php](../app/Livewire/Admin/Reports/Queue.php#L37).
9. **Di mana terlihat relasi dan DI sekaligus?** Pesanan memiliki pembayaran dan pengiriman serta merujuk pembeli/penjual. Komponen tabel menerima `OrderQuery` melalui `render()`, lalu service memuat kedua pihak dan pembayaran. [Order.php](../app/Models/Order.php#L62), [Orders/Index.php](../app/Livewire/Admin/Orders/Index.php#L42), [OrderQuery.php](../app/Services/Admin/OrderQuery.php#L20).
10. **Bagaimana antrean OCR membagi tanggung jawab?** `KtmVerification::submit()` mendispatch `ProcessKtmOcr` setelah commit. Job menerima `KtmOcrService` dan menyimpan hasil transisi status. Admin mengambil keputusan melalui `KtmVerification::review()`. [KtmVerification.php](../app/Services/KtmVerification.php#L18), [ProcessKtmOcr.php](../app/Jobs/ProcessKtmOcr.php#L25), [ProcessKtmOcr::finish()](../app/Jobs/ProcessKtmOcr.php#L50), [KtmVerification::review()](../app/Services/KtmVerification.php#L56).
