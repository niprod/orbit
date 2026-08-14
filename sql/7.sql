ALTER TABLE projects
    ADD COLUMN deleted_at DATETIME NULL AFTER updated_at,
    ADD COLUMN deleted_by_user_id BIGINT UNSIGNED NULL AFTER deleted_at,
    ADD KEY idx_projects_deleted_at (deleted_at),
    ADD KEY idx_projects_deleted_by_user_id (deleted_by_user_id),
    ADD CONSTRAINT fk_projects_deleted_by_user
        FOREIGN KEY (deleted_by_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;
