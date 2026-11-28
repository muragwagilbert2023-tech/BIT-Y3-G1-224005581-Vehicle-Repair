USE vehicle_repair_shop;

ALTER TABLE repair_jobs
    DROP FOREIGN KEY fk_jobs_mechanic;

ALTER TABLE repair_jobs
    MODIFY mechanic_id INT UNSIGNED NULL;

ALTER TABLE repair_jobs
    ADD CONSTRAINT fk_jobs_mechanic
        FOREIGN KEY (mechanic_id) REFERENCES users(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE;

CREATE TABLE IF NOT EXISTS parts (
    part_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    part_no VARCHAR(40) NOT NULL UNIQUE,
    part_name VARCHAR(120) NOT NULL,
    description TEXT NULL,
    unit_price DECIMAL(10, 2) UNSIGNED NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_parts (
    job_id INT UNSIGNED NOT NULL,
    part_id INT UNSIGNED NOT NULL,
    quantity DECIMAL(8, 2) UNSIGNED NOT NULL,
    unit_price DECIMAL(10, 2) UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (job_id, part_id),
    CONSTRAINT fk_job_parts_job
        FOREIGN KEY (job_id) REFERENCES repair_jobs(job_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_job_parts_part
        FOREIGN KEY (part_id) REFERENCES parts(part_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_job_parts_part (part_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
