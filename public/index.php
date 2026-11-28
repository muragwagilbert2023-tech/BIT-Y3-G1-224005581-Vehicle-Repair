<?php
declare(strict_types=1);

use App\Controllers\ApiController;
use App\Controllers\AuthController;
use App\Controllers\BookingController;
use App\Controllers\EntityController;
use App\Models\RepairShopModel;

$root = dirname(__DIR__);
require $root . '/config/database.php';
require $root . '/src/Support/functions.php';

spl_autoload_register(static function (string $class) use ($root): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = $root . '/src/' . str_replace('\\', DIRECTORY_SEPARATOR, $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();

$route = (string) ($_GET['route'] ?? 'dashboard');
$action = (string) ($_GET['action'] ?? 'index');

try {
    if ($route === 'login') {
        (new AuthController(new RepairShopModel(db())))->login();
        exit;
    }
    if ($route === 'logout') {
        (new AuthController())->logout();
        exit;
    }
    if ($route === 'booking') {
        (new BookingController(new RepairShopModel(db())))->handle();
        exit;
    }

    if ($route === 'api/vehicles') {
        header('Content-Type: application/json; charset=utf-8');
        if (!isset($_SESSION['user']) || !is_array($_SESSION['user'])) {
            http_response_code(401);
            echo json_encode(['message' => 'Sign in is required.', 'data' => []]);
            exit;
        }
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            echo json_encode(['message' => 'This API route requires GET.', 'data' => []]);
            exit;
        }
        if ($action !== 'index') {
            http_response_code(404);
            echo json_encode(['message' => 'API route not found.', 'data' => []]);
            exit;
        }
        (new ApiController(new RepairShopModel(db())))->vehicles();
        exit;
    }

    require_login();

    $model = new RepairShopModel(db());
    if ($route === 'dashboard' && $action === 'index') {
        render('dashboard', ['pageTitle' => 'Workshop overview', 'counts' => $model->counts()]);
        exit;
    }

    (new EntityController($model))->handle($route, $action);
} catch (PDOException $exception) {
    error_log('Repair shop request failed: ' . $exception->getMessage());
    http_response_code(500);
    if ($route === 'api/vehicles') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => 'The vehicle service is temporarily unavailable.', 'data' => []]);
        exit;
    }
    render('error', [
        'pageTitle' => 'Service temporarily unavailable',
        'message' => 'The application could not reach its database. Check the setup instructions and try again.',
    ]);
} catch (Throwable $exception) {
    error_log('Repair shop application error: ' . $exception->getMessage());
    http_response_code(500);
    if ($route === 'api/vehicles') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['message' => 'The vehicle request could not be completed.', 'data' => []]);
        exit;
    }
    render('error', [
        'pageTitle' => 'Something went wrong',
        'message' => 'The request could not be completed. Please try again or contact the system administrator.',
    ]);
}
