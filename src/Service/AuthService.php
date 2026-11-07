<?php

namespace Service;

require_once __DIR__ . '/../Repository/AuthRepository.php';

use Repository\AuthRepository;

class AuthService
{
    private AuthRepository $user;

    public function __construct()
    {
        $this->user = new AuthRepository();
    }

    public function register_service($username, $email, $password, $password_confirm, $role): array
    {
        if (
            empty($username) ||
            empty($email) ||
            empty($password) ||
            empty($password_confirm) ||
            empty($role)
        ) {
            return [
                'success' => false,
                'error'   => 'Field cannot be empty'
            ];
        }

        if ($password !== $password_confirm) {
            return [
                'success' => false,
                'error'   => 'Password and Password Confirm cannot be different'
            ];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'error'   => 'Incorrect Email Format'
            ];
        }

        if (strlen($password) < 8) {
            return [
                'success' => false,
                'error'   => 'Password should have at least 8 characters'
            ];
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $created = $this->user->register_repo($username, $email, $hash, $role);

        if (!$created) {
            return [
                'success' => false,
                'error'   => 'Error while creating the user'
            ];
        }

        $new_user = $this->user->login_repo($username);

        if (!$new_user) {
            return [
                'success' => false,
                'error'   => 'User created but failed to load account data'
            ];
        }

        return [
            'success'  => true,
            'message'  => 'User created successfully',
            'user_id'  => (int)($new_user['user_id'] ?? 0),
            'username' => (string)($new_user['username'] ?? ''),
            'role'     => (string)($new_user['role'] ?? ''),
        ];
    }

    public function login_service($username, $password): array
    {
        if (empty($username) || empty($password)) {
            return [
                'success' => false,
                'error'   => 'Field cannot be empty'
            ];
        }

        if (strlen($password) < 8) {
            return [
                'success' => false,
                'error'   => 'Password should have at least 8 characters'
            ];
        }

        $user = $this->user->login_repo($username);

        if (!$user || !password_verify($password, $user['password'])) {
            return [
                'success' => false,
                'error'   => 'Invalid Credentials'
            ];
        }

        return [
            'success'  => true,
            'user_id'  => (int)($user['user_id'] ?? 0),
            'username' => (string)($user['username'] ?? ''),
            'role'     => (string)($user['role'] ?? ''),
        ];
    }
}