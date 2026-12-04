CREATE TABLE IF NOT EXISTS quote_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    reference CHAR(16) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    created_at DATETIME NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(254) NOT NULL,
    phone VARCHAR(32) NOT NULL DEFAULT '',
    locality VARCHAR(100) NOT NULL,
    project_type VARCHAR(24) NOT NULL,
    message TEXT NOT NULL,
    configuration_json JSON NULL,
    materials_cents BIGINT UNSIGNED NULL,
    labor_cents BIGINT UNSIGNED NULL,
    total_cents BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_quote_reference (reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS quote_rate_limits (
    client_key BINARY(32) NOT NULL,
    window_started BIGINT UNSIGNED NOT NULL,
    attempts SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (client_key),
    KEY idx_quote_limit_window (window_started)
) ENGINE=InnoDB;
