<?php
/**
 * Authentication API Endpoints
 */

require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$auth = new AuthManager();

// Get action from request
$action = $_GET['action'] ?? $_POST['action'] ?? '';
$sessionId = $_COOKIE['session_id'] ?? $_GET['session_id'] ?? '';

try {
    switch ($action) {
        /**
         * POST /auth_api.php?action=login
         */
        case 'login':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $username = trim($input['username'] ?? '');
            $password = $input['password'] ?? '';
            
            if (empty($username) || empty($password)) {
                echo json_encode(['success' => false, 'error' => 'Username dan password harus diisi']);
                exit;
            }
            
            $result = $auth->login($username, $password);
            
            if ($result['success']) {
                // Set session cookie
                setcookie('session_id', $result['session_id'], time() + (24 * 3600), '/');
                unset($result['session_id']);
            }
            
            echo json_encode($result);
            break;
            
        /**
         * POST /auth_api.php?action=logout
         */
        case 'logout':
            if (!empty($sessionId)) {
                $auth->logout($sessionId);
                setcookie('session_id', '', time() - 3600, '/');
            }
            echo json_encode(['success' => true]);
            break;
            
        /**
         * GET /auth_api.php?action=check
         * Check if user is logged in
         */
        case 'check':
            if (empty($sessionId)) {
                echo json_encode(['logged_in' => false]);
                exit;
            }
            
            $user = $auth->getCurrentUser($sessionId);
            if ($user) {
                echo json_encode([
                    'logged_in' => true,
                    'user' => $user
                ]);
            } else {
                setcookie('session_id', '', time() - 3600, '/');
                echo json_encode(['logged_in' => false]);
            }
            break;
            
        /**
         * GET /auth_api.php?action=users
         * Get all users (Admin only)
         */
        case 'users':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $users = $auth->getAllUsers();
            echo json_encode(['success' => true, 'users' => $users]);
            break;
            
        /**
         * POST /auth_api.php?action=create_user
         * Create new user (Admin only)
         */
        case 'create_user':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $username = trim($input['username'] ?? '');
            $email = trim($input['email'] ?? '');
            $password = $input['password'] ?? '';
            $role = $input['role'] ?? 'user';
            
            if (empty($username) || empty($email) || empty($password)) {
                echo json_encode(['success' => false, 'error' => 'Semua field harus diisi']);
                exit;
            }
            
            $result = $auth->createUser($username, $email, $password, $role, $sessionId);
            echo json_encode($result);
            break;
            
        /**
         * POST /auth_api.php?action=delete_user
         * Delete user (Admin only)
         */
        case 'delete_user':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $input['user_id'] ?? 0;
            
            $result = $auth->deleteUser($userId, $sessionId);
            echo json_encode($result);
            break;
            
        /**
         * POST /auth_api.php?action=toggle_user
         * Toggle user active status (Admin only)
         */
        case 'toggle_user':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $userId = $input['user_id'] ?? 0;
            
            $result = $auth->toggleUserStatus($userId, $sessionId);
            echo json_encode($result);
            break;
            
        /**
         * POST /auth_api.php?action=request_account
         * Submit account request
         */
        case 'request_account':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                echo json_encode(['success' => false, 'error' => 'Method not allowed']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $username = trim($input['username'] ?? '');
            $email = trim($input['email'] ?? '');
            $reason = trim($input['reason'] ?? '');
            
            if (empty($username) || empty($email) || empty($reason)) {
                echo json_encode(['success' => false, 'error' => 'Semua field harus diisi']);
                exit;
            }
            
            $result = $auth->submitAccountRequest($username, $email, $reason);
            echo json_encode($result);
            break;
            
        /**
         * GET /auth_api.php?action=requests
         * Get all account requests (Admin only)
         */
        case 'requests':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $requests = $auth->getAllRequests();
            echo json_encode(['success' => true, 'requests' => $requests]);
            break;
            
        /**
         * POST /auth_api.php?action=approve_request
         * Approve account request (Admin only)
         */
        case 'approve_request':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $requestId = $input['request_id'] ?? 0;
            
            $result = $auth->createUserFromRequest($requestId, $sessionId);
            echo json_encode($result);
            break;
            
        /**
         * POST /auth_api.php?action=reject_request
         * Reject account request (Admin only)
         */
        case 'reject_request':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $requestId = $input['request_id'] ?? 0;
            
            $result = $auth->rejectRequest($requestId, $sessionId);
            echo json_encode($result);
            break;
            
        /**
         * POST /auth_api.php?action=submit_report
         * Submit word report
         */
        case 'submit_report':
            if (empty($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Anda harus login untuk mengirim report']);
                exit;
            }
            
            $user = $auth->getCurrentUser($sessionId);
            if (!$user) {
                echo json_encode(['success' => false, 'error' => 'Sesi tidak valid']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $word = trim($input['word'] ?? '');
            $issueType = $input['issue_type'] ?? 'other';
            $description = trim($input['description'] ?? '');
            
            if (empty($word) || empty($description)) {
                echo json_encode(['success' => false, 'error' => 'Kata dan deskripsi harus diisi']);
                exit;
            }
            
            $result = $auth->submitReport($user['user_id'], $word, $issueType, $description);
            echo json_encode($result);
            break;
            
        /**
         * GET /auth_api.php?action=reports
         * Get all reports (Admin only)
         */
        case 'reports':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $reports = $auth->getAllReports();
            echo json_encode(['success' => true, 'reports' => $reports]);
            break;
            
        /**
         * POST /auth_api.php?action=update_report
         * Update report status (Admin only)
         */
        case 'update_report':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $reportId = $input['report_id'] ?? 0;
            $status = $input['status'] ?? 'pending';
            $adminNotes = trim($input['admin_notes'] ?? '');
            
            $result = $auth->updateReport($reportId, $status, $adminNotes, $sessionId);
            echo json_encode($result);
            break;
            
        /**
         * GET /auth_api.php?action=dashboard
         * Get dashboard statistics (Admin only)
         */
        case 'dashboard':
            if (!$auth->isAdmin($sessionId)) {
                echo json_encode(['success' => false, 'error' => 'Akses ditolak. Admin only.']);
                exit;
            }
            
            $stats = $auth->getDashboardStats();
            echo json_encode(['success' => true, 'stats' => $stats]);
            break;
            
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}
