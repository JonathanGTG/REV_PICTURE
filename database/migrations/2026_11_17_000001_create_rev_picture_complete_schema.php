<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Migrasi Komprehensif Basis Data PostgreSQL REV PICTURE (24 Tabel, GiST Constraints,
     * Views, Stored Functions, Stored Procedures, Triggers & Indexes).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
CREATE EXTENSION IF NOT EXISTS btree_gist;

-- Pastikan kolom tambahan dan constraint 4 role pada users tersedia (idempotent untuk database baru)
ALTER TABLE users ADD COLUMN IF NOT EXISTS phone VARCHAR(30) UNIQUE;
ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(20) NOT NULL DEFAULT 'customer';
ALTER TABLE users ADD COLUMN IF NOT EXISTS is_active BOOLEAN NOT NULL DEFAULT TRUE;

ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check;
ALTER TABLE users ADD CONSTRAINT users_role_check
    CHECK (role IN ('owner', 'admin', 'crew', 'customer'));

CREATE TABLE IF NOT EXISTS customer_profiles (
    id                  BIGSERIAL PRIMARY KEY,
    user_id             BIGINT UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    full_name           VARCHAR(150) NOT NULL,
    nik                 VARCHAR(32) UNIQUE,
    phone_whatsapp      VARCHAR(30) NOT NULL,
    instagram_handle    VARCHAR(100),
    address             TEXT,
    terms_accepted_at   TIMESTAMPTZ,
    terms_version       VARCHAR(20),
    is_blacklisted      BOOLEAN NOT NULL DEFAULT FALSE,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS customer_blacklists (
    id                      BIGSERIAL PRIMARY KEY,
    customer_profile_id     BIGINT REFERENCES customer_profiles(id) ON DELETE SET NULL,
    identifier_nik          VARCHAR(32),
    identifier_phone        VARCHAR(30),
    identifier_instagram    VARCHAR(100),
    reason_category         VARCHAR(40) NOT NULL CHECK (reason_category IN (
        'general_attitude', 'technical_return', 'non_technical_late', 'uncooperative_dispute', 'external_vendor'
    )),
    description             TEXT NOT NULL,
    evidence_path           VARCHAR(255),
    status                  VARCHAR(30) NOT NULL DEFAULT 'pending_owner_approval' CHECK (
        status IN ('pending_owner_approval', 'approved', 'rejected')
    ),
    proposed_by_user_id     BIGINT NOT NULL REFERENCES users(id),
    approved_by_owner_id    BIGINT REFERENCES users(id),
    approved_at             TIMESTAMPTZ,
    resolved_at             TIMESTAMPTZ,
    created_at              TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at              TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS categories (
    id          BIGSERIAL PRIMARY KEY,
    parent_id   BIGINT REFERENCES categories(id) ON DELETE SET NULL,
    name        VARCHAR(100) NOT NULL,
    slug        VARCHAR(120) NOT NULL UNIQUE,
    sort_order  INT NOT NULL DEFAULT 0,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at  TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS products (
    id                  BIGSERIAL PRIMARY KEY,
    category_id         BIGINT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    name                VARCHAR(180) NOT NULL,
    slug                VARCHAR(200) NOT NULL UNIQUE,
    brand               VARCHAR(100),
    description         TEXT,
    thumbnail_path      VARCHAR(255),
    is_package          BOOLEAN NOT NULL DEFAULT FALSE,
    requires_operator   BOOLEAN NOT NULL DEFAULT FALSE,
    required_crew_count INT NOT NULL DEFAULT 0 CHECK (required_crew_count >= 0),
    crew_daily_fee      NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (crew_daily_fee >= 0),
    is_water_prohibited BOOLEAN NOT NULL DEFAULT FALSE,
    exclusion_note      TEXT,
    specifications      JSONB NOT NULL DEFAULT '{}'::jsonb,
    is_active           BOOLEAN NOT NULL DEFAULT TRUE,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS product_rates (
    id              BIGSERIAL PRIMARY KEY,
    product_id      BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    rate_code       VARCHAR(30) NOT NULL CHECK (rate_code IN ('8_hours', '1_day', '7_days')),
    rate_label      VARCHAR(60) NOT NULL,
    duration_hours  INT NOT NULL CHECK (duration_hours IN (8, 24, 168)),
    price           NUMERIC(12, 2) NOT NULL CHECK (price >= 0),
    is_active       BOOLEAN NOT NULL DEFAULT TRUE,
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at      TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (product_id, rate_code)
);

CREATE TABLE IF NOT EXISTS product_inclusions (
    id                  BIGSERIAL PRIMARY KEY,
    product_id          BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    included_product_id BIGINT REFERENCES products(id) ON DELETE SET NULL,
    item_name           VARCHAR(120) NOT NULL,
    quantity            INT NOT NULL DEFAULT 1 CHECK (quantity > 0),
    notes               VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS package_items (
    id                   BIGSERIAL PRIMARY KEY,
    package_product_id   BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    component_product_id BIGINT NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    quantity             INT NOT NULL DEFAULT 1 CHECK (quantity > 0),
    UNIQUE (package_product_id, component_product_id)
);

CREATE TABLE IF NOT EXISTS product_units (
    id                     BIGSERIAL PRIMARY KEY,
    product_id             BIGINT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    unit_code              VARCHAR(50) NOT NULL,
    serial_number          VARCHAR(100) UNIQUE,
    condition_status       VARCHAR(25) NOT NULL DEFAULT 'available' CHECK (
        condition_status IN ('available', 'maintenance', 'damaged', 'retired')
    ),
    default_buffer_minutes INT NOT NULL DEFAULT 60,
    acquired_at            DATE,
    notes                  TEXT,
    created_at             TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at             TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (product_id, unit_code)
);

CREATE TABLE IF NOT EXISTS rental_orders (
    id                      BIGSERIAL PRIMARY KEY,
    order_code              VARCHAR(40) NOT NULL UNIQUE,
    channel                 VARCHAR(15) NOT NULL CHECK (channel IN ('online', 'offline')),
    customer_id             BIGINT REFERENCES users(id) ON DELETE SET NULL,
    customer_profile_id     BIGINT REFERENCES customer_profiles(id) ON DELETE SET NULL,
    walkin_customer_name    VARCHAR(150),
    walkin_customer_phone   VARCHAR(30),
    walkin_instagram        VARCHAR(100),
    created_by_admin_id     BIGINT REFERENCES users(id) ON DELETE SET NULL,
    hold_expires_at         TIMESTAMPTZ,
    payment_status          VARCHAR(20) NOT NULL DEFAULT 'unpaid' CHECK (
        payment_status IN ('unpaid', 'paid', 'refunded')
    ),
    payment_gateway_ref     VARCHAR(100),
    subtotal                NUMERIC(12, 2) NOT NULL DEFAULT 0,
    total_amount            NUMERIC(12, 2) NOT NULL DEFAULT 0,
    pickup_photo_path       VARCHAR(255),
    terms_accepted_at       TIMESTAMPTZ,
    notes                   TEXT,
    created_at              TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at              TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS rental_collaterals (
    id                  BIGSERIAL PRIMARY KEY,
    rental_order_id     BIGINT NOT NULL REFERENCES rental_orders(id) ON DELETE CASCADE,
    document_type       VARCHAR(20) NOT NULL CHECK (
        document_type IN ('ktp', 'sim', 'kk', 'bpkb', 'ijazah', 'paspor', 'stnk', 'npwp')
    ),
    document_number     VARCHAR(80) NOT NULL,
    holder_name         VARCHAR(150) NOT NULL,
    document_photo_path VARCHAR(255),
    status              VARCHAR(25) NOT NULL DEFAULT 'held_at_store' CHECK (
        status IN ('held_at_store', 'returned', 'retained_dispute')
    ),
    received_at         TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    returned_at         TIMESTAMPTZ,
    handled_by_admin_id BIGINT REFERENCES users(id),
    UNIQUE (rental_order_id, document_type)
);

CREATE TABLE IF NOT EXISTS rentals (
    id                       BIGSERIAL PRIMARY KEY,
    rental_order_id          BIGINT NOT NULL REFERENCES rental_orders(id) ON DELETE CASCADE,
    sub_booking_code         VARCHAR(45) NOT NULL UNIQUE,
    duration_type            VARCHAR(20) NOT NULL CHECK (duration_type IN ('8_hours', '1_day', 'multi_days', '7_days')),
    rental_days_count        INT NOT NULL DEFAULT 1 CHECK (rental_days_count >= 1),
    start_at                 TIMESTAMPTZ NOT NULL,
    due_at                   TIMESTAMPTZ NOT NULL,
    returned_at              TIMESTAMPTZ,
    status                   VARCHAR(25) NOT NULL DEFAULT 'pending_payment' CHECK (status IN (
        'pending_payment', 'confirmed', 'active_rented',
        'partial_return', 'completed', 'cancelled', 'expired', 'incident_refunded'
    )),
    late_fee_hourly_rate_pct NUMERIC(5, 2) NOT NULL DEFAULT 10.00,
    late_fee_amount          NUMERIC(12, 2) NOT NULL DEFAULT 0,
    damage_fee_amount        NUMERIC(12, 2) NOT NULL DEFAULT 0,
    subtotal                 NUMERIC(12, 2) NOT NULL DEFAULT 0,
    total_amount             NUMERIC(12, 2) NOT NULL DEFAULT 0,
    packing_slip_signed      BOOLEAN NOT NULL DEFAULT FALSE,
    packing_slip_signed_at   TIMESTAMPTZ,
    notes                    TEXT,
    created_at               TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at               TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CHECK (due_at > start_at)
);

CREATE TABLE IF NOT EXISTS rental_items (
    id                  BIGSERIAL PRIMARY KEY,
    rental_id           BIGINT NOT NULL REFERENCES rentals(id) ON DELETE CASCADE,
    product_id          BIGINT NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    product_rate_id     BIGINT REFERENCES product_rates(id) ON DELETE SET NULL,
    rate_label_snapshot VARCHAR(60) NOT NULL,
    unit_price_snapshot NUMERIC(12, 2) NOT NULL,
    quantity            INT NOT NULL CHECK (quantity > 0),
    line_total          NUMERIC(12, 2) NOT NULL,
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS rental_unit_allocations (
    id                       BIGSERIAL PRIMARY KEY,
    rental_item_id           BIGINT NOT NULL REFERENCES rental_items(id) ON DELETE CASCADE,
    product_unit_id          BIGINT NOT NULL REFERENCES product_units(id) ON DELETE RESTRICT,
    original_product_unit_id BIGINT REFERENCES product_units(id) ON DELETE SET NULL,
    substitution_reason      TEXT,
    custom_buffer_minutes    INT NOT NULL DEFAULT 60,
    rental_period            TSTZRANGE NOT NULL,
    allocation_status        VARCHAR(20) NOT NULL DEFAULT 'held' CHECK (
        allocation_status IN ('held', 'confirmed', 'picked_up', 'returned', 'released')
    ),
    created_at               TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at               TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    CONSTRAINT no_overlapping_unit_bookings EXCLUDE USING gist (
        product_unit_id WITH =,
        rental_period WITH &&
    ) WHERE (allocation_status IN ('held', 'confirmed', 'picked_up'))
);

CREATE TABLE IF NOT EXISTS financial_transactions (
    id                  BIGSERIAL PRIMARY KEY,
    type                VARCHAR(10) NOT NULL CHECK (type IN ('income', 'expense')),
    category            VARCHAR(40) NOT NULL,
    reference_type      VARCHAR(40),
    reference_id        BIGINT,
    amount              NUMERIC(12, 2) NOT NULL CHECK (amount >= 0),
    description         TEXT NOT NULL,
    transaction_date    TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    recorded_by_user_id BIGINT NOT NULL REFERENCES users(id),
    created_at          TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS rental_crew_assignments (
    id                          BIGSERIAL PRIMARY KEY,
    rental_id                   BIGINT NOT NULL REFERENCES rentals(id) ON DELETE CASCADE,
    crew_user_id                BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    crew_role_title             VARCHAR(80) NOT NULL DEFAULT 'Field Crew / Operator',
    job_tier                    VARCHAR(30) DEFAULT 'Operator' CHECK (
        job_tier IN ('Lead Gaffer', 'Grip Master', 'DOP Assistant', 'Operator', 'Camera Escort', 'Best Boy')
    ),
    billing_type                VARCHAR(25) NOT NULL DEFAULT 'bundled_in_package' CHECK (
        billing_type IN ('bundled_in_package', 'custom_negotiated')
    ),
    customer_fee_charged        NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (customer_fee_charged >= 0),
    agreed_crew_honorarium      NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (agreed_crew_honorarium >= 0),
    assignment_period           TSTZRANGE NOT NULL,
    assignment_status           VARCHAR(20) NOT NULL DEFAULT 'assigned' CHECK (
        assignment_status IN ('assigned', 'on_duty', 'completed', 'released')
    ),
    confirmation_status         VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (
        confirmation_status IN ('pending', 'accepted', 'declined')
    ),
    payout_status               VARCHAR(20) NOT NULL DEFAULT 'unpaid' CHECK (
        payout_status IN ('unpaid', 'ready_to_pay', 'paid', 'cancelled')
    ),
    assigned_by_owner_id        BIGINT REFERENCES users(id) ON DELETE SET NULL,
    payout_approved_by_owner_id BIGINT REFERENCES users(id) ON DELETE SET NULL,
    payout_date                 TIMESTAMPTZ,
    payout_financial_tx_id      BIGINT REFERENCES financial_transactions(id) ON DELETE SET NULL,
    daily_fee_snapshot          NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (daily_fee_snapshot >= 0),
    total_fee_charged           NUMERIC(12, 2) NOT NULL DEFAULT 0 CHECK (total_fee_charged >= 0),
    notes                       TEXT,
    created_at                  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at                  TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    UNIQUE (rental_id, crew_user_id),
    CONSTRAINT no_overlapping_crew_assignments EXCLUDE USING gist (
        crew_user_id WITH =,
        assignment_period WITH &&
    ) WHERE (assignment_status IN ('assigned', 'on_duty'))
);

CREATE TABLE IF NOT EXISTS unit_handover_checklists (
    id                        BIGSERIAL PRIMARY KEY,
    rental_unit_allocation_id BIGINT NOT NULL REFERENCES rental_unit_allocations(id) ON DELETE CASCADE,
    phase                     VARCHAR(15) NOT NULL CHECK (phase IN ('pickup', 'return')),
    inclusion_name            VARCHAR(120) NOT NULL,
    expected_qty              INT NOT NULL,
    actual_qty                INT NOT NULL,
    is_ok                     BOOLEAN NOT NULL DEFAULT TRUE,
    condition_note            TEXT,
    checked_by_admin_id       BIGINT NOT NULL REFERENCES users(id),
    checked_at                TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS rental_cancellations (
    id                    BIGSERIAL PRIMARY KEY,
    rental_order_id       BIGINT NOT NULL UNIQUE REFERENCES rental_orders(id) ON DELETE CASCADE,
    cancellation_type     VARCHAR(30) NOT NULL CHECK (
        cancellation_type IN ('customer_cancel', 'reschedule', 'change_item', 'store_internal_incident')
    ),
    cancelled_at          TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    days_before_start     INT NOT NULL,
    fee_percentage        NUMERIC(5, 2) NOT NULL CHECK (fee_percentage IN (0, 25, 50)),
    fee_amount            NUMERIC(12, 2) NOT NULL DEFAULT 0,
    refund_amount         NUMERIC(12, 2) NOT NULL DEFAULT 0,
    reason                TEXT,
    processed_by_admin_id BIGINT REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS damage_claims (
    id                         BIGSERIAL PRIMARY KEY,
    rental_id                  BIGINT NOT NULL REFERENCES rentals(id) ON DELETE RESTRICT,
    rental_unit_allocation_id  BIGINT NOT NULL REFERENCES rental_unit_allocations(id) ON DELETE RESTRICT,
    claim_code                 VARCHAR(40) NOT NULL UNIQUE,
    incident_type              VARCHAR(35) NOT NULL CHECK (
        incident_type IN ('minor_damage', 'heavy_damage', 'water_damage_actioncam', 'lost_item', 'missing_component')
    ),
    missing_component_deadline DATE,
    payment_due_date           DATE,
    replacement_loan_provided  BOOLEAN NOT NULL DEFAULT FALSE,
    total_claim_amount         NUMERIC(12, 2) NOT NULL DEFAULT 0,
    paid_amount                NUMERIC(12, 2) NOT NULL DEFAULT 0,
    status                     VARCHAR(25) NOT NULL DEFAULT 'open' CHECK (
        status IN ('open', 'in_repair', 'awaiting_payment', 'settled', 'escalated_blacklist')
    ),
    notes                      TEXT,
    created_by_admin_id        BIGINT NOT NULL REFERENCES users(id),
    created_at                 TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at                 TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS damage_claim_items (
    id                   BIGSERIAL PRIMARY KEY,
    damage_claim_id      BIGINT NOT NULL REFERENCES damage_claims(id) ON DELETE CASCADE,
    charge_type          VARCHAR(30) NOT NULL CHECK (
        charge_type IN ('service_fee', 'penalty_fee', 'full_replacement', 'weekend_compensation', 'operational_cost')
    ),
    description          TEXT NOT NULL,
    weekend_period_start DATE,
    weekend_period_end   DATE,
    amount               NUMERIC(12, 2) NOT NULL CHECK (amount >= 0),
    created_at           TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS payments (
    id                   BIGSERIAL PRIMARY KEY,
    rental_order_id      BIGINT NOT NULL REFERENCES rental_orders(id) ON DELETE RESTRICT,
    rental_id            BIGINT REFERENCES rentals(id) ON DELETE SET NULL,
    damage_claim_id      BIGINT REFERENCES damage_claims(id) ON DELETE SET NULL,
    payment_type         VARCHAR(25) NOT NULL CHECK (
        payment_type IN ('full_payment', 'late_fee_payment', 'claim_payment', 'cancellation_refund', 'incident_refund')
    ),
    method               VARCHAR(20) NOT NULL CHECK (method IN ('cash', 'transfer', 'qris', 'payment_gateway')),
    amount               NUMERIC(12, 2) NOT NULL CHECK (amount > 0),
    proof_image_path     VARCHAR(255),
    status               VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'verified', 'rejected')),
    verified_by_admin_id BIGINT REFERENCES users(id),
    paid_at              TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    notes                TEXT,
    created_at           TIMESTAMPTZ NOT NULL DEFAULT NOW(),
    updated_at           TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS receipts (
    id                 BIGSERIAL PRIMARY KEY,
    rental_order_id    BIGINT NOT NULL REFERENCES rental_orders(id) ON DELETE CASCADE,
    receipt_number     VARCHAR(50) NOT NULL UNIQUE,
    snapshot_payload   JSONB NOT NULL,
    print_count        INT NOT NULL DEFAULT 1,
    printed_by_user_id BIGINT REFERENCES users(id),
    printed_at         TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS inventory_logs (
    id              BIGSERIAL PRIMARY KEY,
    product_unit_id BIGINT NOT NULL REFERENCES product_units(id) ON DELETE CASCADE,
    old_status      VARCHAR(25),
    new_status      VARCHAR(25) NOT NULL,
    action_note     TEXT,
    actor_id        BIGINT REFERENCES users(id),
    created_at      TIMESTAMPTZ NOT NULL DEFAULT NOW()
);

CREATE TABLE IF NOT EXISTS activity_logs (
    id                   BIGSERIAL PRIMARY KEY,
    table_name           VARCHAR(50) NOT NULL,
    record_id            BIGINT NOT NULL,
    action               VARCHAR(20) NOT NULL CHECK (action IN ('INSERT', 'UPDATE', 'DELETE')),
    old_data             JSONB,
    new_data             JSONB,
    description          TEXT,
    performed_by_user_id BIGINT REFERENCES users(id) ON DELETE SET NULL,
    ip_address           VARCHAR(45),
    created_at           TIMESTAMPTZ NOT NULL DEFAULT NOW()
);
SQL);
    }

    public function down(): void
    {
        // Pertahankan skema produksi agar tidak terhapus tidak sengaja
    }
};
