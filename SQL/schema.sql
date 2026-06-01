CREATE DATABASE IF NOT EXISTS judgeray CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE judgeray;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE user_roles (
    user_id INT UNSIGNED NOT NULL,
    role ENUM('admin','contest_manager','judge','contestant') NOT NULL,
    PRIMARY KEY (user_id, role),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE contests (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('planned','active','finished') NOT NULL DEFAULT 'planned',
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE act_types (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL UNIQUE,
    color VARCHAR(20) NOT NULL DEFAULT 'secondary',
    sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0
);

CREATE TABLE acts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    contest_id INT UNSIGNED NOT NULL,
    contestant_id INT UNSIGNED NOT NULL,
    stage_name VARCHAR(200) NOT NULL,
    description TEXT,
    status ENUM('pending','approved','confirmed','rejected') NOT NULL DEFAULT 'pending',
    act_type VARCHAR(60) NOT NULL DEFAULT 'Other',
    social_links JSON,
    confirmation_token CHAR(64),
    confirmed_at DATETIME,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contest_id) REFERENCES contests(id) ON DELETE CASCADE,
    FOREIGN KEY (contestant_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE contest_judges (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    contest_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    UNIQUE KEY (contest_id, user_id),
    FOREIGN KEY (contest_id) REFERENCES contests(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE act_hidden_judge (
    act_id INT UNSIGNED NOT NULL PRIMARY KEY,
    contest_judge_id INT UNSIGNED NOT NULL,
    FOREIGN KEY (act_id) REFERENCES acts(id) ON DELETE CASCADE,
    FOREIGN KEY (contest_judge_id) REFERENCES contest_judges(id) ON DELETE CASCADE
);

CREATE TABLE scores (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    act_id INT UNSIGNED NOT NULL,
    contest_judge_id INT UNSIGNED NOT NULL,
    score TINYINT UNSIGNED NOT NULL CHECK (score <= 10),
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (act_id, contest_judge_id),
    FOREIGN KEY (act_id) REFERENCES acts(id) ON DELETE CASCADE,
    FOREIGN KEY (contest_judge_id) REFERENCES contest_judges(id) ON DELETE CASCADE
);

CREATE TABLE public_votes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    act_id INT UNSIGNED NOT NULL,
    voter_fingerprint VARCHAR(64) NOT NULL,
    vote TINYINT UNSIGNED NOT NULL CHECK (vote BETWEEN 1 AND 3),
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY (act_id, voter_fingerprint),
    FOREIGN KEY (act_id) REFERENCES acts(id) ON DELETE CASCADE
);

CREATE TABLE active_act (
    contest_id INT UNSIGNED NOT NULL PRIMARY KEY,
    act_id INT UNSIGNED NOT NULL,
    set_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (contest_id) REFERENCES contests(id) ON DELETE CASCADE,
    FOREIGN KEY (act_id) REFERENCES acts(id) ON DELETE CASCADE
);
