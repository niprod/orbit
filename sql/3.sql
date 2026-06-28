ALTER TABLE departments
    ADD COLUMN responsible_user_id BIGINT UNSIGNED NULL AFTER code,
    ADD KEY idx_departments_responsible_user_id (responsible_user_id),
    ADD CONSTRAINT fk_departments_responsible_user
        FOREIGN KEY (responsible_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE;
