CREATE DATABASE IF NOT EXISTS donora
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE donora;
--  Governorates 
CREATE TABLE governorates (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- 2) Users 

CREATE TABLE users (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    password_hash     VARCHAR(255) NOT NULL,          -- use password_hash() in PHP
    phone             VARCHAR(20)  NOT NULL,
    blood_type        ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    gender            ENUM('female','male') NULL,     -- NULL = prefer not to say
    governorate_id    INT UNSIGNED NOT NULL,
    city              VARCHAR(100) NOT NULL,
    date_of_birth     DATE NULL,
    bio               TEXT NULL,
    photo             VARCHAR(255) NULL,              -- file path only, not the image itself
    role              ENUM('user','admin') NOT NULL DEFAULT 'user',

    -- Availability 
    is_available      TINYINT(1) NOT NULL DEFAULT 1,
    unavailable_until DATE NULL,

    -- Privacy 
    show_last_active  TINYINT(1) NOT NULL DEFAULT 0,
    last_active_at    DATETIME NULL,

    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_governorate
        FOREIGN KEY (governorate_id) REFERENCES governorates(id),

    
    INDEX idx_search (blood_type, governorate_id, city)
) ENGINE=InnoDB;

-- Contact methods 

CREATE TABLE user_contact_methods (
    id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    method  ENUM('whatsapp','phone','email','website') NOT NULL,
    value   VARCHAR(255) NULL,                        -- whatsapp link / website link
    UNIQUE KEY uq_user_method (user_id, method),
    CONSTRAINT fk_ucm_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--  availability schedule 
CREATE TABLE donor_availability (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    day_of_week ENUM('saturday','sunday','monday','tuesday','wednesday','thursday','friday') NOT NULL,
    start_time  TIME NOT NULL,
    end_time    TIME NOT NULL,
    UNIQUE KEY uq_user_day (user_id, day_of_week),
    CONSTRAINT fk_avail_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- last-donation page
CREATE TABLE donations (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    donation_date DATE NOT NULL,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_date (user_id, donation_date),
    CONSTRAINT fk_don_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Blood requests
CREATE TABLE blood_requests (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL,
    blood_type     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    units          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    governorate_id INT UNSIGNED NOT NULL,
    city           VARCHAR(100) NOT NULL,
    hospital       VARCHAR(150) NOT NULL,
    priority       ENUM('Normal','Urgent','Critical') NOT NULL DEFAULT 'Normal',
    needed_by      DATE NULL,
    message        TEXT NULL,
    status         ENUM('open','fulfilled','cancelled') NOT NULL DEFAULT 'open',
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_req_search (status, blood_type, governorate_id),
    CONSTRAINT fk_req_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_req_governorate
        FOREIGN KEY (governorate_id) REFERENCES governorates(id)
) ENGINE=InnoDB;

-- Contact methods 
CREATE TABLE request_contact_methods (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    method     ENUM('whatsapp','phone','email','website') NOT NULL,
    value      VARCHAR(255) NOT NULL,
    UNIQUE KEY uq_request_method (request_id, method),
    CONSTRAINT fk_rcm_request
        FOREIGN KEY (request_id) REFERENCES blood_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB;

--  Articles
CREATE TABLE articles (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL,
    title      VARCHAR(150) NOT NULL,
    author     VARCHAR(60)  NOT NULL,
    body       TEXT NOT NULL,
    image      VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_article_user
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE article_comments (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    article_id INT UNSIGNED NOT NULL,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NULL,
    comment    TEXT NOT NULL,
    approved   TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_comment_article
        FOREIGN KEY (article_id) REFERENCES articles(id) ON DELETE CASCADE
) ENGINE=InnoDB;


INSERT INTO governorates (name) VALUES
    ('Cairo'), ('Giza'), ('Alexandria'), ('Qalyubia'), ('Sharqia'),
    ('Gharbia'), ('Dakahlia'), ('Fayoum'), ('Minya'), ('Assiut'), ('Other');


INSERT INTO users (name, email, password_hash, phone, blood_type, governorate_id, city) VALUES
    ('Test Donor One',   'test1@donora.com', 'TEST_ONLY', '01000000001', 'A+', 1, 'Nasr City'),
    ('Test Donor Two',   'test2@donora.com', 'TEST_ONLY', '01000000002', 'O-', 2, 'Dokki'),
    ('Test Donor Three', 'test3@donora.com', 'TEST_ONLY', '01000000003', 'B+', 4, 'Benha');
