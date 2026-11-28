<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\RepairShopModel;

final class AuthController
{
    private ?RepairShopModel $model;

    public function __construct(?RepairShopModel $model = null)
    {
        $this->model = $model;
    }

    public function login(): void
    {
        if ($this->model === null) {
            throw new \LogicException('Login requires a user model.');
        }
        if (isset($_SESSION['user'])) {
            redirect(url('dashboard'));
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            render('login', ['pageTitle' => 'Sign in']);
            return;
        }

        require_method('POST');
        verify_csrf();
        $usernameInput = $_POST['username'] ?? '';
        $passwordInput = $_POST['password'] ?? '';
        $username = is_string($usernameInput) ? trim($usernameInput) : '';
        $password = is_string($passwordInput) ? $passwordInput : '';
        $user = $username === '' ? null : $this->model->findUserByUsername($username);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            flash('error', 'The username or password was not recognised.');
            redirect(url('login'));
        }

        session_regenerate_id(true);
        $_SESSION['user'] = [
            'user_id' => (int) $user['user_id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        flash('success', 'Welcome, ' . $user['username'] . '.');
        redirect(url('dashboard'));
    }

    public function logout(): void
    {
        require_method('POST');
        require_login();
        verify_csrf();

        unset($_SESSION['user'], $_SESSION['csrf_token']);
        session_regenerate_id(true);
        flash('success', 'You have signed out.');
        redirect(url('login'));
    }
}
