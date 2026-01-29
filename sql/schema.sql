CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    is_verified TINYINT(1) NOT NULL DEFAULT 0,
    verification_code_hash VARCHAR(255) DEFAULT NULL,
    verification_expires DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE games (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    player_x INT UNSIGNED NOT NULL,
    player_o INT UNSIGNED DEFAULT NULL,
    status ENUM('waiting', 'running', 'finished') NOT NULL DEFAULT 'waiting',
    winner INT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL,
    finished_at DATETIME DEFAULT NULL,
    CONSTRAINT fk_games_player_x FOREIGN KEY (player_x) REFERENCES users (id) ON DELETE CASCADE,
    CONSTRAINT fk_games_player_o FOREIGN KEY (player_o) REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT fk_games_winner FOREIGN KEY (winner) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE moves (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    game_id INT UNSIGNED NOT NULL,
    player_id INT UNSIGNED NOT NULL,
    position TINYINT UNSIGNED NOT NULL,
    move_number TINYINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL,
    CONSTRAINT fk_moves_game FOREIGN KEY (game_id) REFERENCES games (id) ON DELETE CASCADE,
    CONSTRAINT fk_moves_player FOREIGN KEY (player_id) REFERENCES users (id) ON DELETE CASCADE,
    UNIQUE KEY unique_move_position (game_id, position),
    UNIQUE KEY unique_move_number (game_id, move_number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
