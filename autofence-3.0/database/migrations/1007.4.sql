CREATE TABLE IF NOT EXISTS af_erp_finance_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    due_id BIGINT UNSIGNED NULL,
    kind VARCHAR(16) NOT NULL,
    category VARCHAR(24) NOT NULL,
    entry_date DATE NOT NULL,
    title VARCHAR(180) NOT NULL,
    notes TEXT NOT NULL,
    net_cents BIGINT UNSIGNED NOT NULL,
    gross_cents BIGINT UNSIGNED NOT NULL,
    request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash BINARY(32) NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    voided_at DATETIME NULL,
    UNIQUE KEY erp_finance_retry (request_key),
    KEY erp_finance_job (job_id,kind,voided_at,entry_date),
    KEY erp_finance_due (due_id,voided_at),
    KEY erp_finance_period (entry_date,kind,voided_at),
    CONSTRAINT erp_finance_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_finance_due_fk FOREIGN KEY (due_id) REFERENCES af_erp_finance_entries(id),
    CONSTRAINT erp_finance_actor_fk FOREIGN KEY (actor) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_document_templates (
    template_key VARCHAR(32) PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    heading VARCHAR(130) NOT NULL,
    intro TEXT NOT NULL,
    footer TEXT NOT NULL,
    updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_document_records (
    template_key VARCHAR(32) NOT NULL,
    record_id BIGINT UNSIGNED NOT NULL,
    notes TEXT NOT NULL,
    updated_at DATETIME NOT NULL,
    PRIMARY KEY (template_key,record_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
