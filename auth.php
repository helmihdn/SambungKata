<?php
/**
 * User Authentication & Management System
 * Handles users, sessions, and reports using JSON storage
 */

class AuthManager {
    private $usersFile;
    private $sessionsFile;
    private $requestsFile;
    private $reportsFile;
    
    public function __construct() {
        $this->usersFile = __DIR__ . '/data/users.json';
        $this->sessionsFile = __DIR__ . '/data/sessions.json';
        $this->requestsFile = __DIR__ . '/data/account_requests.json';
        $this->reportsFile = __DIR__ . '/data/reports.json';
        
        // Initialize data directory and files
        $this->initializeData();
    }
    
    /**
     * Initialize data directory and files
     */
    private function initializeData() {
        $dataDir = __DIR__ . '/data';
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }
        
        // Initialize users file with default admin if not exists
        if (!file_exists($this->usersFile)) {
            $defaultAdmin = [
                'users' => [
                    [
                        'id' => 1,
                        'username' => 'admin',
                        'email' => 'admin@sambungkata.local',
                        'password' => password_hash('admin123', PASSWORD_DEFAULT),
                        'role' => 'admin',
                        'created_at' => date('Y-m-d H:i:s'),
                        'last_login' => null,
                        'is_active' => true
                    ]
                ]
            ];
            $this->saveJson($this->usersFile, $defaultAdmin);
        }
        
        // Initialize other files
        if (!file_exists($this->sessionsFile)) {
            $this->saveJson($this->sessionsFile, ['sessions' => []]);
        }
        if (!file_exists($this->requestsFile)) {
            $this->saveJson($this->requestsFile, ['requests' => []]);
        }
        if (!file_exists($this->reportsFile)) {
            $this->saveJson($this->reportsFile, ['reports' => []]);
        }
    }
    
    /**
     * Save data to JSON file
     */
    private function saveJson($file, $data) {
        return file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }
    
    /**
     * Load data from JSON file
     */
    private function loadJson($file) {
        if (!file_exists($file)) {
            return [];
        }
        $content = file_get_contents($file);
        return json_decode($content, true) ?: [];
    }
    
    /**
     * Authenticate user
     */
    public function login($username, $password) {
        $data = $this->loadJson($this->usersFile);
        $users = $data['users'] ?? [];
        
        foreach ($users as &$user) {
            if (($user['username'] === $username || $user['email'] === $username) && 
                password_verify($password, $user['password'])) {
                
                if (!$user['is_active']) {
                    return ['success' => false, 'error' => 'Akun Anda tidak aktif. Hubungi Admin.'];
                }
                
                // Create session
                $sessionId = bin2hex(random_bytes(32));
                $session = [
                    'session_id' => $sessionId,
                    'user_id' => $user['id'],
                    'username' => $user['username'],
                    'role' => $user['role'],
                    'created_at' => time(),
                    'expires_at' => time() + (24 * 3600) // 24 hours
                ];
                
                // Save session
                $sessionsData = $this->loadJson($this->sessionsFile);
                $sessionsData['sessions'][] = $session;
                $this->saveJson($this->sessionsFile, $sessionsData);
                
                // Update last login
                $user['last_login'] = date('Y-m-d H:i:s');
                $this->saveJson($this->usersFile, $data);
                
                return [
                    'success' => true,
                    'session_id' => $sessionId,
                    'user' => [
                        'id' => $user['id'],
                        'username' => $user['username'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ]
                ];
            }
        }
        
        return ['success' => false, 'error' => 'Username atau password salah'];
    }
    
    /**
     * Logout user
     */
    public function logout($sessionId) {
        $sessionsData = $this->loadJson($this->sessionsFile);
        $sessionsData['sessions'] = array_filter(
            $sessionsData['sessions'],
            fn($s) => $s['session_id'] !== $sessionId
        );
        $this->saveJson($this->sessionsFile, $sessionsData);
        return true;
    }
    
    /**
     * Validate session
     */
    public function validateSession($sessionId) {
        $sessionsData = $this->loadJson($this->sessionsFile);
        $sessions = $sessionsData['sessions'] ?? [];
        
        foreach ($sessions as $session) {
            if ($session['session_id'] === $sessionId) {
                if ($session['expires_at'] < time()) {
                    // Session expired
                    $this->logout($sessionId);
                    return null;
                }
                
                // Extend session
                $session['expires_at'] = time() + (24 * 3600);
                $this->saveJson($this->sessionsFile, $sessionsData);
                
                return [
                    'user_id' => $session['user_id'],
                    'username' => $session['username'],
                    'role' => $session['role']
                ];
            }
        }
        
        return null;
    }
    
    /**
     * Get current user from session
     */
    public function getCurrentUser($sessionId) {
        return $this->validateSession($sessionId);
    }
    
    /**
     * Check if user is admin
     */
    public function isAdmin($sessionId) {
        $user = $this->getCurrentUser($sessionId);
        return $user && $user['role'] === 'admin';
    }
    
    /**
     * Create new user (Admin only)
     */
    public function createUser($username, $email, $password, $role = 'user', $creatorId) {
        if (!$this->isAdmin($creatorId)) {
            return ['success' => false, 'error' => 'Hanya Admin yang dapat membuat akun'];
        }
        
        $data = $this->loadJson($this->usersFile);
        $users = $data['users'] ?? [];
        
        // Check if username or email exists
        foreach ($users as $user) {
            if ($user['username'] === $username) {
                return ['success' => false, 'error' => 'Username sudah digunakan'];
            }
            if ($user['email'] === $email) {
                return ['success' => false, 'error' => 'Email sudah digunakan'];
            }
        }
        
        $newUser = [
            'id' => count($users) + 1,
            'username' => $username,
            'email' => $email,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role' => $role,
            'created_at' => date('Y-m-d H:i:s'),
            'last_login' => null,
            'is_active' => true
        ];
        
        $users[] = $newUser;
        $data['users'] = $users;
        $this->saveJson($this->usersFile, $data);
        
        return ['success' => true, 'user_id' => $newUser['id']];
    }
    
    /**
     * Create user from request (Admin only)
     */
    public function createUserFromRequest($requestId, $creatorId) {
        if (!$this->isAdmin($creatorId)) {
            return ['success' => false, 'error' => 'Hanya Admin yang dapat membuat akun'];
        }
        
        $requestsData = $this->loadJson($this->requestsFile);
        $requests = $requestsData['requests'] ?? [];
        
        $requestIndex = -1;
        foreach ($requests as $index => $req) {
            if ($req['id'] == $requestId) {
                $requestIndex = $index;
                break;
            }
        }
        
        if ($requestIndex === -1) {
            return ['success' => false, 'error' => 'Request tidak ditemukan'];
        }
        
        $request = $requests[$requestIndex];
        
        // Create user
        $result = $this->createUser(
            $request['username'],
            $request['email'],
            bin2hex(random_bytes(8)), // Random password
            'user',
            $creatorId
        );
        
        if ($result['success']) {
            // Mark request as processed
            $requests[$requestIndex]['status'] = 'approved';
            $requests[$requestIndex]['processed_at'] = date('Y-m-d H:i:s');
            $requests[$requestIndex]['processed_by'] = $creatorId;
            $requestsData['requests'] = $requests;
            $this->saveJson($this->requestsFile, $requestsData);
        }
        
        return $result;
    }
    
    /**
     * Delete user
     */
    public function deleteUser($userId, $adminId) {
        if (!$this->isAdmin($adminId)) {
            return ['success' => false, 'error' => 'Hanya Admin yang dapat menghapus akun'];
        }
        
        $data = $this->loadJson($this->usersFile);
        $users = $data['users'] ?? [];
        
        // Cannot delete admin
        foreach ($users as $user) {
            if ($user['id'] == $userId && $user['role'] === 'admin') {
                return ['success' => false, 'error' => 'Tidak dapat menghapus akun Admin'];
            }
        }
        
        $users = array_filter($users, fn($u) => $u['id'] != $userId);
        $data['users'] = array_values($users);
        $this->saveJson($this->usersFile, $data);
        
        return ['success' => true];
    }
    
    /**
     * Toggle user active status
     */
    public function toggleUserStatus($userId, $adminId) {
        if (!$this->isAdmin($adminId)) {
            return ['success' => false, 'error' => 'Hanya Admin yang dapat mengubah status'];
        }
        
        $data = $this->loadJson($this->usersFile);
        $users = $data['users'] ?? [];
        
        foreach ($users as &$user) {
            if ($user['id'] == $userId) {
                if ($user['role'] === 'admin') {
                    return ['success' => false, 'error' => 'Tidak dapat mengubah status Admin'];
                }
                $user['is_active'] = !$user['is_active'];
                $this->saveJson($this->usersFile, $data);
                return ['success' => true, 'is_active' => $user['is_active']];
            }
        }
        
        return ['success' => false, 'error' => 'User tidak ditemukan'];
    }
    
    /**
     * Get all users
     */
    public function getAllUsers() {
        $data = $this->loadJson($this->usersFile);
        $users = $data['users'] ?? [];
        
        // Remove passwords from response
        return array_map(fn($u) => [
            'id' => $u['id'],
            'username' => $u['username'],
            'email' => $u['email'],
            'role' => $u['role'],
            'created_at' => $u['created_at'],
            'last_login' => $u['last_login'],
            'is_active' => $u['is_active']
        ], $users);
    }
    
    /**
     * Submit account request
     */
    public function submitAccountRequest($username, $email, $reason) {
        $requestsData = $this->loadJson($this->requestsFile);
        $requests = $requestsData['requests'] ?? [];
        
        // Check if email already requested
        foreach ($requests as $req) {
            if ($req['email'] === $email && $req['status'] === 'pending') {
                return ['success' => false, 'error' => 'Request dengan email ini sudah ada'];
            }
        }
        
        $newRequest = [
            'id' => count($requests) + 1,
            'username' => trim($username),
            'email' => trim($email),
            'reason' => trim($reason),
            'status' => 'pending',
            'created_at' => date('Y-m-d H:i:s'),
            'processed_at' => null,
            'processed_by' => null
        ];
        
        $requests[] = $newRequest;
        $requestsData['requests'] = $requests;
        $this->saveJson($this->requestsFile, $requestsData);
        
        return ['success' => true, 'request_id' => $newRequest['id']];
    }
    
    /**
     * Get all account requests
     */
    public function getAllRequests() {
        $data = $this->loadJson($this->requestsFile);
        return $data['requests'] ?? [];
    }
    
    /**
     * Reject account request
     */
    public function rejectRequest($requestId, $adminId) {
        if (!$this->isAdmin($adminId)) {
            return ['success' => false, 'error' => 'Hanya Admin yang dapat menolak request'];
        }
        
        $requestsData = $this->loadJson($this->requestsFile);
        $requests = $requestsData['requests'] ?? [];
        
        foreach ($requests as &$req) {
            if ($req['id'] == $requestId) {
                $req['status'] = 'rejected';
                $req['processed_at'] = date('Y-m-d H:i:s');
                $req['processed_by'] = $adminId;
                $requestsData['requests'] = $requests;
                $this->saveJson($this->requestsFile, $requestsData);
                return ['success' => true];
            }
        }
        
        return ['success' => false, 'error' => 'Request tidak ditemukan'];
    }
    
    /**
     * Submit word report
     */
    public function submitReport($userId, $word, $issueType, $description) {
        $reportsData = $this->loadJson($this->reportsFile);
        $reports = $reportsData['reports'] ?? [];
        
        $newReport = [
            'id' => count($reports) + 1,
            'user_id' => $userId,
            'word' => trim($word),
            'issue_type' => $issueType, // 'incorrect', 'missing', 'other'
            'description' => trim($description),
            'status' => 'pending', // pending, reviewed, resolved
            'created_at' => date('Y-m-d H:i:s'),
            'reviewed_at' => null,
            'reviewed_by' => null,
            'admin_notes' => null
        ];
        
        $reports[] = $newReport;
        $reportsData['reports'] = $reports;
        $this->saveJson($this->reportsFile, $reportsData);
        
        return ['success' => true, 'report_id' => $newReport['id']];
    }
    
    /**
     * Get all reports
     */
    public function getAllReports() {
        $data = $this->loadJson($this->reportsFile);
        $reports = $data['reports'] ?? [];
        
        // Add username to reports
        $usersData = $this->loadJson($this->usersFile);
        $users = $usersData['users'] ?? [];
        $userMap = array_column($users, null, 'id');
        
        return array_map(fn($r) => [
            ...$r,
            'username' => $userMap[$r['user_id']]['username'] ?? 'Unknown'
        ], $reports);
    }
    
    /**
     * Update report status
     */
    public function updateReport($reportId, $status, $adminNotes, $adminId) {
        if (!$this->isAdmin($adminId)) {
            return ['success' => false, 'error' => 'Hanya Admin yang dapat update report'];
        }
        
        $reportsData = $this->loadJson($this->reportsFile);
        $reports = $reportsData['reports'] ?? [];
        
        foreach ($reports as &$report) {
            if ($report['id'] == $reportId) {
                $report['status'] = $status;
                $report['reviewed_at'] = date('Y-m-d H:i:s');
                $report['reviewed_by'] = $adminId;
                $report['admin_notes'] = $adminNotes;
                $reportsData['reports'] = $reports;
                $this->saveJson($this->reportsFile, $reportsData);
                return ['success' => true];
            }
        }
        
        return ['success' => false, 'error' => 'Report tidak ditemukan'];
    }
    
    /**
     * Get dashboard statistics
     */
    public function getDashboardStats() {
        $usersData = $this->loadJson($this->usersFile);
        $requestsData = $this->loadJson($this->requestsFile);
        $reportsData = $this->loadJson($this->reportsFile);
        
        $users = $usersData['users'] ?? [];
        $requests = $requestsData['requests'] ?? [];
        $reports = $reportsData['reports'] ?? [];
        
        return [
            'total_users' => count($users),
            'active_users' => count(array_filter($users, fn($u) => $u['is_active'])),
            'total_requests' => count($requests),
            'pending_requests' => count(array_filter($requests, fn($r) => $r['status'] === 'pending')),
            'total_reports' => count($reports),
            'pending_reports' => count(array_filter($reports, fn($r) => $r['status'] === 'pending')),
            'resolved_reports' => count(array_filter($reports, fn($r) => $r['status'] === 'resolved'))
        ];
    }
}
