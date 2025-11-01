<?php
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../config/Database.php';

class UserController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function getAllUsers() {
        return $this->userModel->getAll();
    }

    public function getUserById($id) {
        return $this->userModel->getById($id);
    }


    public function login($username, $password) {
        $user = $this->userModel->authenticate($username, $password);

        if ($user) {
            session_start();
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['first_name'] = $user['first_name'];
            $_SESSION['last_name'] = $user['last_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['phone'] = $user['phone'];
            $_SESSION['role'] = $user['role'];
            return ['success' => true, 'message' => 'Login successful'];
        }

        return ['success' => false, 'message' => 'Invalid credentials'];
    }

    public function logout() {
        session_start();
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    public function register($data) {
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'Username, email, and password are required'];
        }

        if ($this->userModel->getByUsername($data['username'])) {
            return ['success' => false, 'message' => 'Username already exists'];
        }

        if ($this->userModel->getByEmail($data['email'])) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        $this->userModel->username = sanitizeInput($data['username']);
        $this->userModel->email = sanitizeInput($data['email']);
        $this->userModel->password = $data['password'];
        $this->userModel->first_name = sanitizeInput($data['first_name'] ?? '');
        $this->userModel->last_name = sanitizeInput($data['last_name'] ?? '');
        $this->userModel->role = 'customer';
        $this->userModel->phone = sanitizeInput($data['phone'] ?? '');

        if ($this->userModel->create()) {
            return ['success' => true, 'message' => 'Registration successful'];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    public function updateUser($id, $data) {
        $this->userModel->username = sanitizeInput($data['username']);
        $this->userModel->email = sanitizeInput($data['email']);
        $this->userModel->first_name = sanitizeInput($data['first_name']);
        $this->userModel->last_name = sanitizeInput($data['last_name']);
        $this->userModel->role = sanitizeInput($data['role']);
        $this->userModel->phone = sanitizeInput($data['phone']);
        $this->userModel->is_active = isset($data['is_active']) ? 1 : 0;

        if ($this->userModel->update($id)) {
            return ['success' => true, 'message' => 'User updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update user'];
    }

    public function deleteUser($id) {
        if ($this->userModel->delete($id)) {
            return ['success' => true, 'message' => 'User deleted successfully'];
        }

        return ['success' => false, 'message' => 'Failed to delete user'];
    }

    public function updateProfile($id, $data) {
        $this->userModel->first_name = sanitizeInput($data['first_name']);
        $this->userModel->last_name = sanitizeInput($data['last_name']);
        $this->userModel->email = sanitizeInput($data['email']);
        $this->userModel->phone = sanitizeInput($data['phone']);

        if ($this->userModel->update($id)) {
            return ['success' => true, 'message' => 'Profile updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update profile'];
    }

    public function getUsersByRole($role) {
        return $this->userModel->getByRole($role);
    }

    public function getAll() {
        return $this->userModel->getAll();
    }

    public function changePassword($id, $currentPassword, $newPassword) {
        $user = $this->userModel->getById($id);
        if (!$user || !password_verify($currentPassword, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }

        if ($this->userModel->updatePassword($id, $newPassword)) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        }

        return ['success' => false, 'message' => 'Failed to change password'];
    }

    public function updateUserStatus($id, $isActive) {
        if ($this->userModel->updateStatus($id, $isActive)) {
            return ['success' => true, 'message' => 'User status updated successfully'];
        }

        return ['success' => false, 'message' => 'Failed to update user status'];
    }

    public function createUser($data) {
        if (empty($data['first_name']) || empty($data['last_name']) || empty($data['email']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if ($this->userModel->getByEmail($data['email'])) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        $username = $data['username'] ?? explode('@', $data['email'])[0];

        if ($this->userModel->getByUsername($username)) {
            $username = $username . rand(100, 999);
        }

        $this->userModel->username = sanitizeInput($username);
        $this->userModel->email = sanitizeInput($data['email']);
        $this->userModel->password = $data['password'];
        $this->userModel->first_name = sanitizeInput($data['first_name']);
        $this->userModel->last_name = sanitizeInput($data['last_name']);
        $this->userModel->role = sanitizeInput($data['role'] ?? 'customer');
        $this->userModel->phone = sanitizeInput($data['phone'] ?? '');
        $this->userModel->is_active = 1;

        if ($this->userModel->create()) {
            return ['success' => true, 'message' => 'User created successfully'];
        }

        return ['success' => false, 'message' => 'Failed to create user'];
    }
}
?>
