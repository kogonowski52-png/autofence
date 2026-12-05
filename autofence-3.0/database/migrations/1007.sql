CREATE TABLE IF NOT EXISTS af_crm_client_profiles (
    client_id BIGINT UNSIGNED PRIMARY KEY,
    archived_at DATETIME NULL,
    merged_into BIGINT UNSIGNED NULL,
    KEY crm_client_archive (archived_at, client_id),
    CONSTRAINT crm_profile_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id),
    CONSTRAINT crm_profile_merge_fk FOREIGN KEY (merged_into) REFERENCES af_sales_clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_crm_client_tags (
    client_id BIGINT UNSIGNED NOT NULL,
    tag VARCHAR(48) NOT NULL,
    PRIMARY KEY (client_id, tag),
    KEY crm_tag_client (tag, client_id),
    CONSTRAINT crm_tag_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_crm_client_sites (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    label VARCHAR(100) NOT NULL,
    address VARCHAR(300) NOT NULL,
    KEY crm_site_client (client_id, id),
    CONSTRAINT crm_site_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_crm_contacts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NOT NULL,
    kind VARCHAR(16) NOT NULL,
    body TEXT NOT NULL,
    occurred_at DATETIME NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    KEY crm_contact_client (client_id, occurred_at, id),
    CONSTRAINT crm_contact_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id),
    CONSTRAINT crm_contact_actor_fk FOREIGN KEY (actor) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_crm_deals (
    quote_id BIGINT UNSIGNED PRIMARY KEY,
    stage VARCHAR(24) NOT NULL,
    owner_id BIGINT UNSIGNED NULL,
    due_at DATETIME NULL,
    priority VARCHAR(12) NOT NULL DEFAULT 'normal',
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL,
    KEY crm_deal_stage (stage, due_at),
    KEY crm_deal_owner (owner_id, due_at),
    CONSTRAINT crm_deal_quote_fk FOREIGN KEY (quote_id) REFERENCES quote_requests(id),
    CONSTRAINT crm_deal_staff_fk FOREIGN KEY (owner_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_crm_tasks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NULL,
    quote_id BIGINT UNSIGNED NULL,
    owner_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    kind VARCHAR(24) NOT NULL,
    notes TEXT NOT NULL,
    checklist JSON NOT NULL,
    priority VARCHAR(12) NOT NULL,
    due_at DATETIME NOT NULL,
    reminder_at DATETIME NULL,
    frequency VARCHAR(12) NOT NULL DEFAULT '',
    recurrence_day TINYINT UNSIGNED NOT NULL DEFAULT 0,
    previous_id BIGINT UNSIGNED NULL,
    completed_at DATETIME NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    updated_at DATETIME NOT NULL,
    UNIQUE KEY crm_task_instance (previous_id),
    KEY crm_task_queue (owner_id, completed_at, due_at),
    KEY crm_task_deadline (completed_at, due_at),
    KEY crm_task_reminder (completed_at, reminder_at),
    KEY crm_task_client (client_id, id),
    KEY crm_task_deal (quote_id, id),
    CONSTRAINT crm_task_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id),
    CONSTRAINT crm_task_quote_fk FOREIGN KEY (quote_id) REFERENCES quote_requests(id),
    CONSTRAINT crm_task_owner_fk FOREIGN KEY (owner_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
