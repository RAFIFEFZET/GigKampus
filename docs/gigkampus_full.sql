-- GigKampus — Sistem Basis Data PostgreSQL
-- Kelompok 12
-- 21 tabel bisnis, 56 FK RESTRICT, 13 indeks unik parsial, 14 function,
-- 73 trigger, serta data awal dan data uji fiktif.
-- Sumber skema adalah migrasi bisnis 000003–000008 di database/migrations/.
-- Data awal dan skenario mengikuti Bab 6.3 LAPORAN_SBD_GIGKAMPUS.md.
-- Jalankan seluruh skrip pada database kosong melalui pgAdmin Query Tool (F5).

BEGIN;
SET LOCAL search_path TO public;

-- ============================================================================
-- BAGIAN 1 — DDL (PEMBUATAN TABEL, CONSTRAINT, & INDEKS)
-- ============================================================================

-- Validator yang digunakan oleh CHECK lampiran.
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

-- 000003 — Akun dan tabel referensi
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

-- 000004 — Katalog, permintaan, penawaran, dan pesanan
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

-- 000005 — Pembayaran, bukti, revisi, dan hasil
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

-- 000006 — Ulasan dan percakapan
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

-- 000007 — Moderasi, notifikasi, dan audit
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

-- ============================================================================
-- BAGIAN 2 — FUNCTION & TRIGGER
-- ============================================================================

-- Function keunikan email dan pelindung riwayat.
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

-- 31 trigger khusus dari migrasi 000003 dan 000008.
CREATE TRIGGER admins_global_email
    BEFORE INSERT OR UPDATE OF email ON admins
    FOR EACH ROW EXECUTE FUNCTION gigkampus_check_global_email();

CREATE TRIGGER users_global_email
    BEFORE INSERT OR UPDATE OF email ON users
    FOR EACH ROW EXECUTE FUNCTION gigkampus_check_global_email();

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

-- Dua trigger pelindung pada setiap tabel bisnis dari migrasi 000008.
CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON banks
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON banks
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON categories
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON categories
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON admins
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON admins
    FOR EACH ROW EXECUTE FUNCTION gigkampus_keep_row();

CREATE TRIGGER gigkampus_immutable_id BEFORE UPDATE OF id ON users
    FOR EACH ROW WHEN (OLD.id IS DISTINCT FROM NEW.id) EXECUTE FUNCTION gigkampus_keep_id();
CREATE TRIGGER gigkampus_keep_history AFTER DELETE ON users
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

-- ============================================================================
-- BAGIAN 3 — DML (DATA AWAL & DATA UJI FIKTIF)
-- ============================================================================

-- Data referensi serta akun demo dengan hash Argon2id.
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

-- Tiga pesanan contoh dan riwayatnya dari Bab 6.3.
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

-- Ulasan pesanan selesai.
INSERT INTO reviews (order_id, reviewer_id, seller_id, rating, comment, review_date)
SELECT id, buyer_id, seller_id, 5, 'Judul dan jadwal sudah sesuai brief.',
       TIMESTAMPTZ '2026-11-19 18:15+07'
FROM orders
WHERE id = 101;

-- Percakapan pesanan Direct Gig dan Custom Request.
INSERT INTO chat_rooms (
    id, buyer_id, seller_id, gig_id, price_offer_id, order_id, status, created_at, archived_at
)
SELECT o.id, o.buyer_id, o.seller_id, o.gig_id, o.price_offer_id, o.id,
       CASE WHEN o.status = 'completed' THEN 'archived' ELSE 'active' END,
       o.order_date, CASE WHEN o.status = 'completed' THEN o.updated_at END
FROM orders AS o
WHERE o.id IN (101, 103);

INSERT INTO chat_messages (
    chat_room_id, sender_id, client_message_key, message_body, sent_at, read_at
)
VALUES
    (101, 1, '00000000-0000-4000-8100-000000000001',
     'Saya sudah mengirim logo dan jadwal yang terbaru.',
     '2026-11-18 09:10+07', '2026-11-18 09:15+07'),
    (101, 2, '00000000-0000-4000-8100-000000000002',
     'Baik, saya gunakan keduanya untuk poster.',
     '2026-11-18 09:16+07', '2026-11-18 09:20+07'),
    (103, 1, '00000000-0000-4000-8100-000000000003',
     'Mohon konfirmasi rekening tujuan sebelum saya membayar.',
     '2026-11-20 07:50+07', NULL);

-- Riwayat verifikasi sintetis untuk tiga akun contoh.
INSERT INTO ktm_verification_requests (
    user_id, name_snapshot, file_path, original_filename, mime_type, file_size,
    ocr_nim_candidate, status, reviewed_by_admin_id, submitted_at, ocr_finished_at, reviewed_at
)
SELECT u.id, u.name, 'demo/sbd/ktm-' || u.id || '.png', 'ktm-demo-' || u.id || '.png',
       'image/png', 12000, u.nim, 'approved', a.id, u.created_at, u.created_at, u.updated_at
FROM users AS u
CROSS JOIN admins AS a
WHERE u.is_verified AND a.email = 'admin@gigkampus.test'
ORDER BY u.id;

-- Notifikasi kepada mahasiswa dan admin.
INSERT INTO notifications (user_id, admin_id, type, title, body, order_id, report_id, created_at)
VALUES
    (3, NULL, 'clarification.requested', 'Permintaan klarifikasi',
     'Admin meminta konfirmasi rekening pembayaran.', 103, 701, '2026-11-20 09:00+07'),
    (NULL, 1, 'clarification.responded', 'Jawaban klarifikasi diterima',
     'Penerima telah mengirim konfirmasi rekening.', 103, 701, '2026-11-20 10:00+07');

-- Audit penyelesaian pesanan dan klarifikasi laporan.
INSERT INTO audit_logs (
    actor_type, actor_user_id, actor_admin_id, action, entity_type, entity_id,
    order_id, report_id, before_data, after_data, occurred_at
)
VALUES
    ('user', 1, NULL, 'order.completed', 'orders', 101, 101, NULL,
     NULL, '{"status":"completed","stage_version":7}', '2026-11-19 18:00+07'),
    ('admin', NULL, 1, 'clarification.requested', 'report_clarifications', 801, 103, 701,
     NULL, '{"recipient_user_id":3}', '2026-11-20 09:00+07'),
    ('user', 3, NULL, 'clarification.responded', 'report_clarification_responses', 901, 103, 701,
     NULL, '{"clarification_id":801}', '2026-11-20 10:00+07');

-- Setiap sequence melanjutkan ID terbesar pada tabelnya.
SELECT s.table_name,
       setval(pg_get_serial_sequence('public.' || s.table_name, 'id'), s.max_id) AS last_id
FROM (VALUES
    ('banks', (SELECT MAX(id) FROM banks)),
    ('categories', (SELECT MAX(id) FROM categories)),
    ('admins', (SELECT MAX(id) FROM admins)),
    ('users', (SELECT MAX(id) FROM users)),
    ('gigs', (SELECT MAX(id) FROM gigs)),
    ('service_requests', (SELECT MAX(id) FROM service_requests)),
    ('price_offers', (SELECT MAX(id) FROM price_offers)),
    ('orders', (SELECT MAX(id) FROM orders)),
    ('payments', (SELECT MAX(id) FROM payments)),
    ('payment_proofs', (SELECT MAX(id) FROM payment_proofs)),
    ('revisions', (SELECT MAX(id) FROM revisions)),
    ('order_deliveries', (SELECT MAX(id) FROM order_deliveries)),
    ('reviews', (SELECT MAX(id) FROM reviews)),
    ('chat_rooms', (SELECT MAX(id) FROM chat_rooms)),
    ('chat_messages', (SELECT MAX(id) FROM chat_messages)),
    ('reports', (SELECT MAX(id) FROM reports)),
    ('report_clarifications', (SELECT MAX(id) FROM report_clarifications)),
    ('report_clarification_responses', (SELECT MAX(id) FROM report_clarification_responses)),
    ('ktm_verification_requests', (SELECT MAX(id) FROM ktm_verification_requests)),
    ('notifications', (SELECT MAX(id) FROM notifications)),
    ('audit_logs', (SELECT MAX(id) FROM audit_logs))
) AS s(table_name, max_id);

COMMIT;

-- ============================================================================
-- BAGIAN 4 — CONTOH QUERY PENGUJIAN (DIKOMENTARI)
-- ============================================================================

/*
-- Sumber: docs/gigkampus_sbd_queries.sql (Bab 6.4).
-- Pilih satu blok query utuh di pgAdmin dengan autocommit aktif.
-- Query 1–3 tampil di Data Output. Query 4–6 tampil di Messages dan di-ROLLBACK.
-- Jumlah hasil mengikuti data Bab 6.3 yang dimuat oleh skrip ini.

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
*/
