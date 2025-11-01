<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/functions.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    public function login($username, $password) {
        error_log("AuthController: Starting login process");
        
        try {
            if (empty($username) || empty($password)) {
                error_log("AuthController: Empty username or password");
                return ['success' => false, 'message' => 'Username and password are required'];
            }

            $user = $this->userModel->authenticate($username, $password);
            error_log("AuthController: Authentication result: " . ($user ? "Success" : "Failed"));

            if ($user) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['phone'] = $user['phone'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['user'] = [
                    'user_id' => $user['user_id'],
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'first_name' => $user['first_name'],
                    'last_name' => $user['last_name'],
                    'phone' => $user['phone'],
                    'role' => $user['role']
                ];

                error_log("AuthController: Session created successfully");
                
                // Redirect based on role
                $redirectUrl = $this->getRoleBasedRedirect($user['role']);
                error_log("AuthController: Redirect URL: " . $redirectUrl);
                
                return ['success' => true, 'message' => 'Login successful', 'redirect' => $redirectUrl];
            }

            // Check if user exists but password is wrong
            $userExists = $this->userModel->usernameExists($username) || $this->userModel->emailExists($username);
            if ($userExists) {
                error_log("AuthController: User exists but password is incorrect");
                return ['success' => false, 'message' => 'Incorrect password'];
            }

            error_log("AuthController: User not found");
            return ['success' => false, 'message' => 'User not found'];
        } catch (Exception $e) {
            error_log("AuthController Error: " . $e->getMessage());
            return ['success' => false, 'message' => 'An error occurred during login'];
        }
    }

    private function getRoleBasedRedirect($role) {
        switch ($role) {
            case 'admin':
                return 'admin/dashboard.php';
            case 'staff':
                return 'dashboard.php';
            case 'customer':
            default:
                return 'dashboard.php';
        }
    }

    public function logout() {
        session_destroy();
        redirect('login.php');
    }

    public function register($data) {
        // Validate input
        if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
            return ['success' => false, 'message' => 'Username, email, and password are required'];
        }

        // Check password length
        if (strlen($data['password']) < 8) {
            return ['success' => false, 'message' => 'Password must be at least 8 characters long'];
        }

        // Check if passwords match
        if ($data['password'] !== $data['confirm_password']) {
            return ['success' => false, 'message' => 'Passwords do not match'];
        }

        // Check if username exists
        if ($this->userModel->usernameExists($data['username'])) {
            return ['success' => false, 'message' => 'Username already exists'];
        }

        // Check if email exists
        if ($this->userModel->emailExists($data['email'])) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

    // Do not hash here — User::create() already hashes the password before saving.
    // This avoids double-hashing which breaks password verification on login.
        $data['role'] = 'customer'; // Default role for registration

        if ($this->userModel->create($data)) {
            return ['success' => true, 'message' => 'Registration successful'];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public function getCurrentUser() {
        return $_SESSION['user'] ?? null;
    }

    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            redirect('login.php');
        }
    }

    public function requireRole($role) {
        $this->requireLogin();
        if ($this->getCurrentUser()['role'] !== $role) {
            redirect('login.php');
        }
    }
}
?>
