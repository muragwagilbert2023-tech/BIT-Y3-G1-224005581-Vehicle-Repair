<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class RepairShopModel
{
    private PDO $db;

    private const TABLES = [
        'users' => ['table' => 'users', 'key' => 'user_id', 'fields' => ['username', 'email', 'password_hash', 'role']],
        'customers' => ['table' => 'customers', 'key' => 'customer_id', 'fields' => ['full_name', 'phone', 'email']],
        'vehicles' => ['table' => 'vehicles', 'key' => 'vehicle_id', 'fields' => ['customer_id', 'plate_no', 'model', 'year']],
        'jobs' => ['table' => 'repair_jobs', 'key' => 'job_id', 'fields' => ['vehicle_id', 'mechanic_id', 'description', 'cost', 'status', 'completed_at']],
        'parts' => ['table' => 'parts', 'key' => 'part_id', 'fields' => ['part_no', 'part_name', 'description', 'unit_price']],
    ];

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function listRecords(string $entity, string $search = ''): array
    {
        $queries = [
            'users' => [
                'select' => 'SELECT user_id, username, email, role, created_at FROM users',
                'search' => ['CAST(user_id AS CHAR)', 'username', 'email', 'role'],
                'order' => 'ORDER BY username',
            ],
            'customers' => [
                'select' => 'SELECT customer_id, full_name, phone, email FROM customers',
                'search' => ['CAST(customer_id AS CHAR)', 'full_name', 'phone', 'email'],
                'order' => 'ORDER BY full_name',
            ],
            'vehicles' => [
                'select' => 'SELECT v.vehicle_id, v.plate_no, v.model, v.year, c.full_name AS customer_name
                FROM vehicles v JOIN customers c ON c.customer_id = v.customer_id',
                'search' => ['CAST(v.vehicle_id AS CHAR)', 'v.plate_no', 'v.model', 'CAST(v.year AS CHAR)', 'c.full_name'],
                'order' => 'ORDER BY v.plate_no',
            ],
            'jobs' => [
                'select' => 'SELECT j.job_id, v.plate_no, v.model, c.full_name AS customer_name,
                    COALESCE(u.username, \'Unassigned\') AS mechanic_name,
                    (SELECT GROUP_CONCAT(CONCAT(p.part_name, \' x\', jp.quantity) ORDER BY p.part_name SEPARATOR \', \')
                        FROM job_parts jp JOIN parts p ON p.part_id = jp.part_id WHERE jp.job_id = j.job_id) AS parts_used,
                    j.description, j.cost, j.status, j.completed_at
                FROM repair_jobs j
                JOIN vehicles v ON v.vehicle_id = j.vehicle_id
                JOIN customers c ON c.customer_id = v.customer_id
                LEFT JOIN users u ON u.user_id = j.mechanic_id',
                'search' => [
                    'CAST(j.job_id AS CHAR)', 'v.plate_no', 'v.model', 'c.full_name',
                    'COALESCE(u.username, \'Unassigned\')', 'j.description', 'CAST(j.cost AS CHAR)', 'j.status',
                    '(SELECT GROUP_CONCAT(CONCAT(p.part_name, \' x\', jp.quantity) SEPARATOR \', \')
                        FROM job_parts jp JOIN parts p ON p.part_id = jp.part_id WHERE jp.job_id = j.job_id)',
                ],
                'order' => 'ORDER BY j.job_id DESC',
            ],
            'parts' => [
                'select' => 'SELECT part_id, part_no, part_name, description, unit_price FROM parts',
                'search' => ['CAST(part_id AS CHAR)', 'part_no', 'part_name', 'description', 'CAST(unit_price AS CHAR)'],
                'order' => 'ORDER BY part_name',
            ],
        ];

        $query = $queries[$entity] ?? null;
        if ($query === null) {
            throw new \InvalidArgumentException('Unknown repair shop entity.');
        }

        $sql = $query['select'];
        $parameters = [];
        if ($search !== '') {
            $conditions = [];
            foreach ($query['search'] as $index => $column) {
                $placeholder = ':search_' . $index;
                $conditions[] = $column . ' LIKE ' . $placeholder;
                $parameters[$placeholder] = '%' . $search . '%';
            }
            $sql .= ' WHERE (' . implode(' OR ', $conditions) . ')';
        }
        $sql .= ' ' . $query['order'];

        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function find(string $entity, int $id): ?array
    {
        $definition = self::TABLES[$entity] ?? null;
        if ($definition === null) {
            throw new \InvalidArgumentException('Unknown repair shop entity.');
        }

        $statement = $this->db->prepare(
            'SELECT * FROM ' . $definition['table'] . ' WHERE ' . $definition['key'] . ' = :id'
        );
        $statement->execute([':id' => $id]);
        $record = $statement->fetch();
        return $record === false ? null : $record;
    }

    public function save(string $entity, ?int $id, array $values): int
    {
        $definition = self::TABLES[$entity] ?? null;
        if ($definition === null) {
            throw new \InvalidArgumentException('Unknown repair shop entity.');
        }

        $fields = array_values(array_intersect($definition['fields'], array_keys($values)));
        if (count($fields) !== count($values)) {
            throw new \InvalidArgumentException('Unexpected field in repair shop record.');
        }

        if ($id === null) {
            $columns = implode(', ', $fields);
            $placeholders = implode(', ', array_map(static function (string $field): string {
                return ':' . $field;
            }, $fields));
            $statement = $this->db->prepare(
                'INSERT INTO ' . $definition['table'] . ' (' . $columns . ') VALUES (' . $placeholders . ')'
            );
            $statement->execute($this->parameters($fields, $values));
            return (int) $this->db->lastInsertId();
        }

        $assignments = implode(', ', array_map(static function (string $field): string {
            return $field . ' = :' . $field;
        }, $fields));
        $statement = $this->db->prepare(
            'UPDATE ' . $definition['table'] . ' SET ' . $assignments . ' WHERE ' . $definition['key'] . ' = :id'
        );
        $parameters = $this->parameters($fields, $values);
        $parameters[':id'] = $id;
        $statement->execute($parameters);
        return $id;
    }

    public function saveJobWithParts(?int $id, array $values, array $parts): int
    {
        $this->db->beginTransaction();
        try {
            $jobId = $this->save('jobs', $id, $values);
            $existingPrices = [];
            if ($id !== null) {
                $existing = $this->db->prepare(
                    'SELECT part_id, unit_price FROM job_parts WHERE job_id = :job_id FOR UPDATE'
                );
                $existing->execute([':job_id' => $jobId]);
                foreach ($existing->fetchAll() as $existingPart) {
                    $existingPrices[(int) $existingPart['part_id']] = $existingPart['unit_price'];
                }
                $delete = $this->db->prepare('DELETE FROM job_parts WHERE job_id = :job_id');
                $delete->execute([':job_id' => $jobId]);
            }

            $partPrice = $this->db->prepare('SELECT unit_price FROM parts WHERE part_id = :part_id FOR UPDATE');
            $insert = $this->db->prepare(
                'INSERT INTO job_parts (job_id, part_id, quantity, unit_price)
                VALUES (:job_id, :part_id, :quantity, :unit_price)'
            );
            foreach ($parts as $part) {
                $partPrice->execute([':part_id' => $part['part_id']]);
                $price = $partPrice->fetchColumn();
                if ($price === false) {
                    throw new \RuntimeException('A selected part is no longer available.');
                }
                $price = $existingPrices[(int) $part['part_id']] ?? $price;
                $insert->execute([
                    ':job_id' => $jobId,
                    ':part_id' => $part['part_id'],
                    ':quantity' => $part['quantity'],
                    ':unit_price' => $price,
                ]);
            }

            $this->db->commit();
            return $jobId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function delete(string $entity, int $id): bool
    {
        $definition = self::TABLES[$entity] ?? null;
        if ($definition === null) {
            throw new \InvalidArgumentException('Unknown repair shop entity.');
        }

        $statement = $this->db->prepare(
            'DELETE FROM ' . $definition['table'] . ' WHERE ' . $definition['key'] . ' = :id'
        );
        $statement->execute([':id' => $id]);
        return $statement->rowCount() === 1;
    }

    public function uniqueValueExists(string $entity, string $field, string $value, ?int $exceptId): bool
    {
        $uniqueFields = [
            'users' => ['username', 'email'],
            'vehicles' => ['plate_no'],
            'parts' => ['part_no'],
        ];
        if (!in_array($field, $uniqueFields[$entity] ?? [], true)) {
            throw new \InvalidArgumentException('Invalid unique field.');
        }

        $definition = self::TABLES[$entity];
        $sql = 'SELECT COUNT(*) FROM ' . $definition['table'] . ' WHERE ' . $field . ' = :value';
        $parameters = [':value' => $value];
        if ($exceptId !== null) {
            $sql .= ' AND ' . $definition['key'] . ' <> :id';
            $parameters[':id'] = $exceptId;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn() > 0;
    }

    public function customers(): array
    {
        return $this->db->query('SELECT customer_id AS id, full_name AS label FROM customers ORDER BY full_name')->fetchAll();
    }

    public function parts(): array
    {
        return $this->db->query(
            'SELECT part_id AS id, part_no, part_name, unit_price
            FROM parts ORDER BY part_name'
        )->fetchAll();
    }

    public function jobParts(int $jobId): array
    {
        $statement = $this->db->prepare(
            'SELECT jp.part_id, p.part_no, p.part_name, jp.quantity, jp.unit_price
            FROM job_parts jp JOIN parts p ON p.part_id = jp.part_id
            WHERE jp.job_id = :job_id ORDER BY p.part_name'
        );
        $statement->execute([':job_id' => $jobId]);
        return $statement->fetchAll();
    }

    public function partExists(int $partId): bool
    {
        $statement = $this->db->prepare('SELECT COUNT(*) FROM parts WHERE part_id = :part_id');
        $statement->execute([':part_id' => $partId]);
        return (int) $statement->fetchColumn() === 1;
    }

    public function bookRepair(array $booking): int
    {
        $this->db->beginTransaction();
        try {
            $vehicleLookup = $this->db->prepare(
                'SELECT v.vehicle_id, c.phone, c.email
                FROM vehicles v JOIN customers c ON c.customer_id = v.customer_id
                WHERE v.plate_no = :plate_no FOR UPDATE'
            );
            $vehicleLookup->execute([':plate_no' => $booking['plate_no']]);
            $vehicle = $vehicleLookup->fetch();

            if ($vehicle !== false) {
                $storedEmail = strtolower((string) ($vehicle['email'] ?? ''));
                if ($storedEmail !== strtolower($booking['email']) || $vehicle['phone'] !== $booking['phone']) {
                    throw new \DomainException('That plate is already registered. Check the contact details or contact the workshop.');
                }
                $vehicleId = (int) $vehicle['vehicle_id'];
            } else {
                $customerLookup = $this->db->prepare(
                    'SELECT customer_id FROM customers
                    WHERE email = :email AND phone = :phone ORDER BY customer_id LIMIT 1'
                );
                $customerLookup->execute([
                    ':email' => $booking['email'],
                    ':phone' => $booking['phone'],
                ]);
                $customerId = $customerLookup->fetchColumn();

                if ($customerId === false) {
                    $customerInsert = $this->db->prepare(
                        'INSERT INTO customers (full_name, phone, email)
                        VALUES (:full_name, :phone, :email)'
                    );
                    $customerInsert->execute([
                        ':full_name' => $booking['full_name'],
                        ':phone' => $booking['phone'],
                        ':email' => $booking['email'],
                    ]);
                    $customerId = (int) $this->db->lastInsertId();
                }

                $vehicleInsert = $this->db->prepare(
                    'INSERT INTO vehicles (customer_id, plate_no, model, year)
                    VALUES (:customer_id, :plate_no, :model, :year)'
                );
                $vehicleInsert->execute([
                    ':customer_id' => $customerId,
                    ':plate_no' => $booking['plate_no'],
                    ':model' => $booking['model'],
                    ':year' => $booking['year'],
                ]);
                $vehicleId = (int) $this->db->lastInsertId();
            }

            $jobInsert = $this->db->prepare(
                "INSERT INTO repair_jobs (vehicle_id, mechanic_id, description, cost, status)
                VALUES (:vehicle_id, NULL, :description, 0.00, 'booked')"
            );
            $jobInsert->execute([
                ':vehicle_id' => $vehicleId,
                ':description' => $booking['description'],
            ]);
            $jobId = (int) $this->db->lastInsertId();
            $this->db->commit();
            return $jobId;
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function mechanics(): array
    {
        return $this->db->query("SELECT user_id AS id, username AS label FROM users WHERE role = 'mechanic' ORDER BY username")->fetchAll();
    }

    public function vehiclesForCustomer(?int $customerId): array
    {
        $sql = 'SELECT v.vehicle_id AS id,
                CONCAT(v.plate_no, \' - \', v.model, \' (\', c.full_name, \')\') AS label
            FROM vehicles v JOIN customers c ON c.customer_id = v.customer_id';
        $parameters = [];
        if ($customerId !== null) {
            $sql .= ' WHERE v.customer_id = :customer_id';
            $parameters[':customer_id'] = $customerId;
        }
        $sql .= ' ORDER BY v.plate_no';
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function vehicleBelongsToCustomer(int $vehicleId, int $customerId): bool
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM vehicles WHERE vehicle_id = :vehicle_id AND customer_id = :customer_id'
        );
        $statement->execute([':vehicle_id' => $vehicleId, ':customer_id' => $customerId]);
        return (int) $statement->fetchColumn() === 1;
    }

    public function customerIdForVehicle(int $vehicleId): ?int
    {
        $statement = $this->db->prepare('SELECT customer_id FROM vehicles WHERE vehicle_id = :id');
        $statement->execute([':id' => $vehicleId]);
        $customerId = $statement->fetchColumn();
        return $customerId === false ? null : (int) $customerId;
    }

    public function mechanicExists(int $userId): bool
    {
        $statement = $this->db->prepare("SELECT COUNT(*) FROM users WHERE user_id = :id AND role = 'mechanic'");
        $statement->execute([':id' => $userId]);
        return (int) $statement->fetchColumn() === 1;
    }

    public function findUserByUsername(string $username): ?array
    {
        $statement = $this->db->prepare('SELECT * FROM users WHERE username = :username');
        $statement->execute([':username' => $username]);
        $user = $statement->fetch();
        return $user === false ? null : $user;
    }

    public function counts(): array
    {
        return [
            'customers' => (int) $this->db->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
            'vehicles' => (int) $this->db->query('SELECT COUNT(*) FROM vehicles')->fetchColumn(),
            'jobs' => (int) $this->db->query('SELECT COUNT(*) FROM repair_jobs')->fetchColumn(),
            'active_jobs' => (int) $this->db->query(
                "SELECT COUNT(*) FROM repair_jobs WHERE status IN ('booked', 'in_progress')"
            )->fetchColumn(),
        ];
    }

    private function parameters(array $fields, array $values): array
    {
        $parameters = [];
        foreach ($fields as $field) {
            $parameters[':' . $field] = $values[$field];
        }
        return $parameters;
    }
}
