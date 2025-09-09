<?php
require_once 'config.php';

$db = new Database();
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'list') {
            getEvents($db);
        } elseif ($action === 'upcoming') {
            getUpcomingEvents($db);
        } elseif ($action === 'details') {
            getEventDetails($db);
        }
        break;
    case 'POST':
        if ($action === 'rsvp') {
            handleRSVP($db);
        } elseif ($action === 'create') {
            createEvent($db);
        }
        break;
}

function getEvents($db) {
    $currentUser = getCurrentUser();
    $eventType = $_GET['type'] ?? 'all';
    $limit = $_GET['limit'] ?? 50;
    
    $sql = "SELECT e.*, 
                   creator.first_name as creator_name, creator.last_name as creator_lastname,
                   (SELECT COUNT(*) FROM event_responses er WHERE er.event_id = e.id AND er.response = 'attend') as attendee_count,
                   (SELECT response FROM event_responses er WHERE er.event_id = e.id AND er.user_id = ?) as user_response
            FROM events e
            LEFT JOIN users creator ON e.created_by = creator.id
            WHERE e.status != 'cancelled'";
    
    $params = [$currentUser['id']];
    
    if ($eventType !== 'all') {
        $sql .= " AND e.event_type = ?";
        $params[] = $eventType;
    }
    
    $sql .= " ORDER BY e.event_date ASC LIMIT " . intval($limit);
    
    $events = $db->fetchAll($sql, $params);
    
    jsonResponse(['events' => $events]);
}

function getUpcomingEvents($db) {
    $currentUser = getCurrentUser();
    
    $events = $db->fetchAll(
        "SELECT e.*, 
                creator.first_name as creator_name, creator.last_name as creator_lastname,
                (SELECT COUNT(*) FROM event_responses er WHERE er.event_id = e.id AND er.response = 'attend') as attendee_count,
                (SELECT response FROM event_responses er WHERE er.event_id = e.id AND er.user_id = ?) as user_response
         FROM events e
         LEFT JOIN users creator ON e.created_by = creator.id
         WHERE e.event_date > NOW() AND e.status = 'upcoming'
         ORDER BY e.event_date ASC
         LIMIT 5",
        [$currentUser['id']]
    );
    
    jsonResponse(['upcoming_events' => $events]);
}

function getEventDetails($db) {
    $eventId = $_GET['event_id'] ?? '';
    $currentUser = getCurrentUser();
    
    if (empty($eventId)) {
        jsonResponse(['error' => 'Event ID required'], 400);
    }
    
    // Get event details
    $event = $db->fetch(
        "SELECT e.*, 
                creator.first_name as creator_name, creator.last_name as creator_lastname,
                creator.email as creator_email,
                (SELECT response FROM event_responses er WHERE er.event_id = e.id AND er.user_id = ?) as user_response
         FROM events e
         LEFT JOIN users creator ON e.created_by = creator.id
         WHERE e.id = ?",
        [$currentUser['id'], $eventId]
    );
    
    if (!$event) {
        jsonResponse(['error' => 'Event not found'], 404);
    }
    
    // Get attendee statistics
    $stats = $db->fetch(
        "SELECT 
            COUNT(CASE WHEN response = 'attend' THEN 1 END) as attending,
            COUNT(CASE WHEN response = 'maybe' THEN 1 END) as maybe,
            COUNT(CASE WHEN response = 'skip' THEN 1 END) as not_attending
         FROM event_responses
         WHERE event_id = ?",
        [$eventId]
    );
    
    // Get recent attendees
    $attendees = $db->fetchAll(
        "SELECT u.first_name, u.last_name, u.user_type, u.department, er.response_date
         FROM event_responses er
         JOIN users u ON er.user_id = u.id
         WHERE er.event_id = ? AND er.response = 'attend'
         ORDER BY er.response_date DESC
         LIMIT 20",
        [$eventId]
    );
    
    $event['stats'] = $stats;
    $event['attendees'] = $attendees;
    
    jsonResponse(['event' => $event]);
}

function handleRSVP($db) {
    $currentUser = getCurrentUser();
    $input = json_decode(file_get_contents('php://input'), true);
    
    $eventId = $input['event_id'] ?? '';
    $response = $input['response'] ?? '';
    
    if (empty($eventId) || empty($response)) {
        jsonResponse(['error' => 'Event ID and response are required'], 400);
    }
    
    if (!in_array($response, ['attend', 'maybe', 'skip'])) {
        jsonResponse(['error' => 'Invalid response'], 400);
    }
    
    // Check if event exists and is not in the past
    $event = $db->fetch(
        "SELECT * FROM events WHERE id = ? AND event_date > NOW() AND status = 'upcoming'",
        [$eventId]
    );
    
    if (!$event) {
        jsonResponse(['error' => 'Event not found or has passed'], 404);
    }
    
    // Check if already responded (update if exists, insert if new)
    $existingResponse = $db->fetch(
        "SELECT id FROM event_responses WHERE event_id = ? AND user_id = ?",
        [$eventId, $currentUser['id']]
    );
    
    if ($existingResponse) {
        // Update existing response
        $db->query(
            "UPDATE event_responses SET response = ?, response_date = NOW() WHERE event_id = ? AND user_id = ?",
            [$response, $eventId, $currentUser['id']]
        );
    } else {
        // Insert new response
        $db->query(
            "INSERT INTO event_responses (event_id, user_id, response) VALUES (?, ?, ?)",
            [$eventId, $currentUser['id'], $response]
        );
    }
    
    jsonResponse(['success' => true, 'message' => 'RSVP updated successfully']);
}

function createEvent($db) {
    $currentUser = getCurrentUser();
    
    // Only alumni and admin can create events
    if (!in_array($currentUser['user_type'], ['alumni', 'admin'])) {
        jsonResponse(['error' => 'Permission denied'], 403);
    }
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    $required = ['title', 'description', 'event_type', 'event_date', 'location'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            jsonResponse(['error' => "Field $field is required"], 400);
        }
    }
    
    // Validate event type
    $validTypes = ['workshop', 'networking', 'career', 'seminar', 'social'];
    if (!in_array($input['event_type'], $validTypes)) {
        jsonResponse(['error' => 'Invalid event type'], 400);
    }
    
    // Insert event
    $db->query(
        "INSERT INTO events (title, description, event_type, event_date, end_date, location, max_participants, created_by) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
        [
            $input['title'],
            $input['description'],
            $input['event_type'],
            $input['event_date'],
            $input['end_date'] ?? null,
            $input['location'],
            $input['max_participants'] ?? null,
            $currentUser['id']
        ]
    );
    
    $eventId = $db->lastInsertId();
    
    jsonResponse(['success' => true, 'event_id' => $eventId, 'message' => 'Event created successfully']);
}
?>