<?php
require_once 'config.php';

$db = new Database();
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'contacts') {
            getContacts($db);
        } elseif ($action === 'messages') {
            getMessages($db);
        } elseif ($action === 'recent') {
            getRecentMessages($db);
        }
        break;
    case 'POST':
        if ($action === 'send') {
            sendMessage($db);
        }
        break;
    case 'PUT':
        if ($action === 'mark_read') {
            markAsRead($db);
        }
        break;
}

function getContacts($db) {
    $currentUser = getCurrentUser();
    
    // Get all users except current user
    $contacts = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.department, u.user_type, u.current_position, u.company,
                u.last_login, 
                (SELECT COUNT(*) FROM messages m WHERE m.sender_id = u.id AND m.receiver_id = ? AND m.is_read = FALSE) as unread_count
         FROM users u 
         WHERE u.id != ? AND u.status = 'active' 
         ORDER BY u.last_login DESC",
        [$currentUser['id'], $currentUser['id']]
    );
    
    jsonResponse(['contacts' => $contacts]);
}

function getMessages($db) {
    $currentUser = getCurrentUser();
    $contactId = $_GET['contact_id'] ?? '';
    
    if (empty($contactId)) {
        jsonResponse(['error' => 'Contact ID required'], 400);
    }
    
    // Get conversation between current user and contact
    $messages = $db->fetchAll(
        "SELECT m.*, 
                sender.first_name as sender_name, sender.last_name as sender_lastname,
                receiver.first_name as receiver_name, receiver.last_name as receiver_lastname
         FROM messages m
         JOIN users sender ON m.sender_id = sender.id
         JOIN users receiver ON m.receiver_id = receiver.id
         WHERE (m.sender_id = ? AND m.receiver_id = ?) 
            OR (m.sender_id = ? AND m.receiver_id = ?)
         ORDER BY m.sent_at ASC",
        [$currentUser['id'], $contactId, $contactId, $currentUser['id']]
    );
    
    // Mark messages as read
    $db->query(
        "UPDATE messages SET is_read = TRUE 
         WHERE sender_id = ? AND receiver_id = ? AND is_read = FALSE",
        [$contactId, $currentUser['id']]
    );
    
    jsonResponse(['messages' => $messages]);
}

function getRecentMessages($db) {
    $currentUser = getCurrentUser();
    
    // Get recent conversations
    $recentMessages = $db->fetchAll(
        "SELECT DISTINCT
            CASE 
                WHEN m.sender_id = ? THEN m.receiver_id 
                ELSE m.sender_id 
            END as contact_id,
            CASE 
                WHEN m.sender_id = ? THEN CONCAT(receiver.first_name, ' ', receiver.last_name)
                ELSE CONCAT(sender.first_name, ' ', sender.last_name)
            END as contact_name,
            CASE 
                WHEN m.sender_id = ? THEN receiver.user_type
                ELSE sender.user_type
            END as contact_type,
            m.message,
            m.sent_at,
            (SELECT COUNT(*) FROM messages m2 WHERE m2.sender_id = contact_id AND m2.receiver_id = ? AND m2.is_read = FALSE) as unread_count
         FROM messages m
         JOIN users sender ON m.sender_id = sender.id
         JOIN users receiver ON m.receiver_id = receiver.id
         WHERE m.sender_id = ? OR m.receiver_id = ?
         ORDER BY m.sent_at DESC
         LIMIT 10",
        [$currentUser['id'], $currentUser['id'], $currentUser['id'], $currentUser['id'], $currentUser['id'], $currentUser['id']]
    );
    
    jsonResponse(['recent_messages' => $recentMessages]);
}

function sendMessage($db) {
    $currentUser = getCurrentUser();
    $input = json_decode(file_get_contents('php://input'), true);
    
    $receiverId = $input['receiver_id'] ?? '';
    $message = trim($input['message'] ?? '');
    
    if (empty($receiverId) || empty($message)) {
        jsonResponse(['error' => 'Receiver ID and message are required'], 400);
    }
    
    // Verify receiver exists
    $receiver = $db->fetch("SELECT id FROM users WHERE id = ? AND status = 'active'", [$receiverId]);
    if (!$receiver) {
        jsonResponse(['error' => 'Invalid receiver'], 400);
    }
    
    // Insert message
    $db->query(
        "INSERT INTO messages (sender_id, receiver_id, message) VALUES (?, ?, ?)",
        [$currentUser['id'], $receiverId, $message]
    );
    
    $messageId = $db->lastInsertId();
    
    // Get the created message with user info
    $createdMessage = $db->fetch(
        "SELECT m.*, 
                sender.first_name as sender_name, sender.last_name as sender_lastname
         FROM messages m
         JOIN users sender ON m.sender_id = sender.id
         WHERE m.id = ?",
        [$messageId]
    );
    
    jsonResponse(['success' => true, 'message' => $createdMessage]);
}

function markAsRead($db) {
    $currentUser = getCurrentUser();
    $input = json_decode(file_get_contents('php://input'), true);
    
    $senderId = $input['sender_id'] ?? '';
    
    if (empty($senderId)) {
        jsonResponse(['error' => 'Sender ID required'], 400);
    }
    
    // Mark all messages from sender as read
    $db->query(
        "UPDATE messages SET is_read = TRUE 
         WHERE sender_id = ? AND receiver_id = ? AND is_read = FALSE",
        [$senderId, $currentUser['id']]
    );
    
    jsonResponse(['success' => true]);
}
?>