CREATE TABLE IF NOT EXISTS af_seo_articles (
    slug VARCHAR(90) CHARACTER SET ascii PRIMARY KEY,
    status VARCHAR(16) CHARACTER SET ascii NOT NULL,
    payload LONGTEXT NOT NULL,
    publish_at DATETIME NULL,
    review_on DATE NULL,
    updated_by INT UNSIGNED NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY af_seo_articles_publication (status,publish_at),
    KEY af_seo_articles_review (review_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS af_seo_article_revisions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(90) CHARACTER SET ascii NOT NULL,
    payload LONGTEXT NOT NULL,
    changed_by INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY af_seo_article_revision_slug (slug,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
