<?php
require_once 'config.php';

$db = new Database();

// Handle different request methods
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'POST':
        if ($action === 'login') {
            handleLogin($db);
        } elseif ($action === 'logout') {
            handleLogout();
        } elseif ($action === 'register') {
            handleRegister($db);
        }
        break;
    case 'GET':
        if ($action === 'profile') {
            getUserProfile($db);
        }
        break;
}

function handleLogin($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    $userId = sanitize($input['user_id'] ?? '');
    $password = $input['password'] ?? '';
    $userType = sanitize($input['user_type'] ?? '');
    
    if (empty($userId) || empty($password) || empty($userType)) {
        jsonResponse(['error' => 'All fields are required'], 400);
    }
    
    // Check user credentials
    $user = $db->fetch(
        "SELECT * FROM users WHERE user_id = ? AND user_type = ? AND status = 'active'",
        [$userId, $userType]
    );
    
    if (!$user || !verifyPassword($password, $user['password'])) {
        jsonResponse(['error' => 'Invalid credentials'], 401);
    }
    
    // Update last login
    $db->query(
        "UPDATE users SET last_login = NOW() WHERE id = ?",
        [$user['id']]
    );
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_type'] = $user['user_type'];
    $_SESSION['user_data'] = [
        'id' => $user['id'],
        'user_id' => $user['user_id'],
        'first_name' => $user['first_name'],
        'last_name' => $user['last_name'],
        'email' => $user['email'],
        'department' => $user['department'],
        'user_type' => $user['user_type']
    ];
    
    jsonResponse([
        'success' => true,
        'user' => $_SESSION['user_data'],
        'redirect' => $user['user_type'] === 'alumni' ? 'alumni_dashboard.html' : 'student_dashboard.html'
    ]);
}

function handleLogout() {
    session_destroy();
    jsonResponse(['success' => true]);
}

function handleRegister($db) {
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate input
    $required = ['user_id', 'password', 'email', 'first_name', 'last_name', 'department', 'user_type'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['error' => "Field $field is required"], 400);
        }
    }
    
    // Check if user already exists
    $existing = $db->fetch(
        "SELECT id FROM users WHERE user_id = ? OR email = ?",
        [$input['user_id'], $input['email']]
    );
    
    if ($existing) {
        jsonResponse(['error' => 'User already exists'], 409);
    }
    
    // Insert new user
    $hashedPassword = hashPassword($input['password']);
    
    $db->query(
        "INSERT INTO users (user_id, password, email, first_name, last_name, department, user_type, batch_year, graduation_year) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $input['user_id'],
            $hashedPassword,
            $input['email'],
            $input['first_name'],
            $input['last_name'],
            $input['department'],
            $input['user_type'],
            $input['batch_year'] ?? null,
            $input['graduation_year'] ?? null
        ]
    );
    
    jsonResponse(['success' => true, 'message' => 'Registration successful']);
}

function getUserProfile($db) {
    requireAuth();
    
    $user = getCurrentUser();
    
    // Get user badges if alumni
    $badges = [];
    if ($user['user_type'] === 'alumni') {
        $badges = $db->fetchAll(
            "SELECT * FROM alumni_badges WHERE user_id = ?",
            [$user['id']]
        );
    }
    
    $user['badges'] = $badges;
    unset($user['password']); // Remove password from response
    
    jsonResponse(['user' => $user]);
}
?>