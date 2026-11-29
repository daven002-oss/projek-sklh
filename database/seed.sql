-- ============================================================
-- VELA Art Space - starting content. Import AFTER schema.sql.
--
-- DEMO ACCOUNTS (change or delete these before the site goes public!):
--   admin@vela.test   password: Admin1234   (admin)
--   alya@vela.test    password: User1234    (normal user, has a few saved items so the profile page isn't empty)
--   Every artist below also has an account, e.g. makoto@vela.test, se4r@vela.test, venglish_viera@vela.test ...
--   (artist accounts: password Artist1234;  nadia@vela.test: password User1234)
-- ============================================================

USE vela_artspace;
SET NAMES utf8mb4;

-- Users
INSERT INTO users (id, username, email, password_hash, display_name, title, bio, location, is_admin) VALUES
(1, 'admin', 'admin@vela.test', '$2y$10$YtUzBmHv8doSMI6c.nSjN.SNDQtXLDxk4iXT.6ACuS19S9vpKz7s.', 'VELA Admin', 'Administrator', NULL, 'Jakarta, Indonesia', 1),
(2, 'alyaputri', 'alya@vela.test', '$2y$10$D..BSQ7fsMUjTP.3mvZ72OlX9Hip0.M0vsp914oxY6cthJOC8iW0O', 'Alya Putri', 'Art enthusiast', 'Finding inspiration in everyday colours, quiet landscapes, and the artists who see things a little differently.', 'Jakarta, Indonesia', 0),
(3, 'ralphedwards', 'ralph@vela.test', '$2y$10$D..BSQ7fsMUjTP.3mvZ72OlX9Hip0.M0vsp914oxY6cthJOC8iW0O', 'Ralph Edwards', 'Art enthusiast', NULL, NULL, 0);

-- Artists (the first four are the 'Top Artists')
INSERT INTO artists (id, name, joined_on, is_featured) VALUES
(1, 'Makoto', '2019-02-22', 1),
(2, 'Se4r', '2019-10-31', 1),
(3, 'G1ORia', '2022-12-06', 1),
(4, 'D0ria', '2018-01-04', 1),
(5, 'Slnae', '2024-01-01', 0),
(6, 'venglish viera', '2024-01-01', 0),
(7, 'maldini zidane', '2024-01-01', 0),
(8, 'Gattuso', '2024-01-01', 0),
(9, 'chandra', '2024-01-01', 0),
(10, 'Artist name', '2024-01-01', 0),
(11, 'ewwiieess', '2024-01-01', 0),
(12, 'jeomin1101', '2024-01-01', 0),
(13, 'thuglifebees', '2024-01-01', 0),
(14, 'frede', '2024-01-01', 0),
(15, 'wen chai fa', '2024-01-01', 0),
(16, 'martin', '2024-01-01', 0),
(17, 'erviana', '2024-01-01', 0),
(18, 'awang', '2024-01-01', 0),
(19, 'Aisha Rahman', '2024-01-01', 0),
(20, 'Kenji Tanaka', '2024-01-01', 0),
(21, 'Chloe Dublos', '2024-01-01', 0),
(22, 'David Chen', '2024-01-01', 0),
(23, 'Isabelia Rossi', '2024-01-01', 0),
(24, 'deross', '2024-01-01', 0);

-- Artist profiles for the three demo accounts above, and one more member (Nadia)
INSERT INTO artists (id, name, joined_on, is_featured) VALUES
(25, 'VELA Admin', '2024-01-01', 0),
(26, 'Alya Putri', '2024-01-01', 0),
(27, 'Ralph Edwards', '2024-01-01', 0),
(28, 'Nadia Putri', '2024-01-01', 0);
UPDATE users SET artist_id = 25 WHERE id = 1;
UPDATE users SET artist_id = 26 WHERE id = 2;
UPDATE users SET artist_id = 27 WHERE id = 3;

-- Every artist who has posted already has their own account (ids 4-27 = artists 1-24; same joined date)
INSERT INTO users (id, username, email, password_hash, display_name, title, artist_id, created_at) VALUES
(4, 'makoto', 'makoto@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Makoto', 'Artist', 1, '2019-02-22 09:00:00'),
(5, 'se4r', 'se4r@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Se4r', 'Artist', 2, '2019-10-31 09:00:00'),
(6, 'g1oria', 'g1oria@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'G1ORia', 'Artist', 3, '2022-12-06 09:00:00'),
(7, 'd0ria', 'd0ria@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'D0ria', 'Artist', 4, '2018-01-04 09:00:00'),
(8, 'slnae', 'slnae@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Slnae', 'Artist', 5, '2024-01-01 09:00:00'),
(9, 'venglish_viera', 'venglish_viera@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'venglish viera', 'Artist', 6, '2024-01-01 09:00:00'),
(10, 'maldini_zidane', 'maldini_zidane@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'maldini zidane', 'Artist', 7, '2024-01-01 09:00:00'),
(11, 'gattuso', 'gattuso@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Gattuso', 'Artist', 8, '2024-01-01 09:00:00'),
(12, 'chandra', 'chandra@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'chandra', 'Artist', 9, '2024-01-01 09:00:00'),
(13, 'artist_name', 'artist_name@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Artist name', 'Artist', 10, '2024-01-01 09:00:00'),
(14, 'ewwiieess', 'ewwiieess@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'ewwiieess', 'Artist', 11, '2024-01-01 09:00:00'),
(15, 'jeomin1101', 'jeomin1101@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'jeomin1101', 'Artist', 12, '2024-01-01 09:00:00'),
(16, 'thuglifebees', 'thuglifebees@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'thuglifebees', 'Artist', 13, '2024-01-01 09:00:00'),
(17, 'frede', 'frede@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'frede', 'Artist', 14, '2024-01-01 09:00:00'),
(18, 'wen_chai_fa', 'wen_chai_fa@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'wen chai fa', 'Artist', 15, '2024-01-01 09:00:00'),
(19, 'martin', 'martin@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'martin', 'Artist', 16, '2024-01-01 09:00:00'),
(20, 'erviana', 'erviana@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'erviana', 'Artist', 17, '2024-01-01 09:00:00'),
(21, 'awang', 'awang@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'awang', 'Artist', 18, '2024-01-01 09:00:00'),
(22, 'aisha_rahman', 'aisha_rahman@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Aisha Rahman', 'Artist', 19, '2024-01-01 09:00:00'),
(23, 'kenji_tanaka', 'kenji_tanaka@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Kenji Tanaka', 'Artist', 20, '2024-01-01 09:00:00'),
(24, 'chloe_dublos', 'chloe_dublos@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Chloe Dublos', 'Artist', 21, '2024-01-01 09:00:00'),
(25, 'david_chen', 'david_chen@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'David Chen', 'Artist', 22, '2024-01-01 09:00:00'),
(26, 'isabelia_rossi', 'isabelia_rossi@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'Isabelia Rossi', 'Artist', 23, '2024-01-01 09:00:00'),
(27, 'deross', 'deross@vela.test', '$2y$10$VZ8e4RG51fTEXIM.TS3kL.zitJPv2jCQ2/IMbcUGXfWYoGU6Hxaei', 'deross', 'Artist', 24, '2024-01-01 09:00:00');
INSERT INTO users (id, username, email, password_hash, display_name, title, artist_id) VALUES
(28, 'nadia_putri', 'nadia@vela.test', '$2y$10$D..BSQ7fsMUjTP.3mvZ72OlX9Hip0.M0vsp914oxY6cthJOC8iW0O', 'Nadia Putri', 'Art enthusiast', 28);

-- Artworks (placement 'home' = Home page Curated Selection, 'new' = New page)
INSERT INTO artworks (id, title, artist_id, placement, size, medium, year_text, location, price, description) VALUES
(1, 'floweR-mAN', 5, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(2, 'The phandom', 6, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(3, 'Vangush', 4, 'home', '1920 x 1080', 'Digital art', '1999 - 2009', 'Los Angeles', '$10,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(4, 'St mount', 7, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(5, 'Monolith', 8, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(6, 'Ephemeral', 9, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(7, 'Artwork Title', 10, 'home', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(8, 'Golden lake', 1, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(9, 'Messiah', 11, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(10, 'Cliffs', 12, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(11, 'Acacia', 13, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(12, 'Mount', 14, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(13, 'Green Hills', 15, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(14, 'Grey Hills', 16, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(15, 'Green Pasture', 17, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.'),
(16, 'Dusk Mountain', 18, 'new', '1920 x 1080', 'Digital art', '2024', 'Los Angeles', '$1,000 USD', 'Placeholder description for this artwork. Change this text in the database.');

-- Showcases (every showcase has an artist)
INSERT INTO showcases (id, title, artist_id, location, dates, description) VALUES
(1, 'The Red Hall', 19, 'Gallery location placeholder', 'Dates to be announced', 'A grand alpine panorama showcasing majestic, jagged mountain ridges catching the final blazing orange rays of a sunset. The deep, dark foreground of a dense evergreen forest wraps around the edges of a calm mountain lake, contrasting heavily with the fiery violet and gold clouds exploding across the sky.'),
(2, 'Perspective Shift', 20, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(3, 'The Golden Age', 21, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(4, 'Salon Style', 22, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(5, 'The Atrium', 23, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(6, 'The skyfall', 24, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(7, 'ghost Style', 22, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(8, 'The hallway', 23, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.'),
(9, 'Datrium', 23, 'Gallery location placeholder', 'Dates to be announced', 'Placeholder description for this showcase. Change this text in the database.');

-- Events
INSERT INTO events (id, location, title, description) VALUES
(1, 'New Zealand', 'Endless Pastures', 'A sweeping landscape seemingly endless rows of beautifully drawn and painted art.'),
(2, 'London', 'St. Mary River', 'A grand alpine panorama showcasing majestic, jagged mountain ridges mirrored in a calm river.'),
(3, 'City name', 'Event Title 3', 'Placeholder description for the third event. Change this text in the database.');

UPDATE events SET submitted_by = 1;      -- the gallery's own events are published by VELA Admin
INSERT INTO events (id, location, title, date_text, time_text, venue, description, status, submitted_by) VALUES
(4, 'Jakarta', 'Evening Sketch Walk', '12 December 2026', '16:00 - 18:00', 'Taman Menteng', 'A demo event waiting for the admin to review it: an easy group sketching walk for beginners.', 'in_review', 2);

-- Pictures: each file can be listed only once, on the whole site (pictures.path is UNIQUE)
INSERT INTO pictures (path, owner_type, owner_id) VALUES
('images/artists/artist-1.png', 'artist_thumb', 1),
('images/artists/artist-2.png', 'artist_thumb', 2),
('images/artists/artist-3.png', 'artist_thumb', 3),
('images/artists/artist-4.png', 'artist_thumb', 4),
('images/profiles/profile-1.png', 'artist_profile', 1),
('images/profiles/profile-2.png', 'artist_profile', 2),
('images/profiles/profile-3.png', 'artist_profile', 3),
('images/profiles/profile-4.png', 'artist_profile', 4),
('images/home/home-1.png', 'artwork', 1),
('images/home/home-2.png', 'artwork', 2),
('images/home/home-3.png', 'artwork', 3),
('images/home/home-4.png', 'artwork', 4),
('images/home/home-5.png', 'artwork', 5),
('images/home/home-6.png', 'artwork', 6),
('images/home/home-7.png', 'artwork', 7),
('images/new/new-1.png', 'artwork', 8),
('images/new/new-2.png', 'artwork', 9),
('images/new/new-3.png', 'artwork', 10),
('images/new/new-4.png', 'artwork', 11),
('images/new/new-5.png', 'artwork', 12),
('images/new/new-6.png', 'artwork', 13),
('images/new/new-7.png', 'artwork', 14),
('images/new/new-8.png', 'artwork', 15),
('images/new/new-9.png', 'artwork', 16),
('images/showcase/showcase-1.png', 'showcase', 1),
('images/showcase/showcase-2.png', 'showcase', 2),
('images/showcase/showcase-3.png', 'showcase', 3),
('images/showcase/showcase-4.png', 'showcase', 4),
('images/showcase/showcase-5.png', 'showcase', 5),
('images/showcase/showcase-6.png', 'showcase', 6),
('images/showcase/showcase-7.png', 'showcase', 7),
('images/showcase/showcase-8.png', 'showcase', 8),
('images/showcase/showcase-9.png', 'showcase', 9),
('images/events/event-1.png', 'event', 1),
('images/events/event-2.png', 'event', 2),
('images/events/event-3.png', 'event', 3);

-- Demo: what Alya already saved / follows / scheduled (matches the profile page design)
INSERT INTO artwork_likes (user_id, artwork_id) VALUES (2, 8), (2, 9), (2, 10);
INSERT INTO artist_follows (user_id, artist_id) VALUES (2, 1), (2, 2), (2, 3), (2, 4);
INSERT INTO event_schedules (user_id, event_id) VALUES (2, 1), (2, 2);

-- Demo comments on the first showcase
INSERT INTO comments (user_id, showcase_id, body, created_at) VALUES
(3, 1, 'In mauris porttitor tincidunt mauris massa sit lorem sed scelerisque. Fringilla pharetra vel massa enim sollicitudin cras. At pulvinar eget sociis adipiscing eget donec ultricies nibh tristique.', '2021-08-19 10:00:00'),
(3, 1, 'In mauris porttitor tincidunt mauris massa sit lorem sed scelerisque. Fringilla pharetra vel massa enim sollicitudin cras. At pulvinar eget sociis adipiscing eget donec ultricies nibh tristique.', '2021-08-19 11:00:00');

-- Demo submissions for the admin "Review Submissions" page (no picture yet - they show a grey box)
INSERT INTO artworks (id, title, artist_id, placement, size, medium, year_text, location, price, description, status) VALUES
(17, 'Sunrise Study', 6, 'new', '1920 x 1080', 'Digital art', '2026', 'Jakarta', '$500 USD', 'A demo submission waiting for the admin to review it.', 'in_review'),
(18, 'Quiet Pines', 7, 'new', '1920 x 1080', 'Digital art', '2026', 'Jakarta', '$500 USD', 'A demo draft: changes were requested by the admin.', 'draft');

UPDATE artworks SET submitted_by = 9  WHERE id = 17;   -- venglish viera
UPDATE artworks SET submitted_by = 10 WHERE id = 18;   -- maldini zidane

-- Demo private chats (admin <-> members, and Alya <-> Makoto about Golden lake)
INSERT INTO conversations (id, user_one, user_two) VALUES (1, 1, 28), (2, 1, 4), (3, 1, 9), (4, 1, 7), (5, 2, 4);
INSERT INTO chat_messages (conversation_id, sender_id, body, artwork_id, read_at, created_at) VALUES
(1, 28, 'Hi VELA, I came across Golden lake on your website. Is the artwork still on show? I would love to know more about it and how to arrange a gallery visit.', 8, NULL, NOW() - INTERVAL 2 HOUR),
(2, 4,  'Thank you for reviewing my profile.', NULL, NOW(), NOW() - INTERVAL 3 HOUR),
(3, 9,  'I have uploaded the artwork details.', 17, NOW(), NOW() - INTERVAL 1 DAY),
(4, 7,  'The updated image is now attached.', 3, NOW(), NOW() - INTERVAL 2 DAY),
(4, 1,  'Thank you, D0ria. We have updated the artwork page.', NULL, NOW(), NOW() - INTERVAL 47 HOUR),
(5, 2,  'Hi Makoto, is Golden lake still available?', 8, NOW(), NOW() - INTERVAL 5 HOUR),
(5, 4,  'Hi Alya! Yes it is. Send me your offer and we can talk about the details.', NULL, NULL, NOW() - INTERVAL 4 HOUR);

-- Demo reports for the admin "Reports" page (a spam comment, a fake-account claim being checked, a dismissed copyright claim)
INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details, status, admin_note, action_taken, handled_by, handled_at, created_at)
SELECT 2, 'comment', c.id, c.user_id, CONCAT(u.display_name, ': ', LEFT(c.body, 100)), 'spam', 'Looks like copy-pasted filler text.', 'open', '', '', NULL, NULL, NOW() - INTERVAL 2 HOUR
  FROM comments c JOIN users u ON u.id = c.user_id WHERE c.id = 1;
INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details, status, admin_note, action_taken, handled_by, handled_at, created_at)
SELECT 28, 'user', u.id, u.id, u.display_name, 'impersonation', 'This account uses the same name as another artist I follow.', 'reviewing', 'Checking with the user.', '', 1, NOW() - INTERVAL 1 HOUR, NOW() - INTERVAL 5 HOUR
  FROM users u WHERE u.id = 9;
INSERT INTO reports (reporter_id, target_type, target_id, target_user_id, target_label, reason, details, status, admin_note, action_taken, handled_by, handled_at, created_at)
SELECT 4, 'artwork', w.id, u.id, w.title, 'copyright', '', 'dismissed', 'Original work, confirmed with the artist.', 'Dismissed, no action needed', 1, NOW() - INTERVAL 1 DAY, NOW() - INTERVAL 2 DAY
  FROM artworks w JOIN users u ON u.artist_id = w.artist_id WHERE w.id = 3;
