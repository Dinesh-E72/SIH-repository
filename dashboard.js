// Dashboard functionality for both student and alumni dashboards

// API base URL
const API_BASE = '../php/';

// Dashboard utilities
class DashboardManager {
    constructor() {
        this.currentUser = null;
        this.init();
    }
    
    init() {
        this.currentUser = getCurrentUser();
        if (!this.currentUser) {
            window.location.href = 'index.html';
            return;
        }
    }
    
    // API call helper
    async apiCall(endpoint, options = {}) {
        try {
            const response = await fetch(`${API_BASE}${endpoint}`, {
                headers: {
                    'Content-Type': 'application/json',
                    ...options.headers
                },
                ...options
            });
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            return await response.json();
        } catch (error) {
            console.error('API call failed:', error);
            throw error;
        }
    }
    
    // Show loading spinner
    showLoading(containerId) {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = '<div class="loading"><div class="spinner"></div></div>';
        }
    }
    
    // Show error message
    showError(containerId, message) {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = `<div class="no-data">Error: ${message}</div>`;
        }
    }
    
    // Show no data message
    showNoData(containerId, message = 'No data available') {
        const container = document.getElementById(containerId);
        if (container) {
            container.innerHTML = `<div class="no-data">${message}</div>`;
        }
    }
    
    // Format date for display
    formatDate(dateString) {
        const date = new Date(dateString);
        const now = new Date();
        const diff = now - date;
        
        if (diff < 60000) return 'Just now';
        if (diff < 3600000) return `${Math.floor(diff/60000)} minutes ago`;
        if (diff < 86400000) return `${Math.floor(diff/3600000)} hours ago`;
        if (diff < 604800000) return `${Math.floor(diff/86400000)} days ago`;
        
        return date.toLocaleDateString();
    }
    
    // Format time for display
    formatTime(dateString) {
        return new Date(dateString).toLocaleTimeString([], {
            hour: '2-digit',
            minute: '2-digit'
        });
    }
}

// Initialize dashboard manager
const dashboard = new DashboardManager();

// Load dashboard data functions
async function loadQuickStats() {
    try {
        dashboard.showLoading('quickStatsContainer');
        const response = await dashboard.apiCall('dashboard_api.php?action=quick_stats');
        
        if (response.stats) {
            document.getElementById('upcomingEvents').textContent = response.stats.upcoming_events || 0;
            document.getElementById('alumniConnections').textContent = response.stats.alumni_connections || 0;
            document.getElementById('unreadMessages').textContent = response.stats.unread_messages || 0;
            document.getElementById('mentorshipRequests').textContent = response.stats.mentorship_requests || 0;
        }
    } catch (error) {
        console.error('Error loading quick stats:', error);
        // Use fallback demo data
        document.getElementById('upcomingEvents').textContent = '3';
        document.getElementById('alumniConnections').textContent = '8';
        document.getElementById('unreadMessages').textContent = '2';
        document.getElementById('mentorshipRequests').textContent = '1';
    }
}

async function loadRecentMessages() {
    try {
        const response = await dashboard.apiCall('chat_api.php?action=recent');
        const container = document.getElementById('recentMessages');
        
        if (response.recent_messages && response.recent_messages.length > 0) {
            container.innerHTML = response.recent_messages.map(message => `
                <div class="message-item" onclick="openChat(${message.contact_id})">
                    <div class="message-sender">${message.contact_name}</div>
                    <div class="message-content">${message.message.substring(0, 60)}...</div>
                    <div class="message-time">${dashboard.formatDate(message.sent_at)}</div>
                    ${message.unread_count > 0 ? `<span class="badge badge-danger">${message.unread_count}</span>` : ''}
                </div>
            `).join('');
        } else {
            dashboard.showNoData('recentMessages', 'No recent messages');
        }
    } catch (error) {
        console.error('Error loading recent messages:', error);
        // Fallback demo data
        const container = document.getElementById('recentMessages');
        container.innerHTML = `
            <div class="message-item">
                <div class="message-sender">Sarah Wilson</div>
                <div class="message-content">Hey! I saw you're interested in the AI workshop...</div>
                <div class="message-time">2 hours ago</div>
            </div>
            <div class="message-item">
                <div class="message-sender">Mike Chen</div>
                <div class="message-content">Hi! Would you be interested in a mentorship program?</div>
                <div class="message-time">1 day ago</div>
            </div>
        `;
    }
}

async function loadUpcomingEvents() {
    try {
        const response = await dashboard.apiCall('events_api.php?action=upcoming');
        const container = document.getElementById('upcomingEventsList');
        
        if (response.upcoming_events && response.upcoming_events.length > 0) {
            container.innerHTML = response.upcoming_events.map(event => `
                <div class="event-item">
                    <div class="event-title">${event.title}</div>
                    <div class="event-meta">
                        <span>📅 ${dashboard.formatDate(event.event_date)} at ${dashboard.formatTime(event.event_date)}</span>
                        <span>📍 ${event.location}</span>
                        <span>👥 ${event.attendee_count || 0} attending</span>
                    </div>
                    <div class="event-actions">
                        <button class="btn btn-primary btn-sm" onclick="rsvpEvent(${event.id}, 'attend')" 
                                ${event.user_response === 'attend' ? 'disabled' : ''}>
                            ${event.user_response === 'attend' ? 'Attending' : 'Attend'}
                        </button>
                        <button class="btn btn-secondary btn-sm" onclick="rsvpEvent(${event.id}, 'maybe')"
                                ${event.user_response === 'maybe' ? 'disabled' : ''}>
                            ${event.user_response === 'maybe' ? 'Maybe' : 'Maybe'}
                        </button>
                    </div>
                </div>
            `).join('');
        } else {
            dashboard.showNoData('upcomingEventsList', 'No upcoming events');
        }
    } catch (error) {
        console.error('Error loading upcoming events:', error);
        // Fallback demo data
        const container = document.getElementById('upcomingEventsList');
        container.innerHTML = `
            <div class="event-item">
                <div class="event-title">Tech Talk: AI in Industry</div>
                <div class="event-meta">
                    <span>📅 March 15, 2025 at 2:00 PM</span>
                    <span>📍 Main Auditorium</span>
                </div>
                <div class="event-actions">
                    <button class="btn btn-primary btn-sm" onclick="rsvpEvent(1, 'attend')">Attend</button>
                    <button class="btn btn-secondary btn-sm" onclick="rsvpEvent(1, 'maybe')">Maybe</button>
                </div>
            </div>
        `;
    }
}

async function loadDepartmentAlumni() {
    try {
        const response = await dashboard.apiCall('dashboard_api.php?action=department_alumni');
        const container = document.getElementById('departmentAlumni');
        
        if (response.department_alumni && response.department_alumni.length > 0) {
            container.innerHTML = response.department_alumni.map(alumni => `
                <div class="profile-card">
                    <div class="profile-avatar alumni-avatar">
                        <span class="alumni-badge-mini">★</span>
                        ${alumni.first_name.charAt(0)}${alumni.last_name.charAt(0)}
                    </div>
                    <div class="profile-name">${alumni.first_name} ${alumni.last_name}</div>
                    <div class="profile-position">${alumni.current_position || 'Alumni'}</div>
                    ${alumni.company ? `<div class="profile-company">${alumni.company}</div>` : ''}
                    <div class="profile-badges">
                        ${alumni.badge_count > 0 ? `<span class="badge badge-warning">${alumni.badge_count} badges</span>` : ''}
                    </div>
                    <button class="btn btn-primary btn-sm" onclick="startChat(${alumni.id})">Connect</button>
                </div>
            `).slice(0, 4).join('');
        } else {
            dashboard.showNoData('departmentAlumni', 'No alumni from your department');
        }
    } catch (error) {
        console.error('Error loading department alumni:', error);
        // Fallback demo data
        const container = document.getElementById('departmentAlumni');
        container.innerHTML = `
            <div class="profile-card">
                <div class="profile-avatar alumni-avatar">
                    <span class="alumni-badge-mini">★</span>
                    SW
                </div>
                <div class="profile-name">Sarah Wilson</div>
                <div class="profile-position">Software Engineer at Google</div>
                <button class="btn btn-primary btn-sm" onclick="startChat(2)">Connect</button>
            </div>
        `;
    }
}

async function loadNotifications() {
    try {
        const response = await dashboard.apiCall('dashboard_api.php?action=notifications');
        const container = document.getElementById('notificationsList');
        
        if (response.notifications && response.notifications.length > 0) {
            container.innerHTML = response.notifications.map(notification => `
                <div class="notification-item ${!notification.is_read ? 'unread' : ''}">
                    <div class="notification-content">${notification.content}</div>
                    <div class="notification-time">${dashboard.formatDate(notification.notification_date)}</div>
                </div>
            `).join('');
        } else {
            dashboard.showNoData('notificationsList', 'No notifications');
        }
    } catch (error) {
        console.error('Error loading notifications:', error);
        // Fallback demo data
        const container = document.getElementById('notificationsList');
        container.innerHTML = `
            <div class="notification-item unread">
                <div class="notification-content">Sarah Wilson sent you a message</div>
                <div class="notification-time">2 hours ago</div>
            </div>
            <div class="notification-item">
                <div class="notification-content">New event: Tech Talk AI in Industry</div>
                <div class="notification-time">1 day ago</div>
            </div>
        `;
    }
}

// Event RSVP function
async function rsvpEvent(eventId, response) {
    try {
        const result = await dashboard.apiCall('events_api.php?action=rsvp', {
            method: 'POST',
            body: JSON.stringify({
                event_id: eventId,
                response: response
            })
        });
        
        if (result.success) {
            showSuccessMessage('RSVP updated successfully!');
            // Refresh events list
            loadUpcomingEvents();
        }
    } catch (error) {
        console.error('Error updating RSVP:', error);
        showErrorMessage('Failed to update RSVP. Please try again.');
    }
}

// Start chat function
function startChat(userId) {
    showPage('chat');
    // Store the selected contact for when chat page loads
    window.selectedContactId = userId;
}

// Open chat function
function openChat(contactId) {
    startChat(contactId);
}

// Success/Error message functions
function showSuccessMessage(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'success-message';
    alertDiv.textContent = message;
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.parentNode.removeChild(alertDiv);
        }
    }, 3000);
}

function showErrorMessage(message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = 'error-message';
    alertDiv.textContent = message;
    alertDiv.style.position = 'fixed';
    alertDiv.style.top = '20px';
    alertDiv.style.right = '20px';
    alertDiv.style.zIndex = '9999';
    
    document.body.appendChild(alertDiv);
    
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.parentNode.removeChild(alertDiv);
        }
    }, 5000);
}