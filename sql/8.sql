UPDATE projects
SET status = 'active'
WHERE status = 'draft';

ALTER TABLE projects
    MODIFY status ENUM('active', 'archived', 'cancelled') NOT NULL DEFAULT 'active';
