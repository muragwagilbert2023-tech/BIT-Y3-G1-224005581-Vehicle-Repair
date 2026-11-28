USE vehicle_repair_shop;

INSERT INTO users (user_id, username, email, password_hash, role) VALUES
(1, 'admin', 'admin@repair.local', '$2y$10$4t9N3a/02zoDk/hcBVX7c.nbiFvN7vfgQ6juFLuqgvuBj5lyFVRqO', 'admin'),
(2, 'sam.mechanic', 'sam@repair.local', '$2y$10$4t9N3a/02zoDk/hcBVX7c.nbiFvN7vfgQ6juFLuqgvuBj5lyFVRqO', 'mechanic'),
(3, 'lee.mechanic', 'lee@repair.local', '$2y$10$4t9N3a/02zoDk/hcBVX7c.nbiFvN7vfgQ6juFLuqgvuBj5lyFVRqO', 'mechanic');

INSERT INTO customers (customer_id, full_name, phone, email) VALUES
(1, 'Jordan Blake', '+1 555 0101', 'jordan@example.test'),
(2, 'Avery Chen', '+1 555 0102', 'avery@example.test'),
(3, 'Morgan Patel', '+1 555 0103', 'morgan@example.test');

INSERT INTO vehicles (vehicle_id, customer_id, plate_no, model, year) VALUES
(1, 1, 'RSH-204', 'Toyota Corolla', 2019),
(2, 1, 'RSH-205', 'Honda Civic', 2021),
(3, 2, 'RSH-310', 'Ford Ranger', 2018),
(4, 3, 'RSH-417', 'Volkswagen Golf', 2020);

INSERT INTO parts (part_id, part_no, part_name, description, unit_price) VALUES
(1, 'FILTER-001', 'Oil filter', 'Standard engine oil filter', 14.50),
(2, 'OIL-5W30', 'Engine oil 5W-30', 'One litre container', 9.75),
(3, 'BRAKE-PAD-01', 'Front brake pads', 'Front axle pad set', 84.00);

INSERT INTO repair_jobs (job_id, vehicle_id, mechanic_id, description, cost, status, completed_at) VALUES
(1, 1, 2, 'Oil and filter service', 89.50, 'completed', '2026-09-10 14:30:00'),
(2, 3, 3, 'Brake inspection and pad replacement', 240.00, 'in_progress', NULL),
(3, 4, 2, 'Diagnostic check and engine warning review', 65.00, 'booked', NULL);

INSERT INTO job_parts (job_id, part_id, quantity, unit_price) VALUES
(1, 1, 1.00, 14.50),
(1, 2, 4.00, 9.75),
(2, 3, 1.00, 84.00);
