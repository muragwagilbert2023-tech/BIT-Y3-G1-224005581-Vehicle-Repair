<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\RepairShopModel;
use PDOException;

final class EntityController
{
    private RepairShopModel $model;

    private const ENTITIES = [
        'users' => [
            'title' => 'User accounts',
            'singular' => 'user',
            'key' => 'user_id',
            'columns' => ['username' => 'Username', 'email' => 'Email', 'role' => 'Role', 'created_at' => 'Created'],
            'fields' => [
                'username' => ['label' => 'Username', 'type' => 'text', 'required' => true],
                'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
                'role' => ['label' => 'Role', 'type' => 'select', 'required' => true, 'options' => ['mechanic' => 'Mechanic', 'admin' => 'Administrator']],
                'password' => ['label' => 'Password', 'type' => 'password', 'required' => true],
            ],
        ],
        'customers' => [
            'title' => 'Customers',
            'singular' => 'customer',
            'key' => 'customer_id',
            'columns' => ['full_name' => 'Name', 'phone' => 'Phone', 'email' => 'Email'],
            'fields' => [
                'full_name' => ['label' => 'Full name', 'type' => 'text', 'required' => true],
                'phone' => ['label' => 'Phone', 'type' => 'tel', 'required' => false],
                'email' => ['label' => 'Email', 'type' => 'email', 'required' => false],
            ],
        ],
        'vehicles' => [
            'title' => 'Vehicles',
            'singular' => 'vehicle',
            'key' => 'vehicle_id',
            'columns' => ['plate_no' => 'Plate', 'model' => 'Model', 'year' => 'Year', 'customer_name' => 'Customer'],
            'fields' => [
                'customer_id' => ['label' => 'Customer', 'type' => 'select', 'required' => true, 'options_key' => 'customers'],
                'plate_no' => ['label' => 'Plate number', 'type' => 'text', 'required' => true],
                'model' => ['label' => 'Make and model', 'type' => 'text', 'required' => true],
                'year' => ['label' => 'Year', 'type' => 'number', 'required' => true],
            ],
        ],
        'jobs' => [
            'title' => 'Repair jobs',
            'singular' => 'repair job',
            'key' => 'job_id',
            'columns' => ['plate_no' => 'Vehicle', 'customer_name' => 'Customer', 'mechanic_name' => 'Mechanic', 'description' => 'Job', 'parts_used' => 'Parts used', 'cost' => 'Cost', 'status' => 'Status'],
            'fields' => [
                'customer_id' => ['label' => 'Customer', 'type' => 'select', 'required' => true, 'options_key' => 'customers'],
                'vehicle_id' => ['label' => 'Vehicle', 'type' => 'select', 'required' => true, 'options_key' => 'vehicles'],
                'mechanic_id' => ['label' => 'Mechanic', 'type' => 'select', 'required' => false, 'options_key' => 'mechanics'],
                'description' => ['label' => 'Repair description', 'type' => 'textarea', 'required' => true],
                'cost' => ['label' => 'Cost', 'type' => 'number', 'required' => true],
                'status' => ['label' => 'Status', 'type' => 'select', 'required' => true, 'options' => ['booked' => 'Booked', 'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled']],
            ],
        ],
        'parts' => [
            'title' => 'Parts catalog',
            'singular' => 'part',
            'key' => 'part_id',
            'columns' => ['part_no' => 'Part number', 'part_name' => 'Part', 'description' => 'Description', 'unit_price' => 'Unit price'],
            'fields' => [
                'part_no' => ['label' => 'Part number', 'type' => 'text', 'required' => true],
                'part_name' => ['label' => 'Part name', 'type' => 'text', 'required' => true],
                'description' => ['label' => 'Description', 'type' => 'textarea', 'required' => false],
                'unit_price' => ['label' => 'Unit price', 'type' => 'number', 'required' => true],
            ],
        ],
    ];

    public function __construct(RepairShopModel $model)
    {
        $this->model = $model;
    }

    public function handle(string $entity, string $action): void
    {
        if (!isset(self::ENTITIES[$entity])) {
            abort_page(404, 'The requested page was not found.');
        }
        if ($entity === 'users') {
            require_admin();
        }

        if ($action === 'index' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $this->index($entity);
            return;
        }
        if ($action === 'create' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $this->form($entity, null, []);
            return;
        }
        if ($action === 'edit' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $id = positive_int($_GET['id'] ?? null);
            $record = $id === null ? null : $this->model->find($entity, $id);
            if ($record === null) {
                abort_page(404, 'The requested record was not found.');
            }
            if ($entity === 'jobs') {
                $record['customer_id'] = $this->model->customerIdForVehicle((int) $record['vehicle_id']);
                $record['parts'] = $this->model->jobParts($id);
            }
            $this->form($entity, $id, $record);
            return;
        }
        if ($action === 'save' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->save($entity);
            return;
        }
        if ($action === 'delete' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->delete($entity);
            return;
        }

        header('Allow: GET, POST');
        abort_page(405, 'This action is not available for the requested method.');
    }

    private function index(string $entity): void
    {
        $definition = self::ENTITIES[$entity];
        $searchInput = $_GET['search'] ?? '';
        if (!is_string($searchInput)) {
            abort_page(400, 'The search value is invalid.');
        }
        $search = trim($searchInput);
        if (strlen($search) > 100) {
            abort_page(400, 'Search must be 100 characters or fewer.');
        }

        render('crud/list', [
            'pageTitle' => $definition['title'],
            'entity' => $entity,
            'definition' => $definition,
            'records' => $this->model->listRecords($entity, $search),
            'search' => $search,
        ]);
    }

    private function form(string $entity, ?int $id, array $input, array $errors = []): void
    {
        foreach ($input as $field => $value) {
            if ($field !== 'parts' && !is_scalar($value)) {
                $input[$field] = '';
            }
        }
        $definition = self::ENTITIES[$entity];
        $options = ['customers' => $this->model->customers()];
        if ($entity === 'jobs') {
            $options['mechanics'] = $this->model->mechanics();
            $options['vehicles'] = $this->model->vehiclesForCustomer(
                positive_int($input['customer_id'] ?? null)
            );
            $options['parts'] = $this->model->parts();
        }

        render('crud/form', [
            'pageTitle' => ($id === null ? 'Add ' : 'Edit ') . $definition['singular'],
            'entity' => $entity,
            'definition' => $definition,
            'id' => $id,
            'input' => $input,
            'errors' => $errors,
            'options' => $options,
        ]);
    }

    private function save(string $entity): void
    {
        require_method('POST');
        verify_csrf();
        $id = positive_int($_POST['id'] ?? null);
        if (isset($_POST['id']) && $_POST['id'] !== '' && $id === null) {
            abort_page(400, 'The record identifier is invalid.');
        }
        if ($id !== null && $this->model->find($entity, $id) === null) {
            abort_page(404, 'The requested record was not found.');
        }

        $input = $_POST;
        [$values, $errors] = $this->validate($entity, $input, $id);
        if ($errors !== []) {
            http_response_code(422);
            $this->form($entity, $id, $input, $errors);
            return;
        }

        if ($entity === 'jobs') {
            $existing = $id === null ? null : $this->model->find($entity, $id);
            $wasCompleted = $existing !== null && $existing['completed_at'] !== null;
            $values['completed_at'] = $values['status'] === 'completed'
                ? ($wasCompleted ? $existing['completed_at'] : date('Y-m-d H:i:s'))
                : null;
        }

        $parts = $entity === 'jobs' ? ($values['parts'] ?? []) : [];
        unset($values['parts']);
        unset($values['customer_id']);

        try {
            if ($entity === 'jobs') {
                $this->model->saveJobWithParts($id, $values, $parts);
            } else {
                $this->model->save($entity, $id, $values);
            }
            if ($entity === 'users' && $id !== null && $id === (int) $_SESSION['user']['user_id']) {
                $_SESSION['user']['username'] = $values['username'];
            }
            flash('success', ucfirst(self::ENTITIES[$entity]['singular']) . ' saved.');
            redirect(url($entity));
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                http_response_code(422);
                $this->form($entity, $id, $input, [
                    'form' => 'This record conflicts with an existing value or relationship. Review the fields and try again.',
                ]);
                return;
            }
            error_log('Repair shop database save failed: ' . $exception->getMessage());
            http_response_code(500);
            $this->form($entity, $id, $input, [
                'form' => 'The record could not be saved. Your entered values are still available; please try again.',
            ]);
        }
    }

    private function validate(string $entity, array $input, ?int $id): array
    {
        $errors = [];
        $values = [];
        $text = static function (string $field) use ($input, &$errors): string {
            $value = $input[$field] ?? '';
            if (!is_string($value)) {
                if ($value !== '') {
                    $errors[$field] = 'Enter a valid value.';
                }
                return '';
            }
            return trim($value);
        };
        $required = static function (string $field, string $label) use (&$errors, $text): string {
            $value = $text($field);
            if ($value === '') {
                $errors[$field] = $label . ' is required.';
            }
            return $value;
        };

        if ($entity === 'users') {
            $username = $required('username', 'Username');
            if ($username !== '' && (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $username))) {
                $errors['username'] = 'Use 3–40 letters, numbers, dots, underscores or hyphens.';
            }
            $email = $required('email', 'Email');
            if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {
                $errors['email'] = 'Enter a valid email address (maximum 190 characters).';
            }
            $role = $required('role', 'Role');
            if (!in_array($role, ['admin', 'mechanic'], true)) {
                $errors['role'] = 'Choose a valid user role.';
            }
            if ($id !== null && $id === (int) ($_SESSION['user']['user_id'] ?? 0)
                && $role !== ($_SESSION['user']['role'] ?? '')) {
                $errors['role'] = 'You cannot change your own account role.';
            }
            $passwordInput = $input['password'] ?? '';
            $password = is_string($passwordInput) ? $passwordInput : '';
            if (!is_string($passwordInput)) {
                $errors['password'] = 'Enter a valid password.';
            }
            if (($id === null && strlen($password) < 12) || ($password !== '' && strlen($password) < 12)) {
                $errors['password'] = 'Use at least 12 characters for a new password.';
            }
            if (strlen($password) > 72) {
                $errors['password'] = 'Password must be 72 characters or fewer.';
            }
            foreach (['username' => $username, 'email' => $email] as $field => $value) {
                if ($value !== '' && $this->model->uniqueValueExists('users', $field, $value, $id)) {
                    $errors[$field] = 'That ' . $field . ' is already in use.';
                }
            }
            $values = ['username' => $username, 'email' => $email, 'role' => $role];
            if ($password !== '' && strlen($password) >= 12 && strlen($password) <= 72) {
                $values['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            }
        } elseif ($entity === 'customers') {
            $name = $required('full_name', 'Full name');
            $phone = $text('phone');
            $email = $text('email');
            if (strlen($name) > 120) {
                $errors['full_name'] = 'Full name must be 120 characters or fewer.';
            }
            if (strlen($phone) > 30) {
                $errors['phone'] = 'Phone must be 30 characters or fewer.';
            }
            if ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190)) {
                $errors['email'] = 'Enter a valid email address (maximum 190 characters).';
            }
            $values = ['full_name' => $name, 'phone' => $phone, 'email' => $email === '' ? null : $email];
        } elseif ($entity === 'vehicles') {
            $customerId = positive_int($input['customer_id'] ?? null);
            $plate = strtoupper($required('plate_no', 'Plate number'));
            $model = $required('model', 'Make and model');
            $yearInput = $input['year'] ?? null;
            $year = is_string($yearInput) || is_int($yearInput)
                ? filter_var($yearInput, FILTER_VALIDATE_INT)
                : false;
            if ($customerId === null || $this->model->find('customers', $customerId) === null) {
                $errors['customer_id'] = 'Choose an existing customer.';
            }
            if (!preg_match('/^[A-Z0-9][A-Z0-9 -]{1,14}$/', $plate)) {
                $errors['plate_no'] = 'Use 2–15 letters, numbers, spaces or hyphens.';
            } elseif ($this->model->uniqueValueExists('vehicles', 'plate_no', $plate, $id)) {
                $errors['plate_no'] = 'That plate number is already registered.';
            }
            if (strlen($model) > 120) {
                $errors['model'] = 'Make and model must be 120 characters or fewer.';
            }
            if ($year === false || $year < 1886 || $year > (int) date('Y') + 1) {
                $errors['year'] = 'Enter a valid vehicle year.';
            }
            $values = ['customer_id' => $customerId, 'plate_no' => $plate, 'model' => $model, 'year' => $year];
        } elseif ($entity === 'jobs') {
            $customerId = positive_int($input['customer_id'] ?? null);
            $vehicleId = positive_int($input['vehicle_id'] ?? null);
            $mechanicInput = $input['mechanic_id'] ?? '';
            $mechanicId = positive_int($mechanicInput);
            $description = $required('description', 'Repair description');
            $costInput = $input['cost'] ?? '';
            $costText = is_string($costInput) ? trim($costInput) : '';
            $cost = is_string($costInput) ? filter_var($costText, FILTER_VALIDATE_FLOAT) : false;
            $status = $required('status', 'Status');
            if ($customerId === null || $this->model->find('customers', $customerId) === null) {
                $errors['customer_id'] = 'Choose an existing customer.';
            }
            if ($vehicleId === null || $customerId === null
                || !$this->model->vehicleBelongsToCustomer($vehicleId, $customerId)) {
                $errors['vehicle_id'] = 'Choose a vehicle belonging to the selected customer.';
            }
            if (($mechanicInput !== '' && $mechanicId === null)
                || ($mechanicId !== null && !$this->model->mechanicExists($mechanicId))) {
                $errors['mechanic_id'] = 'Choose an existing mechanic.';
            }
            if (strlen($description) > 5000) {
                $errors['description'] = 'Description must be 5,000 characters or fewer.';
            }
            if ($cost === false || !is_finite((float) $cost) || $cost < 0 || $cost > 99999999.99) {
                $errors['cost'] = 'Enter a cost from 0 to 99,999,999.99.';
            }
            if (!in_array($status, ['booked', 'in_progress', 'completed', 'cancelled'], true)) {
                $errors['status'] = 'Choose a valid job status.';
            }
            $parts = $this->validateJobParts($input['parts'] ?? [], $errors);
            $values = [
                'customer_id' => $customerId,
                'vehicle_id' => $vehicleId,
                'mechanic_id' => $mechanicId,
                'description' => $description,
                'cost' => $cost === false ? null : number_format((float) $cost, 2, '.', ''),
                'status' => $status,
                'parts' => $parts,
            ];
        } elseif ($entity === 'parts') {
            $partNo = strtoupper($required('part_no', 'Part number'));
            $partName = $required('part_name', 'Part name');
            $description = $text('description');
            $price = filter_var($text('unit_price'), FILTER_VALIDATE_FLOAT);

            if (!preg_match('/^[A-Z0-9][A-Z0-9._-]{0,39}$/', $partNo)) {
                $errors['part_no'] = 'Use up to 40 letters, numbers, dots, underscores or hyphens.';
            } elseif ($this->model->uniqueValueExists('parts', 'part_no', $partNo, $id)) {
                $errors['part_no'] = 'That part number is already in use.';
            }
            if (strlen($partName) > 120) {
                $errors['part_name'] = 'Part name must be 120 characters or fewer.';
            }
            if (strlen($description) > 5000) {
                $errors['description'] = 'Description must be 5,000 characters or fewer.';
            }
            if ($price === false || !is_finite((float) $price) || $price < 0 || $price > 99999999.99) {
                $errors['unit_price'] = 'Enter a unit price from 0 to 99,999,999.99.';
            }
            $values = [
                'part_no' => $partNo,
                'part_name' => $partName,
                'description' => $description === '' ? null : $description,
                'unit_price' => $price === false ? null : number_format((float) $price, 2, '.', ''),
            ];
        }

        return [$values, $errors];
    }

    private function validateJobParts($input, array &$errors): array
    {
        if (!is_array($input)) {
            $errors['parts'] = 'Parts used must be submitted as a list.';
            return [];
        }
        if (count($input) > 21) {
            $errors['parts'] = 'A repair job can have at most 20 different parts.';
            return [];
        }

        $parts = [];
        $seen = [];
        foreach ($input as $row) {
            if (!is_array($row)) {
                $errors['parts'] = 'Each part entry must be valid.';
                continue;
            }
            $partIdInput = $row['part_id'] ?? '';
            $quantityInput = $row['quantity'] ?? '';
            if ($partIdInput === '' && $quantityInput === '') {
                continue;
            }

            $partId = positive_int($partIdInput);
            $quantityText = is_string($quantityInput) ? trim($quantityInput) : '';
            if ($partId === null || !preg_match('/^\d{1,6}(?:\.\d{1,2})?$/', $quantityText)) {
                $errors['parts'] = 'Choose a part and enter a quantity with up to two decimal places.';
                continue;
            }
            if (count($parts) >= 20) {
                $errors['parts'] = 'A repair job can have at most 20 different parts.';
                continue;
            }
            $quantity = (float) $quantityText;
            if ($quantity <= 0 || !$this->model->partExists($partId)) {
                $errors['parts'] = 'Choose an available part and a quantity greater than zero.';
                continue;
            }
            if (isset($seen[$partId])) {
                $errors['parts'] = 'Choose each part once and combine its quantity in one row.';
                continue;
            }

            $seen[$partId] = true;
            $parts[] = ['part_id' => $partId, 'quantity' => number_format($quantity, 2, '.', '')];
        }

        return $parts;
    }

    private function delete(string $entity): void
    {
        require_method('POST');
        verify_csrf();
        $id = positive_int($_POST['id'] ?? null);
        if ($id === null) {
            abort_page(400, 'The record identifier is invalid.');
        }
        if ($entity === 'users' && $id === (int) $_SESSION['user']['user_id']) {
            flash('error', 'You cannot delete the account currently signed in.');
            redirect(url($entity));
        }

        try {
            $deleted = $this->model->delete($entity, $id);
            flash($deleted ? 'success' : 'error', $deleted ? 'Record deleted.' : 'Record not found.');
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23000') {
                error_log('Repair shop database delete failed: ' . $exception->getMessage());
            }
            flash('error', 'This record could not be deleted because it is referenced by other data.');
        }
        redirect(url($entity));
    }
}
