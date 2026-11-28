<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\RepairShopModel;

final class ApiController
{
    private RepairShopModel $model;

    public function __construct(RepairShopModel $model)
    {
        $this->model = $model;
    }

    public function vehicles(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        $customerId = positive_int($_GET['customer_id'] ?? null);
        if ($customerId === null) {
            http_response_code(400);
            echo json_encode(['message' => 'A valid customer_id is required.', 'data' => []]);
            return;
        }

        $vehicles = $this->model->vehiclesForCustomer($customerId);
        foreach ($vehicles as &$vehicle) {
            $vehicle['id'] = (int) $vehicle['id'];
        }
        unset($vehicle);

        echo json_encode([
            'data' => $vehicles,
            'meta' => ['count' => count($vehicles)],
        ], JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
