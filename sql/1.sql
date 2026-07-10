CREATE TABLE departments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_departments_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(120) NOT NULL,
    last_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    responsible_user_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_services_department_id (department_id),
    KEY idx_services_responsible_user_id (responsible_user_id),
    CONSTRAINT fk_services_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_services_responsible_user
        FOREIGN KEY (responsible_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE teams (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id BIGINT UNSIGNED NULL,
    service_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_teams_department_id (department_id),
    KEY idx_teams_service_id (service_id),
    CONSTRAINT fk_teams_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_teams_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_permissions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    role ENUM('viewer_only', 'manager', 'admin') NOT NULL,
    scope_level ENUM('service', 'department', 'society') NULL,
    department_id BIGINT UNSIGNED NULL,
    service_id BIGINT UNSIGNED NULL,
    manager_visibility ENUM('own_and_below', 'include_parent', 'global') NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_permissions_user_id (user_id),
    KEY idx_user_permissions_role (role),
    KEY idx_user_permissions_scope_level (scope_level),
    KEY idx_user_permissions_department_id (department_id),
    KEY idx_user_permissions_service_id (service_id),
    CONSTRAINT fk_user_permissions_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_user_permissions_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_user_permissions_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    department_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_department_name (department_id, name),
    KEY idx_roles_department_id (department_id),
    CONSTRAINT fk_roles_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_team_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    team_id BIGINT UNSIGNED NOT NULL,
    start_month CHAR(7) NOT NULL,
    end_month CHAR(7) NULL,
    occupation_percent DECIMAL(5,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_user_team_assignments_user_period (user_id, start_month, end_month),
    KEY idx_user_team_assignments_team_period (team_id, start_month, end_month),
    CONSTRAINT fk_user_team_assignments_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_user_team_assignments_team
        FOREIGN KEY (team_id) REFERENCES teams (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_user_team_assignments_occupation CHECK (
        occupation_percent >= 0 AND occupation_percent <= 100
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_role_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_team_assignment_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    start_month CHAR(7) NOT NULL,
    end_month CHAR(7) NULL,
    allocation_percent DECIMAL(5,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user_role_assignments_assignment_role_start (user_team_assignment_id, role_id, start_month),
    KEY idx_user_role_assignments_role_id (role_id),
    KEY idx_user_role_assignments_assignment_period (user_team_assignment_id, start_month, end_month),
    CONSTRAINT fk_user_role_assignments_assignment
        FOREIGN KEY (user_team_assignment_id) REFERENCES user_team_assignments (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_user_role_assignments_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_user_role_assignments_allocation CHECK (
        allocation_percent >= 0 AND allocation_percent <= 100
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    parent_project_id BIGINT UNSIGNED NULL,
    organization_level ENUM('team', 'service', 'department', 'society') NOT NULL,
    department_id BIGINT UNSIGNED NULL,
    service_id BIGINT UNSIGNED NULL,
    team_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(100) NOT NULL,
    description TEXT NULL,
    is_program TINYINT(1) NOT NULL DEFAULT 0,
    has_level_skip TINYINT(1) NOT NULL DEFAULT 0,
    status ENUM('draft', 'active', 'archived') NOT NULL DEFAULT 'draft',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_projects_code (code),
    KEY idx_projects_parent_project_id (parent_project_id),
    KEY idx_projects_organization_level (organization_level),
    KEY idx_projects_department_id (department_id),
    KEY idx_projects_service_id (service_id),
    KEY idx_projects_team_id (team_id),
    CONSTRAINT fk_projects_parent_project
        FOREIGN KEY (parent_project_id) REFERENCES projects (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_projects_department
        FOREIGN KEY (department_id) REFERENCES departments (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_projects_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_projects_team
        FOREIGN KEY (team_id) REFERENCES teams (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_versions (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255) NOT NULL,
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    published_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_project_versions_project_id (project_id),
    KEY idx_project_versions_project_status (project_id, status),
    CONSTRAINT fk_project_versions_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activities (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_version_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    parent_activity_id BIGINT UNSIGNED NULL,
    name VARCHAR(255) NOT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_activities_project_version_id (project_version_id),
    KEY idx_activities_project_id (project_id),
    KEY idx_activities_parent_activity_id (parent_activity_id),
    KEY idx_activities_project_parent_sort (project_id, parent_activity_id, sort_order),
    KEY idx_activities_start_date (start_date),
    KEY idx_activities_end_date (end_date),
    CONSTRAINT fk_activities_project_version
        FOREIGN KEY (project_version_id) REFERENCES project_versions (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_activities_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_activities_parent_activity
        FOREIGN KEY (parent_activity_id) REFERENCES activities (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_activities_dates CHECK (
        start_date IS NULL
        OR end_date IS NULL
        OR start_date <= end_date
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_role_loads (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    activity_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    month_key CHAR(7) NOT NULL,
    load_value DECIMAL(10,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_activity_role_loads_activity_role_month (activity_id, role_id, month_key),
    KEY idx_activity_role_loads_month_key (month_key),
    KEY idx_activity_role_loads_role_id (role_id),
    CONSTRAINT fk_activity_role_loads_activity
        FOREIGN KEY (activity_id) REFERENCES activities (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_activity_role_loads_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_activity_role_loads_value CHECK (
        load_value >= 0
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE milestones (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id BIGINT UNSIGNED NOT NULL,
    project_version_id BIGINT UNSIGNED NOT NULL,
    stable_key VARCHAR(191) NOT NULL,
    name VARCHAR(255) NOT NULL,
    type ENUM('fixed_date', 'activity_end') NOT NULL,
    visibility ENUM('private', 'public') NOT NULL DEFAULT 'private',
    fixed_date DATE NULL,
    activity_id BIGINT UNSIGNED NULL,
    linked_program_milestone_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_milestones_version_stable_key (project_version_id, stable_key),
    KEY idx_milestones_project_id (project_id),
    KEY idx_milestones_project_version_id (project_version_id),
    KEY idx_milestones_activity_id (activity_id),
    KEY idx_milestones_linked_program_milestone_id (linked_program_milestone_id),
    KEY idx_milestones_visibility (visibility),
    CONSTRAINT fk_milestones_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_milestones_project_version
        FOREIGN KEY (project_version_id) REFERENCES project_versions (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_milestones_activity
        FOREIGN KEY (activity_id) REFERENCES activities (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_milestones_linked_program_milestone
        FOREIGN KEY (linked_program_milestone_id) REFERENCES milestones (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity_milestone_dependencies (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    activity_id BIGINT UNSIGNED NOT NULL,
    source_project_id BIGINT UNSIGNED NOT NULL,
    milestone_stable_key VARCHAR(191) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_activity_milestone_dependencies_unique (activity_id, source_project_id, milestone_stable_key),
    KEY idx_activity_milestone_dependencies_activity_id (activity_id),
    KEY idx_activity_milestone_dependencies_source_project_id (source_project_id),
    KEY idx_activity_milestone_dependencies_stable_key (milestone_stable_key),
    CONSTRAINT fk_activity_milestone_dependencies_activity
        FOREIGN KEY (activity_id) REFERENCES activities (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_activity_milestone_dependencies_source_project
        FOREIGN KEY (source_project_id) REFERENCES projects (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE publication_reports (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    root_project_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    project_version_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    summary TEXT NULL,
    comment TEXT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_publication_reports_root_project_id (root_project_id),
    KEY idx_publication_reports_project_id (project_id),
    KEY idx_publication_reports_project_version_id (project_version_id),
    CONSTRAINT fk_publication_reports_root_project
        FOREIGN KEY (root_project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_publication_reports_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_publication_reports_project_version
        FOREIGN KEY (project_version_id) REFERENCES project_versions (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE publication_report_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    publication_report_id BIGINT UNSIGNED NOT NULL,
    type ENUM('milestone_added', 'milestone_updated', 'milestone_removed', 'dependency_warning', 'dependency_error') NOT NULL,
    severity ENUM('info', 'warning', 'error') NOT NULL,
    message TEXT NOT NULL,
    related_project_id BIGINT UNSIGNED NULL,
    related_activity_id BIGINT UNSIGNED NULL,
    related_milestone_stable_key VARCHAR(191) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_publication_report_items_report_id (publication_report_id),
    KEY idx_publication_report_items_related_project_id (related_project_id),
    CONSTRAINT fk_publication_report_items_report
        FOREIGN KEY (publication_report_id) REFERENCES publication_reports (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
