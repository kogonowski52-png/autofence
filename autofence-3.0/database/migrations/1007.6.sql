CREATE TABLE IF NOT EXISTS af_erp_user_access (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    role_key VARCHAR(24) NOT NULL,
    permissions JSON NULL,
    disabled_at DATETIME NULL,
    totp_secret VARBINARY(255) NULL,
    totp_counter BIGINT UNSIGNED NULL,
    CONSTRAINT erp_access_user_fk FOREIGN KEY (user_id) REFERENCES af_admins(id)
) ENGINE=InnoDB;

INSERT INTO af_erp_user_access(user_id,role_key)
SELECT a.id,CASE WHEN e.id IS NOT NULL THEN 'installer' WHEN a.id=(
    SELECT MIN(x.id) FROM af_admins x LEFT JOIN af_erp_employees y ON y.account_id=x.id WHERE y.id IS NULL
) THEN 'owner' ELSE 'administrator' END
FROM af_admins a LEFT JOIN af_erp_employees e ON e.account_id=a.id
ON DUPLICATE KEY UPDATE user_id=VALUES(user_id);

CREATE TABLE IF NOT EXISTS af_erp_password_resets (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash BINARY(32) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    UNIQUE KEY erp_reset_token (token_hash),
    KEY erp_reset_user (user_id,used_at),
    CONSTRAINT erp_reset_user_fk FOREIGN KEY (user_id) REFERENCES af_admins(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_login_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    outcome VARCHAR(12) NOT NULL,
    visitor BINARY(32) NOT NULL,
    created_at DATETIME NOT NULL,
    KEY erp_login_user (user_id,id),
    KEY erp_login_period (created_at,id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS af_erp_alerts (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    source_key VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    module VARCHAR(32) NOT NULL,
    label VARCHAR(130) NOT NULL,
    path VARCHAR(250) NOT NULL,
    read_at DATETIME NULL,
    last_seen DATETIME NOT NULL,
    mailed_at DATETIME NULL,
    created_at DATETIME NOT NULL,
    UNIQUE KEY erp_alert_dedup (user_id,source_key),
    KEY erp_unread (user_id,read_at,last_seen),
    CONSTRAINT erp_alert_user_fk FOREIGN KEY (user_id) REFERENCES af_admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
