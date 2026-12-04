CREATE TABLE IF NOT EXISTS af_sales_clients (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind VARCHAR(12) NOT NULL,
    name VARCHAR(150) NOT NULL,
    company VARCHAR(180) NOT NULL DEFAULT '',
    nip VARCHAR(24) NOT NULL DEFAULT '',
    email VARCHAR(254) NOT NULL DEFAULT '',
    phone VARCHAR(32) NOT NULL DEFAULT '',
    phone_key VARCHAR(16) NOT NULL DEFAULT '',
    address VARCHAR(300) NOT NULL DEFAULT '',
    site_address VARCHAR(300) NOT NULL DEFAULT '',
    notes TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY client_email (email), KEY client_nip (nip), KEY client_phone (phone_key), KEY client_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_requests (
    quote_id BIGINT UNSIGNED PRIMARY KEY,
    client_id BIGINT UNSIGNED NULL,
    source VARCHAR(24) NOT NULL,
    source_detail VARCHAR(200) NOT NULL DEFAULT '',
    status VARCHAR(32) NOT NULL DEFAULT 'new',
    notes TEXT NOT NULL,
    KEY inquiry_client (client_id), KEY inquiry_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_files (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    quote_id BIGINT UNSIGNED NULL,
    owner_id BIGINT UNSIGNED NULL,
    offer_id BIGINT UNSIGNED NULL,
    kind VARCHAR(20) NOT NULL,
    label VARCHAR(130) NOT NULL,
    mime VARCHAR(32) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY file_quote (quote_id), KEY file_offer (offer_id), KEY file_owner (owner_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    value_json JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_sequences (
    sequence_key VARCHAR(12) PRIMARY KEY,
    last_number BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_sales_offers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(80) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    quote_id BIGINT UNSIGNED NULL,
    client_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'draft',
    revision INT UNSIGNED NOT NULL DEFAULT 0,
    selected_variant SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    net_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
    cost_cents BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY offer_number (number), KEY offer_client (client_id), KEY offer_quote (quote_id), KEY offer_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_versions (
    offer_id BIGINT UNSIGNED NOT NULL,
    revision INT UNSIGNED NOT NULL,
    snapshot JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actor BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (offer_id,revision)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    token_hash BINARY(32) NOT NULL,
    offer_id BIGINT UNSIGNED NOT NULL,
    revision INT UNSIGNED NOT NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY offer_link_token (token_hash), KEY offer_link_owner (offer_id,revision)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_sales_events (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entity VARCHAR(16) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    actor BIGINT UNSIGNED NULL,
    event_key VARCHAR(32) NOT NULL,
    context_json JSON NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY activity_lookup (entity,entity_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_limits (
    visitor BINARY(32) PRIMARY KEY,
    bucket INT UNSIGNED NOT NULL,
    hits SMALLINT UNSIGNED NOT NULL,
    KEY sales_limit_bucket (bucket)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_sales_rates (
    sku VARCHAR(65) NOT NULL,
    variant VARCHAR(65) NOT NULL DEFAULT '',
    group_key VARCHAR(60) NOT NULL,
    label VARCHAR(150) NOT NULL DEFAULT '',
    rates JSON NOT NULL,
    approved TINYINT(1) NOT NULL DEFAULT 0,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (sku,variant,group_key), KEY price_group (group_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_templates (
    template_key VARCHAR(65) PRIMARY KEY,
    label VARCHAR(155) NOT NULL,
    contents JSON NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_worksheets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind VARCHAR(16) NOT NULL,
    title VARCHAR(180) NOT NULL,
    inputs JSON NOT NULL,
    result JSON NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY worksheet_kind (kind,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_sales_outbox (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_key VARCHAR(24) NOT NULL,
    recipient VARCHAR(254) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    offer_id BIGINT UNSIGNED NULL,
    revision INT UNSIGNED NULL,
    document_type VARCHAR(24) NOT NULL DEFAULT '',
    link_id BIGINT UNSIGNED NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'queued',
    error_text VARCHAR(250) NOT NULL DEFAULT '',
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY mail_status (status,id), KEY mail_offer (offer_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
