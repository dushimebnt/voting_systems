-- Online Voting & Poll System
-- Drop old tables first (clean start)

DROP DATABASE IF EXISTS voting_system;
CREATE DATABASE voting_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE voting_system;

CREATE TABLE positions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE elections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    start_date DATETIME NOT NULL,
    end_date DATETIME NOT NULL,
    status ENUM('draft','active','closed') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    election_id INT NOT NULL,
    position_id INT NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    bio TEXT,
    photo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id VARCHAR(50) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    date_of_birth DATE DEFAULT NULL,
    province VARCHAR(100) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL,
    election_id INT NOT NULL,
    candidate_id INT NOT NULL,
    position_id INT NOT NULL,
    voted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote_per_position (voter_id, election_id, position_id)
) ENGINE=MyISAM;

CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(150) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=MyISAM;

-- =============================================
-- SAMPLE DATA
-- =============================================

INSERT INTO positions (title, description) VALUES
('President', 'Head of the student body, leads all executive decisions'),
('Vice President', 'Supports the president and oversees committees'),
('Secretary', 'Manages records, minutes, and official communications'),
('Treasurer', 'Oversees budget and financial matters');

INSERT INTO elections (title, description, start_date, end_date, status) VALUES
('2025 Student Council General Election',
 'Annual election for student council executive positions. All registered students are eligible to vote.',
 '2025-01-01 00:00:00', '2025-12-31 23:59:59', 'active');

INSERT INTO candidates (election_id, position_id, full_name, bio) VALUES
(1, 1, 'Amara Nkosi', 'Third-year Computer Science student passionate about technology access and student welfare.'),
(1, 1, 'David Mwangi', 'Fourth-year Business Administration student with proven financial management skills.'),
(1, 1, 'Fatima Al-Rashid', 'Third-year Law student and debate champion. Advocates for academic reform.');

INSERT INTO candidates (election_id, position_id, full_name, bio) VALUES
(1, 2, 'Jean-Pierre Habimana', 'Second-year Engineering student with strong leadership background.'),
(1, 2, 'Grace Uwimana', 'Third-year Nursing student and active community health advocate.');

INSERT INTO candidates (election_id, position_id, full_name, bio) VALUES
(1, 3, 'Samuel Okonkwo', 'Second-year Journalism student. Excellent communicator and record-keeper.'),
(1, 3, 'Priya Sharma', 'Third-year Public Administration student with event management experience.');

INSERT INTO candidates (election_id, position_id, full_name, bio) VALUES
(1, 4, 'Emmanuel Bizimana', 'Fourth-year Accounting student with internship experience at a national bank.'),
(1, 4, 'Leila Hassan', 'Third-year Finance student, top of her class, with fundraising experience.');

INSERT INTO voters (voter_id, full_name, email, password_hash) VALUES
('VOT-001', 'Alice Mukamana', 'alice@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('VOT-002', 'Bob Ingabire', 'bob@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('VOT-003', 'Carol Niyonsaba', 'carol@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO admins (username, password_hash, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator');

