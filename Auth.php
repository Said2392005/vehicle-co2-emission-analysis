<?php
/**
 * User Authentication & Management Class
 * Handles login, registration, session management, and role-based access control
 */

class Auth {
    private $db;
    private $user_id;
    private $user;
    
    public function __construct() {
        $this->db = new Database();
        $this->checkSession();
    }
    
    /**
     * Register new user
     */
    public function register($username, $email, $password, $first_name, $last_name, $role_id = 3) {
        // Validation
        if (strlen($username) < 3) {
            return ['success' => false, 'message' => 'Username must be at least 3 characters'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        if (strlen($password) < MIN_PASSWORD_LENGTH) {
            return ['success' => false, 'message' => 'Password must be at least ' . MIN_PASSWORD_LENGTH . ' characters'];
        }
        
        // Check if user already exists
        $this->db->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
        $this->db->bind('s', $username);
        $this->db->bind('s', $email);
        $this->db->execute();
        
        if ($this->db->resultCount() > 0) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }
        
        // Hash password
        $password_hash = password_hash($password, PASSWORD_BCRYPT);
        
        // Insert new user
        $this->db->prepare("INSERT INTO users (username, email, password_hash, first_name, last_name, role_id) VALUES (?, ?, ?, ?, ?, ?)");
        $this->db->bind('s', $username);
        $this->db->bind('s', $email);
        $this->db->bind('s', $password_hash);
        $this->db->bind('s', $first_name);
        $this->db->bind('s', $last_name);
        $this->db->bind('i', $role_id);
        
        if ($this->db->execute()) {
            // Log action
            $user_id = $this->db->lastInsertId();
            $this->logAction(null, 'user_registration', 'user', $user_id, null, ['username' => $username, 'email' => $email]);
            
            return ['success' => true, 'message' => 'User registered successfully', 'user_id' => $user_id];
        }
        
        return ['success' => false, 'message' => 'Registration failed. Please try again'];
    }
    
    /**
     * Login user
     */
    public function login($username, $password) {
        // Find user by username or email
        $this->db->prepare("SELECT user_id, username, email, password_hash, role_id, is_active FROM users WHERE (username = ? OR email = ?) AND is_active = 1");
        $this->db->bind('s', $username);
        $this->db->bind('s', $username);
        $this->db->execute();
        
        $user = $this->db->getResult();
        
        if (!$user) {
            $this->logAction(null, 'login_failed', 'user', null, 'failure', ['reason' => 'user_not_found']);
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        // Verify password
        if (!password_verify($password, $user->password_hash)) {
            $this->logAction(null, 'login_failed', 'user', $user->user_id, 'failure', ['reason' => 'invalid_password']);
            return ['success' => false, 'message' => 'Invalid username or password'];
        }
        
        // Create session
        $session_token = bin2hex(random_bytes(32));
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $expires_at = date('Y-m-d H:i:s', strtotime('+' . SESSION_TIMEOUT . ' seconds'));
        
        $this->db->prepare("INSERT INTO sessions (user_id, session_token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)");
        $this->db->bind('i', $user->user_id);
        $this->db->bind('s', $session_token);
        $this->db->bind('s', $ip_address);
        $this->db->bind('s', $user_agent);
        $this->db->bind('s', $expires_at);
        
        if ($this->db->execute()) {
            // Update last login
            $this->db->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
            $this->db->bind('i', $user->user_id);
            $this->db->execute();
            
            // Set session cookie
            setcookie(SESSION_NAME, $session_token, strtotime($expires_at), '/', '', false, true);
            $_SESSION[SESSION_NAME] = $session_token;
            $_SESSION['user_id'] = $user->user_id;
            $_SESSION['username'] = $user->username;
            $_SESSION['role_id'] = $user->role_id;
            
            // Log action
            $this->logAction($user->user_id, 'login', 'user', $user->user_id, 'success');
            
            return ['success' => true, 'message' => 'Login successful', 'user_id' => $user->user_id];
        }
        
        return ['success' => false, 'message' => 'Login failed. Please try again'];
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if (isset($_SESSION[SESSION_NAME])) {
            $session_token = $_SESSION[SESSION_NAME];
            
            // Invalidate session in database
            $this->db->prepare("UPDATE sessions SET is_active = 0 WHERE session_token = ?");
            $this->db->bind('s', $session_token);
            $this->db->execute();
            
            // Log action
            if (isset($_SESSION['user_id'])) {
                $this->logAction($_SESSION['user_id'], 'logout', 'user', $_SESSION['user_id'], 'success');
            }
        }
        
        // Clear session
        session_destroy();
        setcookie(SESSION_NAME, '', time() - 3600, '/');
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    /**
     * Check if user is logged in via session
     */
    public function checkSession() {
        // Start session if not started
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if (!isset($_SESSION[SESSION_NAME])) {
            return false;
        }
        
        $session_token = $_SESSION[SESSION_NAME];
        
        // Validate session in database
        $this->db->prepare("SELECT user_id FROM sessions WHERE session_token = ? AND is_active = 1 AND expires_at > NOW()");
        $this->db->bind('s', $session_token);
        $this->db->execute();
        
        $session = $this->db->getResult();
        
        if (!$session) {
            $this->logout();
            return false;
        }
        
        // Update last activity
        $this->db->prepare("UPDATE sessions SET last_activity = NOW() WHERE session_token = ?");
        $this->db->bind('s', $session_token);
        $this->db->execute();
        
        $this->user_id = $session->user_id;
        return true;
    }
    
    /**
     * Check if user is authenticated
     */
    public function isAuthenticated() {
        return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
    }
    
    /**
     * Get current user ID
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user details
     */
    public function getUser() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        if ($this->user) {
            return $this->user;
        }
        
        $user_id = $this->getUserId();
        
        $this->db->prepare("SELECT user_id, username, email, first_name, last_name, role_id, department, phone, created_at FROM users WHERE user_id = ?");
        $this->db->bind('i', $user_id);
        $this->db->execute();
        
        $this->user = $this->db->getResult();
        return $this->user;
    }
    
    /**
     * Get user role
     */
    public function getRole() {
        if (!$this->isAuthenticated()) {
            return null;
        }
        
        $role_id = $_SESSION['role_id'] ?? null;
        
        if (!$role_id) {
            return null;
        }
        
        $this->db->prepare("SELECT role_name, permissions FROM roles WHERE role_id = ?");
        $this->db->bind('i', $role_id);
        $this->db->execute();
        
        return $this->db->getResult();
    }
    
    /**
     * Check if user has permission
     */
    public function hasPermission($permission) {
        if (!$this->isAuthenticated()) {
            return false;
        }
        
        $role = $this->getRole();
        
        if (!$role) {
            return false;
        }
        
        $permissions = json_decode($role->permissions, true);
        
        return isset($permissions[$permission]) && $permissions[$permission] === true;
    }
    
    /**
     * Check if user has any of the given roles
     */
    public function hasRole($role_ids) {
        if (!is_array($role_ids)) {
            $role_ids = [$role_ids];
        }
        
        return in_array($_SESSION['role_id'] ?? null, $role_ids);
    }
    
    /**
     * Change password
     */
    public function changePassword($user_id, $old_password, $new_password) {
        if (strlen($new_password) < MIN_PASSWORD_LENGTH) {
            return ['success' => false, 'message' => 'New password must be at least ' . MIN_PASSWORD_LENGTH . ' characters'];
        }
        
        // Get current password hash
        $this->db->prepare("SELECT password_hash FROM users WHERE user_id = ?");
        $this->db->bind('i', $user_id);
        $this->db->execute();
        
        $user = $this->db->getResult();
        
        if (!$user || !password_verify($old_password, $user->password_hash)) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Update password
        $new_hash = password_hash($new_password, PASSWORD_BCRYPT);
        
        $this->db->prepare("UPDATE users SET password_hash = ? WHERE user_id = ?");
        $this->db->bind('s', $new_hash);
        $this->db->bind('i', $user_id);
        
        if ($this->db->execute()) {
            $this->logAction($user_id, 'password_change', 'user', $user_id, 'success');
            return ['success' => true, 'message' => 'Password changed successfully'];
        }
        
        return ['success' => false, 'message' => 'Password change failed'];
    }
    
    /**
     * Log user action to audit log
     */
    private function logAction($user_id, $action_type, $entity_type, $entity_id, $result_status = 'success', $values = []) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $new_values = !empty($values) ? json_encode($values) : null;
        
        $this->db->prepare("INSERT INTO audit_logs (user_id, action_type, entity_type, entity_id, ip_address, user_agent, result_status, new_values) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $this->db->bind('i', $user_id);
        $this->db->bind('s', $action_type);
        $this->db->bind('s', $entity_type);
        $this->db->bind('i', $entity_id);
        $this->db->bind('s', $ip_address);
        $this->db->bind('s', $user_agent);
        $this->db->bind('s', $result_status);
        $this->db->bind('s', $new_values);
        
        return $this->db->execute();
    }
}

?>
