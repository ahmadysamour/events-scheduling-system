-- Optional sample events (run once after schema.sql).
USE events_scheduling;
INSERT INTO events (title,event_date,event_time,location,capacity,available_seats) VALUES
('Web Development Workshop', CURRENT_DATE + INTERVAL 7 DAY,'10:00:00','IT Laboratory',50,50),
('UI/UX Design Seminar', CURRENT_DATE + INTERVAL 10 DAY,'11:00:00','Conference Hall',40,40),
('Introduction to Programming', CURRENT_DATE + INTERVAL 14 DAY,'09:00:00','Training Center',30,30);
