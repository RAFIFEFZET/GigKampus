-- GigKampus | Bab 6.4 Query Pengujian
-- Jalankan pada database GigKampus hasil migrasi yang berisi DemoSeeder.
-- Buka pgAdmin Query Tool dengan autocommit aktif. Untuk tangkapan layar,
-- sorot satu blok lengkap. Hasil 1–3 muncul di Data Output, 4–6 di Messages.
-- Query 4–6 membatalkan pengujian tulis dan tidak memajukan sequence.

-- 1. SELECT + JOIN
SELECT o.id AS order_id, o.title_snapshot AS judul,
       buyer.name AS buyer, seller.name AS seller,
       p.payment_method AS metode_bayar, o.status AS status_pesanan,
       p.status AS status_pembayaran
FROM public.orders AS o
INNER JOIN public.users AS buyer ON buyer.id = o.buyer_id
INNER JOIN public.users AS seller ON seller.id = o.seller_id
LEFT JOIN public.payments AS p ON p.order_id = o.id
ORDER BY o.id;

-- 2. Agregasi per Seller
SELECT seller.id AS seller_id, seller.name AS seller,
       COUNT(*) AS jumlah_pesanan, SUM(o.total_price) AS total_nilai_pesanan
FROM public.orders AS o
INNER JOIN public.users AS seller ON seller.id = o.seller_id
GROUP BY seller.id, seller.name
ORDER BY total_nilai_pesanan DESC, seller.id;

-- 3. Subquery Seller dengan total nilai pesanan di atas rata-rata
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

-- 4. UPDATE snapshot yang ditolak trigger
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

-- 5. DELETE kategori yang ditolak FK ON DELETE RESTRICT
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

-- 6. INSERT email yang sama pada admins dan users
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
