CREATE TABLE IF NOT EXISTS af_erp_stock (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(65) NOT NULL,
    name VARCHAR(180) NOT NULL,
    category VARCHAR(24) NOT NULL,
    unit VARCHAR(12) NOT NULL,
    bin_location VARCHAR(120) NOT NULL DEFAULT '',
    minimum_qty BIGINT UNSIGNED NOT NULL DEFAULT 0,
    on_hand BIGINT UNSIGNED NOT NULL DEFAULT 0,
    reserved BIGINT UNSIGNED NOT NULL DEFAULT 0,
    unit_cost BIGINT UNSIGNED NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY erp_stock_sku (sku),
    KEY erp_stock_category (active, category, name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_job_materials (
    job_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    source VARCHAR(24) NOT NULL,
    source_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
    quantity BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (job_id,item_id,source,source_id),
    KEY erp_job_material_item (item_id),
    CONSTRAINT erp_need_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_need_stock_fk FOREIGN KEY (item_id) REFERENCES af_erp_stock(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_stock_allocations (
    item_id BIGINT UNSIGNED NOT NULL,
    job_id BIGINT UNSIGNED NOT NULL,
    quantity BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (item_id,job_id),
    KEY erp_allocation_job (job_id,item_id),
    CONSTRAINT erp_allocation_stock_fk FOREIGN KEY (item_id) REFERENCES af_erp_stock(id),
    CONSTRAINT erp_allocation_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_production_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    worksheet_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(180) NOT NULL,
    snapshot JSON NOT NULL,
    fittings TEXT NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY erp_workshop_job_worksheet (job_id,worksheet_id),
    KEY erp_workshop_recent (id,job_id),
    CONSTRAINT erp_workshop_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_workshop_sheet_fk FOREIGN KEY (worksheet_id) REFERENCES af_sales_worksheets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_production_steps (
    production_id BIGINT UNSIGNED NOT NULL,
    stage VARCHAR(24) NOT NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'pending',
    owner_id BIGINT UNSIGNED NULL,
    due_at DATETIME NULL,
    notes TEXT NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (production_id,stage),
    KEY erp_production_step_queue (status,due_at,owner_id),
    CONSTRAINT erp_step_production_fk FOREIGN KEY (production_id) REFERENCES af_erp_production_orders(id),
    CONSTRAINT erp_step_owner_fk FOREIGN KEY (owner_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_suppliers (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,
    nip VARCHAR(24) NOT NULL DEFAULT '',
    address VARCHAR(300) NOT NULL DEFAULT '',
    representative VARCHAR(150) NOT NULL DEFAULT '',
    email VARCHAR(254) NOT NULL DEFAULT '',
    phone VARCHAR(32) NOT NULL DEFAULT '',
    terms TEXT NOT NULL,
    notes TEXT NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    KEY erp_supplier_name (active,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_supplier_prices (
    supplier_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    unit_price BIGINT UNSIGNED NOT NULL,
    discount SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    lead_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (supplier_id,item_id),
    KEY erp_supplier_price_item (item_id),
    CONSTRAINT erp_price_supplier_fk FOREIGN KEY (supplier_id) REFERENCES af_erp_suppliers(id),
    CONSTRAINT erp_price_item_fk FOREIGN KEY (item_id) REFERENCES af_erp_stock(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_purchase_orders (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    number VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NULL,
    supplier_id BIGINT UNSIGNED NOT NULL,
    job_id BIGINT UNSIGNED NULL,
    status VARCHAR(16) NOT NULL DEFAULT 'draft',
    source VARCHAR(24) NOT NULL,
    payment VARCHAR(16) NOT NULL DEFAULT 'unpaid',
    delivery_due DATE NULL,
    supplier_snapshot JSON NOT NULL,
    notes TEXT NOT NULL,
    mail_status VARCHAR(16) NOT NULL DEFAULT '',
    created_at DATETIME NOT NULL,
    updated_at DATETIME NOT NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    UNIQUE KEY erp_purchase_number (number),
    KEY erp_purchase_supplier (supplier_id,id),
    KEY erp_purchase_job (job_id,status),
    CONSTRAINT erp_purchase_supplier_fk FOREIGN KEY (supplier_id) REFERENCES af_erp_suppliers(id),
    CONSTRAINT erp_purchase_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_purchase_lines (
    purchase_id BIGINT UNSIGNED NOT NULL,
    item_id BIGINT UNSIGNED NOT NULL,
    sku VARCHAR(65) NOT NULL,
    name VARCHAR(180) NOT NULL,
    unit VARCHAR(12) NOT NULL,
    quantity BIGINT UNSIGNED NOT NULL,
    rate_cents BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (purchase_id,item_id),
    KEY erp_purchase_line_item (item_id,purchase_id),
    CONSTRAINT erp_purchase_line_order_fk FOREIGN KEY (purchase_id) REFERENCES af_erp_purchase_orders(id),
    CONSTRAINT erp_purchase_line_stock_fk FOREIGN KEY (item_id) REFERENCES af_erp_stock(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_stock_moves (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_id BIGINT UNSIGNED NOT NULL,
    job_id BIGINT UNSIGNED NULL,
    purchase_id BIGINT UNSIGNED NULL,
    kind VARCHAR(16) NOT NULL,
    quantity BIGINT UNSIGNED NOT NULL,
    delta_on_hand BIGINT NOT NULL,
    delta_reserved BIGINT NOT NULL,
    unit_cost BIGINT UNSIGNED NOT NULL,
    request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    request_hash BINARY(32) NOT NULL,
    notes TEXT NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY erp_move_request (request_key),
    KEY erp_move_item (item_id,id),
    KEY erp_move_job (job_id,item_id,kind,id),
    CONSTRAINT erp_move_item_fk FOREIGN KEY (item_id) REFERENCES af_erp_stock(id),
    CONSTRAINT erp_move_job_fk FOREIGN KEY (job_id) REFERENCES af_erp_jobs(id),
    CONSTRAINT erp_move_purchase_fk FOREIGN KEY (purchase_id) REFERENCES af_erp_purchase_orders(id),
    CONSTRAINT erp_move_actor_fk FOREIGN KEY (actor) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS af_erp_procurement_lock (
    id TINYINT UNSIGNED PRIMARY KEY
) ENGINE=InnoDB;
