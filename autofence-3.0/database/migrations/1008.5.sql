CREATE TABLE IF NOT EXISTS af_seo_leads (
    quote_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
    form_key VARCHAR(24) CHARACTER SET ascii NOT NULL,
    entry_path VARCHAR(240) CHARACTER SET ascii NOT NULL DEFAULT '',
    campaign_source VARCHAR(90) CHARACTER SET ascii NOT NULL DEFAULT '',
    campaign_json JSON NOT NULL,
    context_json JSON NOT NULL,
    is_demo TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY af_seo_lead_reporting (is_demo,created_at,campaign_source),
    CONSTRAINT af_seo_lead_quote FOREIGN KEY (quote_id) REFERENCES quote_requests (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
