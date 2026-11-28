<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\RepairShopModel;
use DomainException;
use PDOException;

final class BookingController
{
    private RepairShopModel $model;

    public function __construct(RepairShopModel $model)
    {
        $this->model = $model;
    }

    public function handle(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method === 'GET') {
            $action = $_GET['action'] ?? 'index';
            if ($action === 'complete') {
                $jobId = positive_int($_SESSION['booking_confirmation'] ?? null);
                unset($_SESSION['booking_confirmation']);
                if ($jobId === null) {
                    redirect(url('booking'));
                }
                render('booking', [
                    'pageTitle' => 'Booking received',
                    'success' => true,
                    'jobId' => $jobId,
                ]);
                return;
            }
            if ($action !== 'index') {
                abort_page(404, 'The requested booking page was not found.');
            }
            $this->renderForm([], []);
            return;
        }
        if ($method !== 'POST') {
            header('Allow: GET, POST');
            abort_page(405, 'Booking requires a GET or POST request.');
        }

        verify_csrf();
        $input = $_POST;
        [$booking, $errors] = $this->validate($input);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderForm($input, $errors);
            return;
        }

        try {
            $jobId = $this->model->bookRepair($booking);
            $_SESSION['booking_confirmation'] = $jobId;
            redirect(url('booking', 'complete'));
        } catch (DomainException $exception) {
            http_response_code(422);
            $this->renderForm($input, ['plate_no' => $exception->getMessage()]);
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                http_response_code(422);
                $this->renderForm($input, [
                    'plate_no' => 'This plate number could not be booked. Check it and try again.',
                ]);
                return;
            }
            error_log('Repair booking database error: ' . $exception->getMessage());
            http_response_code(500);
            $this->renderForm($input, [
                'form' => 'The booking could not be saved right now. Please try again later.',
            ]);
        }
    }

    private function renderForm(array $input, array $errors): void
    {
        foreach ($input as $field => $value) {
            if (!is_scalar($value)) {
                $input[$field] = '';
            }
        }
        render('booking', [
            'pageTitle' => 'Book a repair',
            'success' => false,
            'input' => $input,
            'errors' => $errors,
        ]);
    }

    private function validate(array $input): array
    {
        $errors = [];
        $text = static function (string $field) use ($input): string {
            $value = $input[$field] ?? '';
            return is_string($value) ? trim($value) : '';
        };
        $fullName = $text('full_name');
        $phone = $text('phone');
        $email = strtolower($text('email'));
        $plateNo = strtoupper($text('plate_no'));
        $model = $text('model');
        $description = $text('description');
        $yearInput = $input['year'] ?? '';
        $year = is_string($yearInput) ? filter_var($yearInput, FILTER_VALIDATE_INT) : false;

        if ($fullName === '' || strlen($fullName) > 120) {
            $errors['full_name'] = 'Enter a name of 1–120 characters.';
        }
        if ($phone === '' || strlen($phone) > 30) {
            $errors['phone'] = 'Enter a phone number of 1–30 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if (!preg_match('/^[A-Z0-9][A-Z0-9 -]{1,14}$/', $plateNo)) {
            $errors['plate_no'] = 'Use 2–15 letters, numbers, spaces or hyphens.';
        }
        if ($model === '' || strlen($model) > 120) {
            $errors['model'] = 'Enter a make and model of 1–120 characters.';
        }
        if ($year === false || $year < 1886 || $year > (int) date('Y') + 1) {
            $errors['year'] = 'Enter a valid vehicle year.';
        }
        if ($description === '' || strlen($description) > 5000) {
            $errors['description'] = 'Enter a repair description of 1–5,000 characters.';
        }

        return [[
            'full_name' => $fullName,
            'phone' => $phone,
            'email' => $email,
            'plate_no' => $plateNo,
            'model' => $model,
            'year' => $year,
            'description' => $description,
        ], $errors];
    }
}
