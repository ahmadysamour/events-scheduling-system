CREATE DATABASE IF NOT EXISTS events_scheduling CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE events_scheduling;
CREATE TABLE IF NOT EXISTS events (
 id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL,
 event_date DATE NOT NULL, event_time TIME NOT NULL, location VARCHAR(255) NOT NULL,
 capacity INT NOT NULL, available_seats INT NOT NULL,
 status ENUM('Active','Canceled') NOT NULL DEFAULT 'Active',
 CONSTRAINT chk_capacity CHECK (capacity > 0),
 CONSTRAINT chk_available_seats CHECK (available_seats >= 0 AND available_seats <= capacity),
 INDEX idx_upcoming (status,event_date,event_time)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS registrations (
 id INT AUTO_INCREMENT PRIMARY KEY, event_id INT NOT NULL,
 participant_name VARCHAR(150) NOT NULL, email VARCHAR(254) NOT NULL,
 registered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_registration_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE RESTRICT,
 CONSTRAINT uq_event_email UNIQUE (event_id,email)
) ENGINE=InnoDB;
