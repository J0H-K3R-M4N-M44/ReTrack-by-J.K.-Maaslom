CREATE TABLE IF NOT EXISTS catalog_entries (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kind VARCHAR(12) NOT NULL,
    parent_id BIGINT UNSIGNED NULL,
    parent_kind VARCHAR(12) NULL,
    name VARCHAR(160) NOT NULL,
    category VARCHAR(60) NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    legacy_id INT UNSIGNED NULL,
    unique_scope BIGINT UNSIGNED GENERATED ALWAYS AS
        (CASE WHEN kind='issue' THEN NULL ELSE COALESCE(parent_id,0) END) STORED,
    UNIQUE KEY entry_kind (id,kind),
    UNIQUE KEY legacy_entry (kind,legacy_id),
    UNIQUE KEY catalog_name (kind,unique_scope,name),
    KEY catalog_active (kind,is_active,name),
    FOREIGN KEY (parent_id,parent_kind) REFERENCES catalog_entries(id,kind),
    CHECK ((parent_id IS NULL) = (parent_kind IS NULL)),
    CHECK ((kind='type' AND parent_id IS NULL)
        OR (kind='brand' AND parent_id IS NOT NULL AND parent_kind='type')
        OR (kind='model' AND parent_id IS NOT NULL AND parent_kind='brand')
        OR (kind='issue' AND category IS NOT NULL AND (parent_id IS NULL OR parent_kind='type')))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
