-- Quran Recitation Platform Database Schema
-- Database: tilawa_platform

CREATE DATABASE IF NOT EXISTS tilawa_platform CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tilawa_platform;

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    user_type ENUM('teacher', 'student', 'admin') NOT NULL DEFAULT 'student',
    gender ENUM('male', 'female') DEFAULT NULL,
    phone VARCHAR(20),
    quran_certificate VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    trial_end_date DATE DEFAULT NULL,
    subscription_id INT DEFAULT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    INDEX idx_email (email),
    INDEX idx_user_type (user_type),
    INDEX idx_gender (gender),
    INDEX idx_trial_end (trial_end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Subscriptions table
CREATE TABLE IF NOT EXISTS subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    name_ar VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    features TEXT,
    duration_days INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- User subscriptions table
CREATE TABLE IF NOT EXISTS user_subscriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subscription_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    status ENUM('active', 'expired', 'cancelled') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (subscription_id) REFERENCES subscriptions(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Recitations table
CREATE TABLE IF NOT EXISTS recitations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    teacher_id INT,
    surah_name VARCHAR(100) NOT NULL,
    ayah_range VARCHAR(50),
    audio_file_path VARCHAR(500) DEFAULT NULL,
    video_file_path VARCHAR(500) DEFAULT NULL,
    status ENUM('pending', 'reviewed', 'approved', 'needs_revision') DEFAULT 'pending',
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_student_id (student_id),
    INDEX idx_teacher_id (teacher_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Corrections table
CREATE TABLE IF NOT EXISTS corrections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recitation_id INT NOT NULL,
    teacher_id INT NOT NULL,
    feedback_text TEXT,
    rating INT DEFAULT 0,
    corrected_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (recitation_id) REFERENCES recitations(id) ON DELETE CASCADE,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_recitation_id (recitation_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Progress table
CREATE TABLE IF NOT EXISTS progress (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    surah_name VARCHAR(100) NOT NULL,
    memorized_verses INT DEFAULT 0,
    total_verses INT DEFAULT 0,
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_student_surah (student_id, surah_name),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sessions table
CREATE TABLE IF NOT EXISTS sessions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    session_token VARCHAR(255) NOT NULL UNIQUE,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_token (session_token),
    INDEX idx_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Groups table (for teacher-student groups)
CREATE TABLE IF NOT EXISTS groups (
    id INT AUTO_INCREMENT PRIMARY KEY,
    teacher_id INT NOT NULL,
    group_name VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_teacher_id (teacher_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Group members table
CREATE TABLE IF NOT EXISTS group_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_id INT NOT NULL,
    student_id INT NOT NULL,
    joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (group_id) REFERENCES groups(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_group_student (group_id, student_id),
    INDEX idx_group_id (group_id),
    INDEX idx_student_id (student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default subscription packages
-- Prices are set to be logical: Standard < Gold < Premium per month
-- Standard: 29.99/month (30 days) = 29.99/month - Basic tier
-- Gold: 99.99/3 months (90 days) = 33.33/month - Mid tier
-- Premium: 499.99/year (365 days) = 41.67/month - Premium tier (most expensive per month)
INSERT INTO subscriptions (name, name_ar, price, features, duration_days) VALUES
('Standard', 'عادية', 29.99, 'Basic features, limited corrections per month', 30),
('Gold', 'ذهبية', 99.99, 'Advanced features, unlimited corrections, priority support', 90),
('Premium', 'مميزة', 499.99, 'All features, personal teacher, advanced analytics', 365);

-- Insert default admin user (password: admin123)
INSERT INTO users (email, password_hash, full_name, user_type) VALUES
('admin@rattil.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Migration: Add quran_certificate column to existing users table (run this if the column doesn't exist)
-- ALTER TABLE users ADD COLUMN quran_certificate VARCHAR(500) DEFAULT NULL AFTER phone;

-- Migration: Add gender column to existing users table (run this if the column doesn't exist)
-- ALTER TABLE users ADD COLUMN gender ENUM('male', 'female') DEFAULT NULL AFTER user_type;
-- ALTER TABLE users ADD INDEX idx_gender (gender);

-- Migration: Add trial_end_date column to existing users table (run this if the column doesn't exist)
-- ALTER TABLE users ADD COLUMN trial_end_date DATE DEFAULT NULL AFTER created_at;
-- ALTER TABLE users ADD INDEX idx_trial_end (trial_end_date);
-- UPDATE users SET trial_end_date = DATE_ADD(created_at, INTERVAL 3 DAY) WHERE trial_end_date IS NULL AND subscription_id IS NULL;

-- Migration: Add video_file_path column to existing recitations table (run this if the column doesn't exist)
-- ALTER TABLE recitations ADD COLUMN video_file_path VARCHAR(500) DEFAULT NULL AFTER audio_file_path;
-- ALTER TABLE recitations MODIFY COLUMN audio_file_path VARCHAR(500) DEFAULT NULL;

