CREATE DATABASE IF NOT EXISTS vehicle_repair_shop
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE vehicle_repair_shop;

CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(40) NOT NULL UNIQUE,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'mechanic') NOT NULL DEFAULT 'mechanic',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customers (
    customer_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL DEFAULT '',
    email VARCHAR(190) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicles (
    vehicle_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    plate_no VARCHAR(15) NOT NULL UNIQUE,
    model VARCHAR(120) NOT NULL,
    year SMALLINT UNSIGNED NOT NULL,
    CONSTRAINT fk_vehicles_customer
        FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_vehicles_customer (customer_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS repair_jobs (
    job_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehicle_id INT UNSIGNED NOT NULL,
    mechanic_id INT UNSIGNED NULL,
    description TEXT NOT NULL,
    cost DECIMAL(10, 2) UNSIGNED NOT NULL DEFAULT 0.00,
    status ENUM('booked', 'in_progress', 'completed', 'cancelled') NOT NULL DEFAULT 'booked',
    completed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jobs_vehicle
        FOREIGN KEY (vehicle_id) REFERENCES vehicles(vehicle_id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_jobs_mechanic
        FOREIGN KEY (mechanic_id) REFERENCES users(user_id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_jobs_vehicle (vehicle_id),
    INDEX idx_jobs_mechanic_status (mechanic_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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
