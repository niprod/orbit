ALTER TABLE activities
    ADD COLUMN role_id BIGINT UNSIGNED NULL AFTER parent_activity_id,
    ADD KEY idx_activities_role_id (role_id),
    ADD CONSTRAINT fk_activities_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE;

CREATE TEMPORARY TABLE tmp_activity_role_choices AS
SELECT activity_id, MIN(role_id) AS role_id
FROM activity_role_loads
GROUP BY activity_id;

CREATE TEMPORARY TABLE tmp_activity_load_rollups AS
SELECT
    MIN(l.id) AS keep_id,
    l.activity_id,
    c.role_id,
    l.month_key,
    SUM(l.load_value) AS load_value
FROM activity_role_loads l
INNER JOIN tmp_activity_role_choices c ON c.activity_id = l.activity_id
GROUP BY l.activity_id, c.role_id, l.month_key;

DELETE l
FROM activity_role_loads l
INNER JOIN tmp_activity_role_choices c ON c.activity_id = l.activity_id
LEFT JOIN tmp_activity_load_rollups r ON r.keep_id = l.id
WHERE r.keep_id IS NULL;

UPDATE activity_role_loads l
INNER JOIN tmp_activity_load_rollups r ON r.keep_id = l.id
SET
    l.role_id = r.role_id,
    l.load_value = r.load_value;

UPDATE activities a
INNER JOIN tmp_activity_role_choices c ON c.activity_id = a.id
SET a.role_id = c.role_id
WHERE a.role_id IS NULL;

DROP TEMPORARY TABLE tmp_activity_load_rollups;
DROP TEMPORARY TABLE tmp_activity_role_choices;
