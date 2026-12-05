CREATE TABLE IF NOT EXISTS af_erp_customer_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    token_hash BINARY(32) NOT NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY erp_customer_secret (token_hash),
    KEY erp_customer_job (job_id,id),
    CONSTRAINT erp_customer_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_customer_shares (
    job_id BIGINT UNSIGNED NOT NULL,
    file_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (job_id,file_id),
    CONSTRAINT erp_share_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_share_file_fk FOREIGN KEY (file_id) REFERENCES af_erp_files(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_service (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NULL,
    job_id BIGINT UNSIGNED NULL,
    owner_id BIGINT UNSIGNED NULL,
    customer_origin TINYINT(1) NOT NULL DEFAULT 0,
    title VARCHAR(180) NOT NULL,
    address VARCHAR(300) NOT NULL,
    kind VARCHAR(24) NOT NULL,
    maker VARCHAR(120) NOT NULL DEFAULT '',
    model VARCHAR(120) NOT NULL DEFAULT '',
    serial_number VARCHAR(120) NOT NULL DEFAULT '',
    installed_on DATE NULL,
    inspection_at DATETIME NULL,
    next_visit DATETIME NULL,
    warranty_reference VARCHAR(240) NOT NULL DEFAULT '',
    problem TEXT NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'new',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    KEY erp_service_client (client_id,id),
    KEY erp_service_job (job_id,id),
    KEY erp_service_visit (status,next_visit),
    KEY erp_service_inspection (inspection_at),
    CONSTRAINT erp_service_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_service_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id),
    CONSTRAINT erp_service_owner_fk FOREIGN KEY (owner_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_service_repairs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_id BIGINT UNSIGNED NOT NULL,
    repaired_on DATE NOT NULL,
    work_done TEXT NOT NULL,
    materials TEXT NOT NULL,
    cost_cents BIGINT UNSIGNED NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    KEY erp_repair_ticket (service_id,id),
    CONSTRAINT erp_repair_service_fk FOREIGN KEY (service_id) REFERENCES af_erp_service(id),
    CONSTRAINT erp_repair_actor_fk FOREIGN KEY (actor) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_customer_messages (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    link_id BIGINT UNSIGNED NOT NULL,
    author_id BIGINT UNSIGNED NULL,
    subject VARCHAR(180) NOT NULL,
    body TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    KEY erp_customer_thread (job_id,id),
    CONSTRAINT erp_message_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_message_link_fk FOREIGN KEY (link_id) REFERENCES af_erp_customer_links(id),
    CONSTRAINT erp_message_author_fk FOREIGN KEY (author_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_tenders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    person_id BIGINT UNSIGNED NULL,
    worksheet_id BIGINT UNSIGNED NULL,
    job_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    buyer VARCHAR(180) NOT NULL,
    contractor VARCHAR(180) NOT NULL DEFAULT '',
    locality VARCHAR(180) NOT NULL,
    ref_number VARCHAR(120) NOT NULL DEFAULT '',
    external_url VARCHAR(1000) NOT NULL DEFAULT '',
    industry VARCHAR(16) NOT NULL,
    deadline DATETIME NOT NULL,
    scope TEXT NOT NULL,
    bill TEXT NOT NULL,
    requirements TEXT NOT NULL,
    deposit_cents BIGINT UNSIGNED NOT NULL,
    quote_net BIGINT UNSIGNED NOT NULL,
    quote_gross BIGINT UNSIGNED NOT NULL,
    expected_cost BIGINT UNSIGNED NOT NULL,
    status VARCHAR(16) NOT NULL,
    rivals JSON NOT NULL,
    checklist JSON NOT NULL,
    notes TEXT NOT NULL,
    updated_at DATETIME NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY erp_tender_job (job_id),
    KEY erp_tender_deadline (status,deadline),
    CONSTRAINT erp_tender_client_fk FOREIGN KEY (person_id) REFERENCES af_sales_clients(id),
    CONSTRAINT erp_tender_worksheet_fk FOREIGN KEY (worksheet_id) REFERENCES af_sales_worksheets(id),
    CONSTRAINT erp_tender_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
