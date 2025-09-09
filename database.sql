-- Create Database
CREATE DATABASE IF NOT EXISTS alumni_system;
USE alumni_system;

-- Users Table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_type ENUM('student', 'alumni', 'admin') NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    department ENUM('cse', 'it', 'mechanical', 'eee', 'ece', 'csd', 'civil', 'chemical') NOT NULL,
    batch_year INT,
    graduation_year INT,
    current_position VARCHAR(100),
    company VARCHAR(100),
    location VARCHAR(100),
    bio TEXT,
    profile_image VARCHAR(255),
    phone VARCHAR(20),
    linkedin_url VARCHAR(255),
    github_url VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    last_login TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Alumni Badges Table
CREATE TABLE alumni_badges (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    badge_type ENUM('gold', 'silver', 'bronze', 'mentor', 'speaker', 'donor', 'volunteer') NOT NULL,
    badge_name VARCHAR(50) NOT NULL,
    description TEXT,
    earned_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Events Table
CREATE TABLE events (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    event_type ENUM('workshop', 'networking', 'career', 'seminar', 'social') NOT NULL,
    event_date DATETIME NOT NULL,
    end_date DATETIME,
    location VARCHAR(200),
    max_participants INT,
    created_by INT,
    status ENUM('upcoming', 'ongoing', 'completed', 'cancelled') DEFAULT 'upcoming',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Event Responses Table
CREATE TABLE event_responses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT,
    user_id INT,
    response ENUM('attend', 'maybe', 'skip') NOT NULL,
    response_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_response (event_id, user_id)
);

-- Messages Table
CREATE TABLE messages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    sender_id INT NOT NULL,
    receiver_id INT NOT NULL,
    message TEXT NOT NULL,
    message_type ENUM('text', 'image', 'file') DEFAULT 'text',
    is_read BOOLEAN DEFAULT FALSE,
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Chat Rooms Table (for group conversations)
CREATE TABLE chat_rooms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_name VARCHAR(100) NOT NULL,
    room_type ENUM('department', 'batch', 'event', 'general') DEFAULT 'general',
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Chat Participants Table
CREATE TABLE chat_participants (
    id INT PRIMARY KEY AUTO_INCREMENT,
    room_id INT,
    user_id INT,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    role ENUM('admin', 'member') DEFAULT 'member',
    FOREIGN KEY (room_id) REFERENCES chat_rooms(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_participant (room_id, user_id)
);

-- Invitations Table
CREATE TABLE invitations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    event_id INT,
    inviter_id INT,
    invitee_id INT,
    invitation_type ENUM('event', 'mentorship', 'job', 'collaboration') NOT NULL,
    title VARCHAR(200) NOT NULL,
    message TEXT,
    status ENUM('pending', 'accepted', 'declined') DEFAULT 'pending',
    sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    responded_at TIMESTAMP NULL,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (inviter_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (invitee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Mentorship Relationships Table
CREATE TABLE mentorships (
    id INT PRIMARY KEY AUTO_INCREMENT,
    mentor_id INT,
    mentee_id INT,
    status ENUM('active', 'completed', 'paused') DEFAULT 'active',
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ended_at TIMESTAMP NULL,
    FOREIGN KEY (mentor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (mentee_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert Sample Data
INSERT INTO users (user_id, password, user_type, email, first_name, last_name, department, batch_year, graduation_year, current_position, company, bio) VALUES
('student123', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'student', 'john.student@college.edu', 'John', 'Student', 'cse', 2022, NULL, 'Student', 'College', 'Computer Science student passionate about AI and web development.'),
('alumni456', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'alumni', 'sarah.wilson@gmail.com', 'Sarah', 'Wilson', 'cse', 2017, 2020, 'Software Engineer', 'Google', 'Passionate about AI and machine learning. Love mentoring students.'),
('alumni789', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'alumni', 'mike.chen@outlook.com', 'Mike', 'Chen', 'it', 2016, 2019, 'Senior Developer', 'Microsoft', 'Full-stack developer with expertise in cloud technologies.'),
('admin001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'admin@college.edu', 'Admin', 'User', 'cse', 2015, 2018, 'System Administrator', 'College', 'System administrator for alumni portal.');

-- Insert Alumni Badges
INSERT INTO alumni_badges (user_id, badge_type, badge_name, description) VALUES
(2, 'gold', 'Top Contributor', 'Outstanding contributions to the alumni community'),
(2, 'mentor', 'Master Mentor', 'Successfully mentored 10+ students'),
(3, 'silver', 'Active Member', 'Regular participation in events and activities'),
(3, 'speaker', 'Guest Speaker', 'Delivered talks at college events');

-- Insert Sample Events
INSERT INTO events (title, description, event_type, event_date, end_date, location, max_participants, created_by, status) VALUES
('Tech Talk: AI in Industry', 'Join industry experts as they discuss the latest trends in AI and machine learning. Presented by alumni from Google and Microsoft.', 'workshop', '2025-03-15 14:00:00', '2025-03-15 16:00:00', 'Main Auditorium', 100, 4, 'upcoming'),
('Alumni Networking Mixer', 'Connect with alumni from all departments in a casual evening setting. Food, drinks, and great conversations guaranteed!', 'networking', '2025-03-22 18:00:00', '2025-03-22 21:00:00', 'Campus Cafeteria', 150, 4, 'upcoming'),
('Career Development Workshop', 'Resume building, interview skills, and job search strategies. Led by HR professionals and successful alumni.', 'career', '2025-03-30 10:00:00', '2025-03-30 13:00:00', 'Conference Room A', 50, 4, 'upcoming');

-- Insert Sample Messages
INSERT INTO messages (sender_id, receiver_id, message) VALUES
(2, 1, 'Hey! I saw you\'re interested in the AI workshop. I\'m one of the speakers!'),
(1, 2, 'That\'s awesome! I\'m really excited about it. What topics will you be covering?'),
(2, 1, 'I\'ll be talking about machine learning applications in the real world. Also happy to chat about career opportunities at Google!'),
(3, 1, 'Hi John! I noticed you\'re in IT. Would you be interested in a mentorship program?');

-- Create Indexes for Performance
CREATE INDEX idx_users_user_id ON users(user_id);
CREATE INDEX idx_users_department ON users(department);
CREATE INDEX idx_users_user_type ON users(user_type);
CREATE INDEX idx_messages_sender ON messages(sender_id);
CREATE INDEX idx_messages_receiver ON messages(receiver_id);
CREATE INDEX idx_events_date ON events(event_date);
CREATE INDEX idx_event_responses_event ON event_responses(event_id);