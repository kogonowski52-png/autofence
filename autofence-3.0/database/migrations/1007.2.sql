CREATE TABLE IF NOT EXISTS af_erp_employees (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(254) NOT NULL DEFAULT '',
    phone VARCHAR(32) NOT NULL DEFAULT '',
    kind VARCHAR(16) NOT NULL DEFAULT 'employee',
    rate_cents INT UNSIGNED NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY erp_employee_account (account_id),
    KEY erp_employee_roster (active, name),
    CONSTRAINT erp_employee_user_fk FOREIGN KEY (account_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_crews (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    notes TEXT NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY erp_crew_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_crew_members (
    crew_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (crew_id, employee_id),
    KEY erp_members_employee (employee_id, crew_id),
    CONSTRAINT erp_member_crew_fk FOREIGN KEY (crew_id) REFERENCES af_erp_crews(id),
    CONSTRAINT erp_member_employee_fk FOREIGN KEY (employee_id) REFERENCES af_erp_employees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_measurements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    client_id BIGINT UNSIGNED NULL,
    quote_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    address VARCHAR(300) NOT NULL,
    measured_at DATETIME NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    payload JSON NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    KEY erp_measurement_client (client_id, id),
    KEY erp_measurement_quote (quote_id, id),
    CONSTRAINT erp_measurement_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id),
    CONSTRAINT erp_measurement_quote_fk FOREIGN KEY (quote_id) REFERENCES quote_requests(id),
    CONSTRAINT erp_measurement_actor_fk FOREIGN KEY (actor) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NULL,
    offer_id BIGINT UNSIGNED NULL,
    offer_revision INT UNSIGNED NULL,
    snapshot JSON NOT NULL,
    client_id BIGINT UNSIGNED NULL,
    quote_id BIGINT UNSIGNED NULL,
    measurement_id BIGINT UNSIGNED NULL,
    crew_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    address VARCHAR(300) NOT NULL,
    work_scope TEXT NOT NULL,
    project_json JSON NOT NULL,
    contract_net BIGINT UNSIGNED NOT NULL,
    contract_gross BIGINT UNSIGNED NOT NULL,
    planned_cost BIGINT UNSIGNED NOT NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'planning',
    progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
    checklist JSON NOT NULL,
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY erp_job_number (number),
    UNIQUE KEY erp_job_offer (offer_id),
    KEY erp_job_client (client_id, id),
    KEY erp_job_status (status, id),
    KEY erp_job_crew (crew_id, status),
    CONSTRAINT erp_job_version_fk FOREIGN KEY (offer_id,offer_revision) REFERENCES af_sales_versions(offer_id,revision),
    CONSTRAINT erp_job_client_fk FOREIGN KEY (client_id) REFERENCES af_sales_clients(id),
    CONSTRAINT erp_job_quote_fk FOREIGN KEY (quote_id) REFERENCES quote_requests(id),
    CONSTRAINT erp_job_measurement_fk FOREIGN KEY (measurement_id) REFERENCES af_erp_measurements(id),
    CONSTRAINT erp_job_crew_fk FOREIGN KEY (crew_id) REFERENCES af_erp_crews(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_job_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    employee_id BIGINT UNSIGNED NULL,
    kind VARCHAR(16) NOT NULL,
    entry_date DATE NOT NULL,
    minutes INT UNSIGNED NULL,
    cost_cents BIGINT UNSIGNED NULL,
    body TEXT NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    KEY erp_job_log (job_id,id),
    KEY erp_employee_hours (employee_id,entry_date),
    CONSTRAINT erp_log_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_log_employee_fk FOREIGN KEY (employee_id) REFERENCES af_erp_employees(id),
    CONSTRAINT erp_log_actor_fk FOREIGN KEY (actor) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_job_tasks (
    task_id BIGINT UNSIGNED PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    KEY erp_job_task (job_id,task_id),
    CONSTRAINT erp_job_task_task_fk FOREIGN KEY (task_id) REFERENCES af_crm_tasks(id),
    CONSTRAINT erp_job_task_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_schedule_lock (
    id TINYINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_calendar (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    crew_id BIGINT UNSIGNED NULL,
    job_id BIGINT UNSIGNED NULL,
    measurement_id BIGINT UNSIGNED NULL,
    title VARCHAR(180) NOT NULL,
    kind VARCHAR(16) NOT NULL,
    starts_at DATETIME NOT NULL,
    ends_at DATETIME NOT NULL,
    notes TEXT NOT NULL,
    cancelled_at DATETIME NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    KEY erp_calendar_time (cancelled_at, starts_at, ends_at),
    KEY erp_calendar_crew_time (crew_id, cancelled_at, starts_at, ends_at),
    KEY erp_calendar_job (job_id, starts_at),
    KEY erp_calendar_measurement (measurement_id, starts_at),
    CONSTRAINT erp_calendar_crew_fk FOREIGN KEY (crew_id) REFERENCES af_erp_crews(id),
    CONSTRAINT erp_calendar_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_calendar_measurement_fk FOREIGN KEY (measurement_id) REFERENCES af_erp_measurements(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_files (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    scope VARCHAR(24) NOT NULL,
    record_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    mime VARCHAR(32) NOT NULL,
    label VARCHAR(130) NOT NULL,
    content MEDIUMBLOB NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY erp_file_scope (scope, record_id, id),
    CONSTRAINT erp_file_user_fk FOREIGN KEY (uploaded_by) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
