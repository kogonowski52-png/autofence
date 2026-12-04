CREATE TABLE IF NOT EXISTS af_catalog_categories (
    slug VARCHAR(80) CHARACTER SET ascii PRIMARY KEY,
    label VARCHAR(100) NOT NULL,
    section VARCHAR(60) NOT NULL,
    description TEXT NOT NULL,
    question VARCHAR(180) NOT NULL,
    answer TEXT NOT NULL,
    family VARCHAR(45) CHARACTER SET ascii NOT NULL DEFAULT '',
    image VARCHAR(100) CHARACTER SET ascii NOT NULL DEFAULT '',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_brands (
    slug VARCHAR(65) CHARACTER SET ascii PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    website VARCHAR(254) NOT NULL DEFAULT '',
    notes VARCHAR(300) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_products (
    sku VARCHAR(65) CHARACTER SET ascii PRIMARY KEY,
    slug VARCHAR(90) CHARACTER SET ascii NOT NULL UNIQUE,
    category VARCHAR(80) CHARACTER SET ascii NOT NULL,
    brand VARCHAR(65) CHARACTER SET ascii NOT NULL,
    name VARCHAR(150) NOT NULL,
    status VARCHAR(16) CHARACTER SET ascii NOT NULL DEFAULT 'draft',
    intro VARCHAR(300) NOT NULL,
    description TEXT NOT NULL,
    material VARCHAR(100) NOT NULL DEFAULT '',
    privacy VARCHAR(16) CHARACTER SET ascii NOT NULL DEFAULT '',
    usage_text VARCHAR(160) NOT NULL DEFAULT '',
    unit VARCHAR(12) NOT NULL DEFAULT 'szt.',
    height_mm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    color VARCHAR(12) CHARACTER SET ascii NOT NULL DEFAULT '',
    price_net INT UNSIGNED NULL,
    labor_net INT UNSIGNED NULL,
    approved TINYINT UNSIGNED NOT NULL DEFAULT 0,
    spec JSON NOT NULL,
    gallery JSON NOT NULL,
    seo_title VARCHAR(140) NOT NULL DEFAULT '',
    seo_description VARCHAR(300) NOT NULL DEFAULT '',
    document_url VARCHAR(400) NOT NULL DEFAULT '',
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX af_catalog_listing (status,category,sort_order,sku),
    INDEX af_catalog_brand (brand,status),
    INDEX af_catalog_price (status,price_net),
    CONSTRAINT af_catalog_product_category FOREIGN KEY (category) REFERENCES af_catalog_categories(slug),
    CONSTRAINT af_catalog_product_brand FOREIGN KEY (brand) REFERENCES af_catalog_brands(slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_variants (
    sku VARCHAR(65) CHARACTER SET ascii PRIMARY KEY,
    product_sku VARCHAR(65) CHARACTER SET ascii NOT NULL,
    label VARCHAR(130) NOT NULL,
    height_mm SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    color VARCHAR(12) CHARACTER SET ascii NOT NULL DEFAULT '',
    price_net INT UNSIGNED NULL,
    labor_net INT UNSIGNED NULL,
    spec JSON NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 100,
    INDEX af_catalog_variants_parent (product_sku,sort_order),
    INDEX af_catalog_variants_filter (color,height_mm,product_sku),
    CONSTRAINT af_catalog_variant_product FOREIGN KEY (product_sku) REFERENCES af_catalog_products(sku)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_rates (
    rate_key VARCHAR(140) CHARACTER SET ascii PRIMARY KEY,
    amount INT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_catalog_price_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject VARCHAR(150) NOT NULL,
    old_value JSON NULL,
    new_value JSON NOT NULL,
    actor BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX af_catalog_price_subject (subject,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_audit (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor BIGINT UNSIGNED NOT NULL,
    action_name VARCHAR(80) NOT NULL,
    subject VARCHAR(160) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_media (
    id CHAR(32) CHARACTER SET ascii PRIMARY KEY,
    extension VARCHAR(5) CHARACTER SET ascii NOT NULL,
    thumb_extension VARCHAR(5) CHARACTER SET ascii NOT NULL DEFAULT '',
    alt_text VARCHAR(220) NOT NULL,
    width SMALLINT UNSIGNED NOT NULL,
    height SMALLINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_catalog_options (
    option_key VARCHAR(180) CHARACTER SET ascii PRIMARY KEY,
    value_json JSON NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
