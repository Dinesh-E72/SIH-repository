<?php
require_once 'config.php';

$db = new Database();
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            getProfiles($db);
        } elseif ($action === 'detail') {
            getProfileDetail($db);
        }
        break;
    case 'PUT':
        if ($action === 'update') {
            updateProfile($db);
        }
        break;
}

function getProfiles($db) {
    $currentUser = getCurrentUser();
    $department = $_GET['department'] ?? 'all';
    $graduationYear = $_GET['graduation_year'] ?? 'all';
    $search = $_GET['search'] ?? '';
    $userType = $_GET['user_type'] ?? 'alumni'; // Default to alumni for students
    
    $sql = "SELECT u.id, u.first_name, u.last_name, u.department, u.user_type, u.current_position, 
                   u.company, u.location, u.graduation_year, u.bio, u.linkedin_url, u.github_url,
                   (SELECT COUNT(*) FROM alumni_badges ab WHERE ab.user_id = u.id) as badge_count
            FROM users u
            WHERE u.status = 'active' AND u.id != ?";
    
    $params = [$currentUser['id']];
    
    // Filter by user type
    if ($userType !== 'all') {
        $sql .= " AND u.user_type = ?";
        $params[] = $userType;
    }
    
    // Filter by department
    if ($department !== 'all') {
        $sql .= " AND u.department = ?";
        $params[] = $department;
    }
    
    // Filter by graduation year
    if ($graduationYear !== 'all') {
        $sql .= " AND u.graduation_year = ?";
        $params[] = $graduationYear;
    }
    
    // Search functionality
    if (!empty($search)) {
        $sql .= " AND (CONCAT(u.first_name, ' ', u.last_name) LIKE ? OR u.company LIKE ? OR u.current_position LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    $sql .= " ORDER BY u.last_login DESC LIMIT 50";
    
    $profiles = $db->fetchAll($sql, $params);
    
    // Get badges for each profile
    foreach ($profiles as &$profile) {
        if ($profile['user_type'] === 'alumni') {
            $profile['badges'] = $db->fetchAll(
                "SELECT badge_type, badge_name FROM alumni_badges WHERE user_id = ? ORDER BY earned_date DESC",
                [$profile['id']]
            );
        } else {
            $profile['badges'] = [];
        }
    }
    
    jsonResponse(['profiles' => $profiles]);
}

function getProfileDetail($db) {
    $profileId = $_GET['profile_id'] ?? '';
    $currentUser = getCurrentUser();
    
    if (empty($profileId)) {
        jsonResponse(['error' => 'Profile ID required'], 400);
    }
    
    // Get profile details
    $profile = $db->fetch(
        "SELECT u.*, 
                (SELECT COUNT(*) FROM messages m WHERE (m.sender_id = u.id OR m.receiver_id = u.id) AND (m.sender_id = ? OR m.receiver_id = ?)) as message_count
         FROM users u
         WHERE u.id = ? AND u.status = 'active'",
        [$currentUser['id'], $currentUser['id'], $profileId]
    );
    
    if (!$profile) {
        jsonResponse(['error' => 'Profile not found'], 404);
    }
    
    // Remove sensitive information
    unset($profile['password']);
    
    // Get badges if alumni
    if ($profile['user_type'] === 'alumni') {
        $profile['badges'] = $db->fetchAll(
            "SELECT * FROM alumni_badges WHERE user_id = ? ORDER BY earned_date DESC",
            [$profileId]
        );
        
        // Get mentorship stats if alumni
        $profile['mentorship_stats'] = $db->fetch(
            "SELECT 
                COUNT(CASE WHEN status = 'active' THEN 1 END) as active_mentees,
                COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_mentorships
             FROM mentorships
             WHERE mentor_id = ?",
            [$profileId]
        );
    } else {
        $profile['badges'] = [];
        $profile['mentorship_stats'] = null;
    }
    
    // Check if there's an existing conversation
    $profile['has_conversation'] = $profile['message_count'] > 0;
    
    jsonResponse(['profile' => $profile]);
}

function updateProfile($db) {
    $currentUser = getCurrentUser();
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validate required fields
    $required = ['first_name', 'last_name', 'email'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['error' => "Field $field is required"], 400);
        }
    }
    
    // Check if email is already taken by another user
    $existingUser = $db->fetch(
        "SELECT id FROM users WHERE email = ? AND id != ?",
        [$input['email'], $currentUser['id']]
    );
    
    if ($existingUser) {
        jsonResponse(['error' => 'Email already in use'], 409);
    }
    
    // Prepare update data
    $updateFields = [
        'first_name' => sanitize($input['first_name']),
        'last_name' => sanitize($input['last_name']),
        'email' => sanitize($input['email']),
        'phone' => sanitize($input['phone'] ?? ''),
        'current_position' => sanitize($input['current_position'] ?? ''),
        'company' => sanitize($input['company'] ?? ''),
        'location' => sanitize($input['location'] ?? ''),
        'bio' => sanitize($input['bio'] ?? ''),
        'linkedin_url' => sanitize($input['linkedin_url'] ?? ''),
        'github_url' => sanitize($input['github_url'] ?? ''),
        'graduation_year' => !empty($input['graduation_year']) ? intval($input['graduation_year']) : null
    ];
    
    // Build update query
    $setParts = [];
    $params = [];
    
    foreach ($updateFields as $field => $value) {
        if ($value !== null && $value !== '') {
            $setParts[] = "$field = ?";
            $params[] = $value;
        } elseif ($value === '') {
            // Allow empty strings for optional fields
            $setParts[] = "$field = ?";
            $params[] = null;
        }
    }
    
    $setParts[] = "updated_at = NOW()";
    $params[] = $currentUser['id'];
    
    $sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE id = ?";
    
    try {
        $db->query($sql, $params);
        
        // Get updated user data
        $updatedUser = $db->fetch(
            "SELECT * FROM users WHERE id = ?",
            [$currentUser['id']]
        );
        
        unset($updatedUser['password']);
        
        // Update session data
        $_SESSION['user_data'] = array_merge($_SESSION['user_data'], [
            'first_name' => $updatedUser['first_name'],
            'last_name' => $updatedUser['last_name'],
            'email' => $updatedUser['email']
        ]);
        
        jsonResponse([
            'success' => true, 
            'message' => 'Profile updated successfully',
            'user' => $updatedUser
        ]);
        
    } catch (Exception $e) {
        jsonResponse(['error' => 'Failed to update profile'], 500);
    }
}
?>