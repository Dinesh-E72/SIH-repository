<?php
require_once 'config.php';

$db = new Database();
requireAuth();

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'quick_stats') {
            getQuickStats($db);
        } elseif ($action === 'recent_activities') {
            getRecentActivities($db);
        } elseif ($action === 'department_alumni') {
            getDepartmentAlumni($db);
        } elseif ($action === 'notifications') {
            getNotifications($db);
        }
        break;
}

function getQuickStats($db) {
    $currentUser = getCurrentUser();
    
    $stats = [];
    
    // Upcoming events
    $upcomingEvents = $db->fetch(
        "SELECT COUNT(*) as count FROM events WHERE event_date > NOW() AND status = 'upcoming'"
    );
    $stats['upcoming_events'] = $upcomingEvents['count'];
    
    // Alumni connections (for students) or student connections (for alumni)
    if ($currentUser['user_type'] === 'student') {
        $connections = $db->fetch(
            "SELECT COUNT(DISTINCT sender_id) as count FROM messages 
             WHERE receiver_id = ? 
             AND sender_id IN (SELECT id FROM users WHERE user_type = 'alumni')",
            [$currentUser['id']]
        );
    } else {
        $connections = $db->fetch(
            "SELECT COUNT(DISTINCT sender_id) as count FROM messages 
             WHERE receiver_id = ? 
             AND sender_id IN (SELECT id FROM users WHERE user_type = 'student')",
            [$currentUser['id']]
        );
    }
    $stats['alumni_connections'] = $connections['count'];
    
    // Unread messages
    $unreadMessages = $db->fetch(
        "SELECT COUNT(*) as count FROM messages WHERE receiver_id = ? AND is_read = FALSE",
        [$currentUser['id']]
    );
    $stats['unread_messages'] = $unreadMessages['count'];
    
    // Mentorship relationships
    if ($currentUser['user_type'] === 'alumni') {
        $mentorships = $db->fetch(
            "SELECT COUNT(*) as count FROM mentorships WHERE mentor_id = ? AND status = 'active'",
            [$currentUser['id']]
        );
    } else {
        $mentorships = $db->fetch(
            "SELECT COUNT(*) as count FROM mentorships WHERE mentee_id = ? AND status = 'active'",
            [$currentUser['id']]
        );
    }
    $stats['mentorship_requests'] = $mentorships['count'];
    
    jsonResponse(['stats' => $stats]);
}

function getRecentActivities($db) {
    $currentUser = getCurrentUser();
    
    $activities = [];
    
    // Recent messages
    $recentMessages = $db->fetchAll(
        "SELECT 'message' as type, m.sent_at as activity_date,
                CONCAT(sender.first_name, ' ', sender.last_name) as actor_name,
                'sent you a message' as activity_description
         FROM messages m
         JOIN users sender ON m.sender_id = sender.id
         WHERE m.receiver_id = ?
         ORDER BY m.sent_at DESC
         LIMIT 5",
        [$currentUser['id']]
    );
    
    // Recent event responses
    $recentEvents = $db->fetchAll(
        "SELECT 'event_rsvp' as type, er.response_date as activity_date,
                e.title as event_title,
                CONCAT('You ', er.response, 'ed to ') as activity_description
         FROM event_responses er
         JOIN events e ON er.event_id = e.id
         WHERE er.user_id = ?
         ORDER BY er.response_date DESC
         LIMIT 5",
        [$currentUser['id']]
    );
    
    // Combine and sort activities
    $activities = array_merge($recentMessages, $recentEvents);
    usort($activities, function($a, $b) {
        return strtotime($b['activity_date']) - strtotime($a['activity_date']);
    });
    
    jsonResponse(['activities' => array_slice($activities, 0, 10)]);
}

function getDepartmentAlumni($db) {
    $currentUser = getCurrentUser();
    
    $alumni = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.current_position, u.company, u.graduation_year,
                (SELECT COUNT(*) FROM alumni_badges ab WHERE ab.user_id = u.id) as badge_count
         FROM users u
         WHERE u.department = ? AND u.user_type = 'alumni' AND u.status = 'active'
         ORDER BY u.graduation_year DESC
         LIMIT 8",
        [$currentUser['department']]
    );
    
    jsonResponse(['department_alumni' => $alumni]);
}

function getNotifications($db) {
    $currentUser = getCurrentUser();
    
    $notifications = [];
    
    // New messages notifications
    $messageNotifications = $db->fetchAll(
        "SELECT 'message' as type, m.sent_at as notification_date,
                CONCAT(sender.first_name, ' ', sender.last_name, ' sent you a message') as content,
                FALSE as is_read
         FROM messages m
         JOIN users sender ON m.sender_id = sender.id
         WHERE m.receiver_id = ? AND m.is_read = FALSE
         ORDER BY m.sent_at DESC",
        [$currentUser['id']]
    );
    
    // Event invitations (if alumni)
    if ($currentUser['user_type'] === 'alumni') {
        $eventNotifications = $db->fetchAll(
            "SELECT 'event_invitation' as type, i.sent_at as notification_date,
                    i.title as content,
                    FALSE as is_read
             FROM invitations i
             WHERE i.invitee_id = ? AND i.status = 'pending'
             ORDER BY i.sent_at DESC",
            [$currentUser['id']]
        );
        
        $notifications = array_merge($messageNotifications, $eventNotifications);
    } else {
        $notifications = $messageNotifications;
    }
    
    // Sort by date
    usort($notifications, function($a, $b) {
        return strtotime($b['notification_date']) - strtotime($a['notification_date']);
    });
    
    jsonResponse(['notifications' => array_slice($notifications, 0, 20)]);
}
?>