USE billiard_tms;

CREATE TABLE IF NOT EXISTS feedback (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  category ENUM('general','tournament','scoring','schedule','checkin','other') NOT NULL DEFAULT 'general',
  rating TINYINT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_feedback_user_id (user_id),
  KEY idx_feedback_created_at (created_at),
  CONSTRAINT fk_feedback_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO users (id, name, email, password_hash, role, created_at) VALUES
  (101, 'Sample Admin', 'sample.admin@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'admin', '2026-05-01 08:00:00'),
  (102, 'Lara Cuevas', 'lara.director@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'director', '2026-05-01 08:05:00'),
  (103, 'Marco Reyes', 'marco.director@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'director', '2026-05-01 08:10:00'),
  (104, 'Nina Alonzo', 'nina.scorekeeper@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'scorekeeper', '2026-05-01 08:15:00'),
  (105, 'Victor Lim', 'victor.scorekeeper@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'scorekeeper', '2026-05-01 08:20:00'),
  (111, 'Mia Santos', 'mia.santos@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:00:00'),
  (112, 'Noah Garcia', 'noah.garcia@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:02:00'),
  (113, 'Sofia Cruz', 'sofia.cruz@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:04:00'),
  (114, 'Ethan Ramos', 'ethan.ramos@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:06:00'),
  (115, 'Isabel Torres', 'isabel.torres@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:08:00'),
  (116, 'Andre Dizon', 'andre.dizon@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:10:00'),
  (117, 'Camille Navarro', 'camille.navarro@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:12:00'),
  (118, 'Diego Mendoza', 'diego.mendoza@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:14:00'),
  (119, 'Jasmine Uy', 'jasmine.uy@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:16:00'),
  (120, 'Rafael Sy', 'rafael.sy@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:18:00'),
  (121, 'Leah Tan', 'leah.tan@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:20:00'),
  (122, 'Paolo Villanueva', 'paolo.villanueva@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player', '2026-05-01 09:22:00')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  password_hash = VALUES(password_hash),
  role = VALUES(role);

INSERT INTO tournaments (id, name, start_date, end_date, venue, status, format, max_players, created_by) VALUES
  (101, 'Metro 9-Ball Invitational 2026', '2026-05-23', '2026-05-23', 'Emerald Rack Billiards Hall', 'active', 'single_elim', 16, 102),
  (102, 'Manila Rotation League Night', '2026-05-24', '2026-05-24', 'Cue House Manila', 'active', 'round_robin', 12, 103),
  (103, 'Green Felt Masters 2026', '2026-04-12', '2026-04-13', 'Break Point Sports Bar', 'completed', 'double_elim', 16, 102),
  (104, 'Weekend Amateur Cup', '2026-06-06', '2026-06-06', 'Northside Pool Club', 'draft', 'single_elim', 8, 103)
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  start_date = VALUES(start_date),
  end_date = VALUES(end_date),
  venue = VALUES(venue),
  status = VALUES(status),
  format = VALUES(format),
  max_players = VALUES(max_players),
  created_by = VALUES(created_by);

INSERT INTO players (id, user_id, tournament_id, fargo_rating, handicap, checked_in, registered_at) VALUES
  (101, 111, 101, 691, 0, 1, '2026-05-23 09:05:00'),
  (102, 112, 101, 652, 1, 1, '2026-05-23 09:07:00'),
  (103, 113, 101, 634, 1, 1, '2026-05-23 09:09:00'),
  (104, 114, 101, 611, 2, 1, '2026-05-23 09:11:00'),
  (105, 115, 101, 588, 2, 1, '2026-05-23 09:13:00'),
  (106, 116, 101, 571, 3, 0, '2026-05-23 09:15:00'),
  (107, 117, 101, 548, 3, 1, '2026-05-23 09:17:00'),
  (108, 118, 101, 522, 4, 0, '2026-05-23 09:19:00'),
  (109, 119, 102, 640, 1, 1, '2026-05-24 17:05:00'),
  (110, 120, 102, 603, 2, 1, '2026-05-24 17:08:00'),
  (111, 121, 102, 578, 3, 1, '2026-05-24 17:10:00'),
  (112, 122, 102, 552, 3, 0, '2026-05-24 17:12:00'),
  (113, 111, 103, 688, 0, 1, '2026-04-12 08:30:00'),
  (114, 112, 103, 650, 1, 1, '2026-04-12 08:33:00'),
  (115, 113, 103, 631, 1, 1, '2026-04-12 08:36:00'),
  (116, 114, 103, 612, 2, 1, '2026-04-12 08:39:00'),
  (117, 115, 104, 590, 2, 0, '2026-05-18 10:00:00'),
  (118, 116, 104, 570, 3, 0, '2026-05-18 10:05:00')
ON DUPLICATE KEY UPDATE
  fargo_rating = VALUES(fargo_rating),
  handicap = VALUES(handicap),
  checked_in = VALUES(checked_in),
  registered_at = VALUES(registered_at);

INSERT INTO matches (id, tournament_id, player1_id, player2_id, winner_id, table_number, scheduled_time, status, race_to) VALUES
  (101, 101, 101, 108, NULL, 1, '2026-05-23 10:00:00', 'active', 5),
  (102, 101, 104, 105, NULL, 2, '2026-05-23 10:00:00', 'pending', 5),
  (103, 101, 102, 107, NULL, 3, '2026-05-23 10:45:00', 'pending', 5),
  (104, 101, 103, 106, NULL, 4, '2026-05-23 10:45:00', 'pending', 5),
  (105, 101, NULL, NULL, NULL, 1, '2026-05-23 12:00:00', 'pending', 5),
  (106, 101, NULL, NULL, NULL, 2, '2026-05-23 12:00:00', 'pending', 5),
  (107, 101, NULL, NULL, NULL, 1, '2026-05-23 14:00:00', 'pending', 7),
  (108, 102, 109, 110, NULL, 5, '2026-05-24 18:00:00', 'pending', 4),
  (109, 102, 111, 112, NULL, 6, '2026-05-24 18:00:00', 'pending', 4),
  (110, 102, 109, 111, NULL, 5, '2026-05-24 19:00:00', 'pending', 4),
  (111, 102, 110, 112, NULL, 6, '2026-05-24 19:00:00', 'pending', 4),
  (112, 102, 109, 112, NULL, 5, '2026-05-24 20:00:00', 'pending', 4),
  (113, 102, 110, 111, NULL, 6, '2026-05-24 20:00:00', 'pending', 4),
  (114, 103, 113, 116, 113, 1, '2026-04-12 10:00:00', 'completed', 5),
  (115, 103, 114, 115, 115, 2, '2026-04-12 10:00:00', 'completed', 5),
  (116, 103, 113, 115, 113, 1, '2026-04-12 12:00:00', 'completed', 7)
ON DUPLICATE KEY UPDATE
  tournament_id = VALUES(tournament_id),
  player1_id = VALUES(player1_id),
  player2_id = VALUES(player2_id),
  winner_id = VALUES(winner_id),
  table_number = VALUES(table_number),
  scheduled_time = VALUES(scheduled_time),
  status = VALUES(status),
  race_to = VALUES(race_to);

INSERT INTO brackets (id, tournament_id, round_number, match_id, next_match_id, bracket_side, position) VALUES
  (101, 101, 1, 101, 105, 'winners', 1),
  (102, 101, 1, 102, 105, 'winners', 2),
  (103, 101, 1, 103, 106, 'winners', 3),
  (104, 101, 1, 104, 106, 'winners', 4),
  (105, 101, 2, 105, 107, 'winners', 1),
  (106, 101, 2, 106, 107, 'winners', 2),
  (107, 101, 3, 107, NULL, 'winners', 1),
  (108, 102, 1, 108, NULL, 'winners', 1),
  (109, 102, 1, 109, NULL, 'winners', 2),
  (110, 102, 1, 110, NULL, 'winners', 3),
  (111, 102, 1, 111, NULL, 'winners', 4),
  (112, 102, 1, 112, NULL, 'winners', 5),
  (113, 102, 1, 113, NULL, 'winners', 6),
  (114, 103, 1, 114, 116, 'winners', 1),
  (115, 103, 1, 115, 116, 'winners', 2),
  (116, 103, 2, 116, NULL, 'winners', 1)
ON DUPLICATE KEY UPDATE
  tournament_id = VALUES(tournament_id),
  round_number = VALUES(round_number),
  match_id = VALUES(match_id),
  next_match_id = VALUES(next_match_id),
  bracket_side = VALUES(bracket_side),
  position = VALUES(position);

INSERT INTO racks (id, match_id, rack_number, winner_id, player1_score, player2_score, fouls_p1, fouls_p2, created_at) VALUES
  (101, 101, 1, 101, 1, 0, 0, 1, '2026-05-23 10:07:00'),
  (102, 101, 2, 108, 1, 1, 1, 0, '2026-05-23 10:16:00'),
  (103, 101, 3, 101, 2, 1, 0, 0, '2026-05-23 10:24:00'),
  (104, 114, 1, 113, 1, 0, 0, 0, '2026-04-12 10:08:00'),
  (105, 114, 2, 116, 1, 1, 0, 1, '2026-04-12 10:17:00'),
  (106, 114, 3, 113, 2, 1, 0, 0, '2026-04-12 10:26:00'),
  (107, 114, 4, 113, 3, 1, 1, 0, '2026-04-12 10:35:00'),
  (108, 114, 5, 113, 4, 1, 0, 0, '2026-04-12 10:42:00'),
  (109, 114, 6, 113, 5, 1, 0, 0, '2026-04-12 10:49:00'),
  (110, 115, 1, 115, 0, 1, 0, 0, '2026-04-12 10:09:00'),
  (111, 115, 2, 114, 1, 1, 1, 0, '2026-04-12 10:18:00'),
  (112, 115, 3, 115, 1, 2, 0, 0, '2026-04-12 10:27:00'),
  (113, 115, 4, 115, 1, 3, 0, 0, '2026-04-12 10:36:00'),
  (114, 115, 5, 114, 2, 3, 0, 2, '2026-04-12 10:45:00'),
  (115, 115, 6, 115, 2, 4, 0, 0, '2026-04-12 10:53:00'),
  (116, 115, 7, 115, 2, 5, 0, 0, '2026-04-12 11:02:00'),
  (117, 116, 1, 113, 1, 0, 0, 0, '2026-04-12 12:10:00'),
  (118, 116, 2, 115, 1, 1, 0, 0, '2026-04-12 12:19:00'),
  (119, 116, 3, 113, 2, 1, 0, 1, '2026-04-12 12:28:00'),
  (120, 116, 4, 113, 3, 1, 0, 0, '2026-04-12 12:37:00'),
  (121, 116, 5, 115, 3, 2, 2, 0, '2026-04-12 12:46:00'),
  (122, 116, 6, 113, 4, 2, 0, 0, '2026-04-12 12:54:00'),
  (123, 116, 7, 113, 5, 2, 0, 0, '2026-04-12 13:03:00'),
  (124, 116, 8, 113, 6, 2, 0, 0, '2026-04-12 13:11:00'),
  (125, 116, 9, 113, 7, 2, 0, 0, '2026-04-12 13:19:00')
ON DUPLICATE KEY UPDATE
  winner_id = VALUES(winner_id),
  player1_score = VALUES(player1_score),
  player2_score = VALUES(player2_score),
  fouls_p1 = VALUES(fouls_p1),
  fouls_p2 = VALUES(fouls_p2),
  created_at = VALUES(created_at);

INSERT INTO feedback (id, user_id, category, rating, message, created_at) VALUES
  (101, 111, 'schedule', 5, 'The table assignments were easy to follow on mobile.', '2026-05-19 09:30:00'),
  (102, 104, 'scoring', 4, 'Live scoring is faster now. A larger winner confirmation would help during busy matches.', '2026-05-19 10:15:00'),
  (103, 102, 'tournament', 5, 'The dashboard gives a clean view of active events and registrations.', '2026-05-19 11:05:00'),
  (104, 116, 'checkin', 4, 'Check-in is simple. It would be useful to show the venue address beside the tournament.', '2026-05-19 11:40:00')
ON DUPLICATE KEY UPDATE
  category = VALUES(category),
  rating = VALUES(rating),
  message = VALUES(message),
  created_at = VALUES(created_at);

INSERT INTO logs (user_id, action, ip_address, created_at) VALUES
  (101, 'Loaded rich sample data for Billiard TMS', 'local', '2026-05-19 08:00:00'),
  (102, 'Opened Metro 9-Ball Invitational 2026', 'local', '2026-05-19 08:05:00'),
  (103, 'Prepared Manila Rotation League Night schedule', 'local', '2026-05-19 08:12:00'),
  (104, 'Started live scoring for match 101', 'local', '2026-05-19 10:00:00');
