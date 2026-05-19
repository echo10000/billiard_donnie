DROP DATABASE IF EXISTS billiard_tms;
CREATE DATABASE billiard_tms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE billiard_tms;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','director','scorekeeper','player') NOT NULL DEFAULT 'player',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role (role)
) ENGINE=InnoDB;

CREATE TABLE tournaments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  start_date DATE DEFAULT NULL,
  end_date DATE DEFAULT NULL,
  venue VARCHAR(160) DEFAULT NULL,
  status ENUM('draft','active','completed') NOT NULL DEFAULT 'draft',
  format ENUM('single_elim','double_elim','round_robin') NOT NULL DEFAULT 'single_elim',
  max_players SMALLINT UNSIGNED NOT NULL DEFAULT 16,
  created_by INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (id),
  KEY idx_tournaments_status (status),
  KEY idx_tournaments_format (format),
  KEY idx_tournaments_created_by (created_by),
  CONSTRAINT fk_tournaments_created_by FOREIGN KEY (created_by) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE players (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  tournament_id INT UNSIGNED NOT NULL,
  fargo_rating INT DEFAULT NULL,
  handicap TINYINT NOT NULL DEFAULT 0,
  checked_in BOOLEAN NOT NULL DEFAULT 0,
  registered_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_players_tournament_user (tournament_id, user_id),
  KEY idx_players_user_id (user_id),
  KEY idx_players_tournament_rating (tournament_id, fargo_rating),
  KEY idx_players_checked_in (tournament_id, checked_in),
  CONSTRAINT fk_players_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_players_tournament FOREIGN KEY (tournament_id) REFERENCES tournaments (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE matches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tournament_id INT UNSIGNED NOT NULL,
  player1_id INT UNSIGNED DEFAULT NULL,
  player2_id INT UNSIGNED DEFAULT NULL,
  winner_id INT UNSIGNED DEFAULT NULL,
  table_number SMALLINT UNSIGNED DEFAULT NULL,
  scheduled_time DATETIME DEFAULT NULL,
  status ENUM('pending','active','completed') NOT NULL DEFAULT 'pending',
  race_to TINYINT UNSIGNED NOT NULL DEFAULT 5,
  PRIMARY KEY (id),
  KEY idx_matches_tournament_id (tournament_id),
  KEY idx_matches_player1_id (player1_id),
  KEY idx_matches_player2_id (player2_id),
  KEY idx_matches_winner_id (winner_id),
  KEY idx_matches_schedule (scheduled_time),
  KEY idx_matches_status (status),
  KEY idx_matches_table_number (table_number),
  CONSTRAINT fk_matches_tournament FOREIGN KEY (tournament_id) REFERENCES tournaments (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_matches_player1 FOREIGN KEY (player1_id) REFERENCES players (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_matches_player2 FOREIGN KEY (player2_id) REFERENCES players (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_matches_winner FOREIGN KEY (winner_id) REFERENCES players (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE racks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  match_id INT UNSIGNED NOT NULL,
  rack_number SMALLINT UNSIGNED NOT NULL,
  winner_id INT UNSIGNED DEFAULT NULL,
  player1_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  player2_score SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  fouls_p1 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  fouls_p2 SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_racks_match_rack (match_id, rack_number),
  KEY idx_racks_winner_id (winner_id),
  CONSTRAINT fk_racks_match FOREIGN KEY (match_id) REFERENCES matches (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_racks_winner FOREIGN KEY (winner_id) REFERENCES players (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE brackets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tournament_id INT UNSIGNED NOT NULL,
  round_number TINYINT UNSIGNED NOT NULL,
  match_id INT UNSIGNED NOT NULL,
  next_match_id INT UNSIGNED DEFAULT NULL,
  bracket_side ENUM('winners','losers') NOT NULL DEFAULT 'winners',
  position SMALLINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_brackets_match (match_id),
  KEY idx_brackets_tournament_round (tournament_id, bracket_side, round_number, position),
  KEY idx_brackets_next_match_id (next_match_id),
  CONSTRAINT fk_brackets_tournament FOREIGN KEY (tournament_id) REFERENCES tournaments (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_brackets_match FOREIGN KEY (match_id) REFERENCES matches (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_brackets_next_match FOREIGN KEY (next_match_id) REFERENCES matches (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED DEFAULT NULL,
  action VARCHAR(255) NOT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_user_id (user_id),
  KEY idx_logs_created_at (created_at),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE feedback (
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

INSERT INTO users (id, name, email, password_hash, role) VALUES
  (1, 'Admin One', 'admin@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'admin'),
  (2, 'Admin Two', 'admin2@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'admin'),
  (3, 'Director One', 'director1@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'director'),
  (4, 'Director Two', 'director2@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'director'),
  (5, 'Director Three', 'director3@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'director'),
  (14, 'Scorekeeper One', 'scorekeeper@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'scorekeeper'),
  (6, 'Player One', 'player1@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (7, 'Player Two', 'player2@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (8, 'Player Three', 'player3@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (9, 'Player Four', 'player4@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (10, 'Player Five', 'player5@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (11, 'Player Six', 'player6@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (12, 'Player Seven', 'player7@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player'),
  (13, 'Player Eight', 'player8@billiard.com', '$2y$10$EJYfNwCNeuqAATOCJQS6xektmI8lUSdGhcv42HCIckxbaw4XsjTbe', 'player');

INSERT INTO tournaments (id, name, start_date, end_date, venue, status, format, max_players, created_by) VALUES
  (1, 'Club Championship 2025', '2025-08-16', '2025-08-16', 'Local Billiards Club', 'active', 'single_elim', 8, 3);

INSERT INTO players (id, user_id, tournament_id, fargo_rating, handicap, checked_in, registered_at) VALUES
  (1, 6, 1, 682, 0, 1, '2025-08-16 11:05:00'),
  (2, 13, 1, 503, 4, 1, '2025-08-16 11:12:00'),
  (3, 7, 1, 641, 1, 1, '2025-08-16 11:07:00'),
  (4, 12, 1, 526, 3, 1, '2025-08-16 11:21:00'),
  (5, 8, 1, 619, 2, 1, '2025-08-16 11:10:00'),
  (6, 11, 1, 548, 3, 0, '2025-08-16 11:28:00'),
  (7, 9, 1, 594, 2, 1, '2025-08-16 11:18:00'),
  (8, 10, 1, 571, 2, 0, '2025-08-16 11:25:00');

INSERT INTO matches (id, tournament_id, player1_id, player2_id, winner_id, table_number, scheduled_time, status, race_to) VALUES
  (1, 1, 1, 2, NULL, 1, '2025-08-16 12:00:00', 'pending', 5),
  (2, 1, 3, 4, NULL, 2, '2025-08-16 12:00:00', 'pending', 5),
  (3, 1, 5, 6, NULL, 3, '2025-08-16 12:00:00', 'pending', 5),
  (4, 1, 7, 8, NULL, 4, '2025-08-16 12:00:00', 'pending', 5),
  (5, 1, NULL, NULL, NULL, NULL, '2025-08-16 14:00:00', 'pending', 5),
  (6, 1, NULL, NULL, NULL, NULL, '2025-08-16 14:00:00', 'pending', 5),
  (7, 1, NULL, NULL, NULL, NULL, '2025-08-16 16:00:00', 'pending', 7);

INSERT INTO brackets (id, tournament_id, round_number, match_id, next_match_id, bracket_side, position) VALUES
  (1, 1, 1, 1, 5, 'winners', 1),
  (2, 1, 1, 2, 5, 'winners', 2),
  (3, 1, 1, 3, 6, 'winners', 3),
  (4, 1, 1, 4, 6, 'winners', 4),
  (5, 1, 2, 5, 7, 'winners', 1),
  (6, 1, 2, 6, 7, 'winners', 2),
  (7, 1, 3, 7, NULL, 'winners', 1);

INSERT INTO logs (user_id, action, ip_address) VALUES
  (3, 'Installed sample data for Club Championship 2025', 'local');
