"<?php
/**
 * User Model - Handles all user database operations
 */
class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Find user by email
     */
    public function findByEmail($email) {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        return $stmt->fetch();
    }
    
    /**
     * Find user by username
     */
    public function findByUsername($username) {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = :username LIMIT 1');
        $stmt->execute(['username' => $username]);
        return $stmt->fetch();
    }
    
    /**
     * Find user by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * Create new user
     */
    public function create($data) {
        $stmt = $this->db->prepare('INSERT INTO users (username, email, password, profile_image, role, status, email_verified)
                                    VALUES (:username, :email, :password, :profile_image, :role, :status, :email_verified)');
        return $stmt->execute([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
            'profile_image' => $data['profile_image'] ?? 'default.png',
            'role' => $data['role'] ?? 'user',
            'status' => $data['status'] ?? 'active',
            'email_verified' => $data['email_verified'] ?? 0
        ]);
    }
    
    /**
     * Update last login
     */
    public function updateLastLogin($userId) {
        $stmt = $this->db->prepare('UPDATE users SET last_login = NOW() WHERE id = :id');
        return $stmt->execute(['id' => $userId]);
    }
    
    /**
     * Update password
     */
    public function updatePassword($userId, $newPassword) {
        $hash = password_hash($newPassword, PASSWORD_BCRYPT);
        $stmt = $this->db->prepare('UPDATE users SET password = :password WHERE id = :id');
        return $stmt->execute(['password' => $hash, 'id' => $userId]);
    }
    
    /**
     * Update profile
     */
    public function updateProfile($userId, $data) {
        $fields = [];
        $params = ['id' => $userId];
        
        if (isset($data['username'])) {
            $fields[] = 'username = :username';
            $params['username'] = $data['username'];
        }
        if (isset($data['email'])) {
            $fields[] = 'email = :email';
            $params['email'] = $data['email'];
        }
        if (isset($data['profile_image'])) {
            $fields[] = 'profile_image = :profile_image';
            $params['profile_image'] = $data['profile_image'];
        }
        
        if (empty($fields)) return true;
        
        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * Count users by role
     */
    public function countByRole($role) {
        $stmt = $this->db->prepare('SELECT COUNT(*) as count FROM users WHERE role = :role');
        $stmt->execute(['role' => $role]);
        return $stmt->fetch()['count'];
    }
}
"