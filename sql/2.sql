CREATE TABLE employees (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    first_name VARCHAR(120) NOT NULL,
    last_name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_employees_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employee_team_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id BIGINT UNSIGNED NOT NULL,
    team_id BIGINT UNSIGNED NOT NULL,
    start_month CHAR(7) NOT NULL,
    end_month CHAR(7) NULL,
    occupation_percent DECIMAL(5,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_employee_team_assignments_employee_period (employee_id, start_month, end_month),
    KEY idx_employee_team_assignments_team_period (team_id, start_month, end_month),
    CONSTRAINT fk_employee_team_assignments_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_employee_team_assignments_team
        FOREIGN KEY (team_id) REFERENCES teams (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_employee_team_assignments_occupation CHECK (
        occupation_percent >= 0 AND occupation_percent <= 100
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employee_role_assignments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_team_assignment_id BIGINT UNSIGNED NOT NULL,
    role_id BIGINT UNSIGNED NOT NULL,
    start_month CHAR(7) NOT NULL,
    end_month CHAR(7) NULL,
    allocation_percent DECIMAL(5,2) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_employee_role_assignments_assignment_role_start (employee_team_assignment_id, role_id, start_month),
    KEY idx_employee_role_assignments_role_id (role_id),
    KEY idx_employee_role_assignments_assignment_period (employee_team_assignment_id, start_month, end_month),
    CONSTRAINT fk_employee_role_assignments_assignment
        FOREIGN KEY (employee_team_assignment_id) REFERENCES employee_team_assignments (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_employee_role_assignments_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_employee_role_assignments_allocation CHECK (
        allocation_percent >= 0 AND allocation_percent <= 100
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
