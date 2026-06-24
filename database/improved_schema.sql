-- ============================================================
-- IMPROVED DATABASE SCHEMA
-- ============================================================
-- Issues found in the original schema:
--
-- 1. Delivery address fields duplicated in one table.
--    Recommendation: extract into a separate `addresses` table
--    and reference by FK (address_id). This eliminates redundancy
--    and makes it reusable for both payer and recipient addresses.
--
-- 2. `delivery` and `delivery_price_euro` store the same value
--    in different currencies. A single `delivery_amount` + `delivery_currency`
--    column pair is cleaner and less error-prone.
--
-- 3. Manager contact fields (manager_name, manager_email, manager_phone)
--    belong in a separate `managers` table referenced by FK.
--    Storing them flat leads to duplication across many orders.
--
-- 4. `pay_type` is a `smallint NOT NULL` without a default and without
--    a foreign key or enum constraint. Should reference a `payment_types` table.
--
-- 5. `status` is a plain int with no constraint. An ENUM or FK to a
--    `order_statuses` table would prevent invalid values.
--
-- 6. `create_date` / `update_date` are `datetime` fields managed manually.
--    Standard Laravel `timestamps()` (created_at / updated_at) with
--    automatic management is more reliable.
--
-- 7. `hash` and `token` have no UNIQUE constraint despite being identifiers.
--    Both should have UNIQUE indexes.
--
-- 8. `warehouse_data` is stored as longtext JSON blob.
--    Should be a proper JSON column (MySQL 5.7.8+) or a separate table.
--
-- 9. `orders_article.orders_id` has no foreign key constraint.
--    Orphaned article rows are possible. Should be:
--    FOREIGN KEY (orders_id) REFERENCES orders(id) ON DELETE CASCADE
--
-- 10. Missing soft-delete support. Orders should never be hard-deleted.
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS orders_article;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS addresses;
DROP TABLE IF EXISTS managers;
DROP TABLE IF EXISTS order_statuses;
DROP TABLE IF EXISTS payment_types;

SET FOREIGN_KEY_CHECKS = 1;

-- ----
-- Lookup tables
-- ----

CREATE TABLE order_statuses (
    id          TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code        VARCHAR(30) NOT NULL UNIQUE,
    label       VARCHAR(100) NOT NULL
) COMMENT = 'Reference table for order statuses';

INSERT INTO order_statuses (code, label) VALUES
    ('new',        'New'),
    ('processing', 'Processing'),
    ('confirmed',  'Confirmed'),
    ('shipped',    'Shipped'),
    ('delivered',  'Delivered'),
    ('cancelled',  'Cancelled');

CREATE TABLE payment_types (
    id    TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code  VARCHAR(30) NOT NULL UNIQUE,
    label VARCHAR(100) NOT NULL
) COMMENT = 'Reference table for payment types';

INSERT INTO payment_types (code, label) VALUES
    ('card',          'Credit/Debit Card'),
    ('bank_transfer', 'Bank Transfer'),
    ('cash',          'Cash on Delivery');

-- ----
-- Addresses (reusable for delivery and payer)
-- ----

CREATE TABLE addresses (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    country_id     INT UNSIGNED NULL,
    region         VARCHAR(50) NULL,
    city           VARCHAR(200) NULL,
    address        VARCHAR(300) NULL,
    building       VARCHAR(200) NULL,
    apartment      VARCHAR(30) NULL,
    postal_index   VARCHAR(20) NULL,
    phone_code     VARCHAR(20) NULL,
    phone          VARCHAR(20) NULL,
    created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) COMMENT = 'Reusable address records';

-- ----
-- Managers
-- ----

CREATE TABLE managers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL,
    phone      VARCHAR(20) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) COMMENT = 'Managers who handle orders';

-- ----
-- Main orders table (improved)
-- ----

CREATE TABLE orders (
    id                        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    hash                      VARCHAR(32) NOT NULL UNIQUE COMMENT 'Unique order hash',
    token                     VARCHAR(64) NOT NULL UNIQUE COMMENT 'Unique user token',
    number                    VARCHAR(10) NULL COMMENT 'Human-readable order number',
    user_id                   INT UNSIGNED NULL,
    manager_id                INT UNSIGNED NULL,
    delivery_address_id       INT UNSIGNED NULL,
    payer_address_id          INT UNSIGNED NULL,
    status_id                 TINYINT UNSIGNED NOT NULL DEFAULT 1,
    pay_type_id               TINYINT UNSIGNED NOT NULL,

    name                      VARCHAR(200) NOT NULL COMMENT 'Order name/title',
    description               VARCHAR(1000) NULL,
    email                     VARCHAR(100) NULL,
    locale                    VARCHAR(5) NOT NULL DEFAULT 'en',
    currency                  VARCHAR(3) NOT NULL DEFAULT 'EUR',
    cur_rate                  DOUBLE NOT NULL DEFAULT 1.0 COMMENT 'Exchange rate at payment time',
    measure                   VARCHAR(3) NOT NULL DEFAULT 'm',

    client_name               VARCHAR(255) NULL,
    client_surname            VARCHAR(255) NULL,
    company_name              VARCHAR(255) NULL,
    sex                       TINYINT UNSIGNED NULL COMMENT '0=unknown, 1=male, 2=female',

    vat_type                  TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=individual, 1=VAT payer',
    vat_number                VARCHAR(100) NULL,
    tax_number                VARCHAR(50) NULL,

    discount                  SMALLINT UNSIGNED NULL COMMENT 'Discount percentage',
    delivery_amount           DECIMAL(10, 2) NULL COMMENT 'Delivery cost',
    delivery_currency         VARCHAR(3) NOT NULL DEFAULT 'EUR',
    delivery_type             TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=client address, 1=warehouse',
    delivery_calculate_type   TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=manual, 1=auto',

    delivery_time_min         DATE NULL,
    delivery_time_max         DATE NULL,
    delivery_time_confirm_min DATE NULL,
    delivery_time_confirm_max DATE NULL,
    delivery_time_fast_pay_min DATE NULL,
    delivery_time_fast_pay_max DATE NULL,

    tracking_number           VARCHAR(50) NULL,
    carrier_name              VARCHAR(100) NULL,
    carrier_contact_data      VARCHAR(255) NULL,
    warehouse_data            JSON NULL COMMENT 'Warehouse info: name, address, hours',

    pay_date_execution        DATETIME NULL COMMENT 'Price valid until',
    offset_date               DATETIME NULL,
    offset_reason             TINYINT UNSIGNED NULL COMMENT '1=factory holidays, 2=clarifying dates, 3=other',
    proposed_date             DATETIME NULL,
    ship_date                 DATETIME NULL,
    fact_date                 DATETIME NULL COMMENT 'Actual delivery date',
    sending_date              DATETIME NULL,
    full_payment_date         DATE NULL,
    cancel_date               DATETIME NULL,

    weight_gross              DOUBLE NULL COMMENT 'Total gross weight',
    step                      TINYINT UNSIGNED NOT NULL DEFAULT 1,
    mirror                    SMALLINT NULL,

    accept_pay                BOOLEAN NULL,
    bank_transfer_requested   BOOLEAN NULL,
    payment_euro              BOOLEAN NOT NULL DEFAULT 0,
    spec_price                BOOLEAN NULL,
    show_msg                  BOOLEAN NULL,
    product_review            BOOLEAN NULL,
    address_equal             BOOLEAN NOT NULL DEFAULT 1 COMMENT 'Payer and recipient address are the same',
    process                   BOOLEAN NULL,
    entrance_review           SMALLINT NULL,
    bank_details              JSON NULL COMMENT 'Bank details for refund',

    created_at                DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at                DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
    deleted_at                DATETIME NULL COMMENT 'Soft delete',

    CONSTRAINT fk_orders_status   FOREIGN KEY (status_id)           REFERENCES order_statuses (id),
    CONSTRAINT fk_orders_paytype  FOREIGN KEY (pay_type_id)         REFERENCES payment_types (id),
    CONSTRAINT fk_orders_manager  FOREIGN KEY (manager_id)          REFERENCES managers (id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_delivery FOREIGN KEY (delivery_address_id) REFERENCES addresses (id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_payer    FOREIGN KEY (payer_address_id)    REFERENCES addresses (id) ON DELETE SET NULL,

    INDEX idx_user_id     (user_id),
    INDEX idx_created_at  (created_at),
    INDEX idx_status      (status_id, created_at),
    INDEX idx_hash        (hash),
    INDEX idx_deleted_at  (deleted_at)
) COMMENT = 'Orders table (improved schema)';

-- ----
-- Order articles (improved)
-- ----

CREATE TABLE orders_article (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    orders_id         INT UNSIGNED NOT NULL,
    article_id        INT UNSIGNED NULL COMMENT 'Collection/article ID',
    amount            DECIMAL(10, 4) NOT NULL COMMENT 'Quantity in unit of measure',
    price             DECIMAL(10, 4) NOT NULL COMMENT 'Price at time of order',
    price_eur         DECIMAL(10, 4) NULL COMMENT 'Price in EUR',
    currency          VARCHAR(3) NOT NULL DEFAULT 'EUR',
    measure           VARCHAR(2) NOT NULL DEFAULT 'm',
    delivery_time_min DATE NULL,
    delivery_time_max DATE NULL,
    weight            DECIMAL(10, 3) NOT NULL DEFAULT 0 COMMENT 'Package weight (kg)',
    multiple_pallet   TINYINT UNSIGNED NULL COMMENT '1=per pack, 2=per pallet, 3=min pallet',
    packaging_count   DECIMAL(10, 4) NOT NULL COMMENT 'Minimum order increment',
    pallet            DECIMAL(10, 4) NOT NULL COMMENT 'Units per pallet at order time',
    packaging         DECIMAL(10, 4) NOT NULL COMMENT 'Units per package',
    swimming_pool     BOOLEAN NOT NULL DEFAULT 0 COMMENT 'Pool-rated tile',

    CONSTRAINT fk_article_order FOREIGN KEY (orders_id) REFERENCES orders (id) ON DELETE CASCADE,
    INDEX idx_orders_id   (orders_id),
    INDEX idx_article_id  (article_id)
) COMMENT = 'Order line items';
