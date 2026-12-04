CREATE TABLE IF NOT EXISTS af_shared_plans (
    token_hash BINARY(32) NOT NULL PRIMARY KEY,
    project_json JSON NOT NULL,
    created_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_shared_plan_expiry (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
