-- Sunset Brunch — database schema
-- Import with: mysql -u root < database/sunset_brunch.sql

CREATE DATABASE IF NOT EXISTS sunset_brunch
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sunset_brunch;

DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS admins;
DROP TABLE IF EXISTS rate_limits;
DROP TABLE IF EXISTS menu_items;

-- Guest bookings for the Sunday brunch
CREATE TABLE reservations (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name     VARCHAR(100) NOT NULL,
    phone         VARCHAR(20)  NOT NULL,
    email         VARCHAR(150) NOT NULL,
    booking_date  DATE         NOT NULL,
    time_slot     TIME         NOT NULL,
    guests        TINYINT UNSIGNED NOT NULL,
    message       TEXT         NULL,
    status        ENUM('new', 'confirmed', 'cancelled') NOT NULL DEFAULT 'new',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- Used to count guests per slot (the 40-guest limit) and to filter by date
    KEY idx_date_slot (booking_date, time_slot),
    KEY idx_status (status),
    CONSTRAINT chk_guests CHECK (guests BETWEEN 1 AND 12),
    CONSTRAINT chk_time_slot CHECK (time_slot IN ('12:00:00', '13:30:00', '15:00:00'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Back-office accounts (passwords stored with password_hash(), bcrypt)
CREATE TABLE admins (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    username       VARCHAR(50)  NOT NULL,
    password_hash  VARCHAR(255) NOT NULL,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One row per attempt, used to rate-limit bookings and failed logins per IP.
-- Kept in the database (not the session) because bots can simply drop their cookies.
CREATE TABLE rate_limits (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    action      VARCHAR(30) NOT NULL,         -- 'booking' or 'login'
    ip          VARCHAR(45) NOT NULL,         -- IPv4 or IPv6
    created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_lookup (action, ip, created_at),
    KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dishes shown on the landing page, managed from the back-office (/dishes)
CREATE TABLE menu_items (
    id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name         VARCHAR(80)  NOT NULL,
    description  VARCHAR(255) NOT NULL,
    price        DECIMAL(7,2) NOT NULL,              -- in MAD
    image        VARCHAR(100) NOT NULL,              -- file name in public/img/menu/
    sort_order   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    is_active    TINYINT(1)   NOT NULL DEFAULT 1,     -- 0 = hidden from the website
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_active_order (is_active, sort_order),
    CONSTRAINT chk_price CHECK (price > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO menu_items (name, description, price, image, sort_order) VALUES
    ('Tangier Morning Plate', 'Two fried eggs, toasted country bread, grilled tomatoes and fresh herbs.', 75, 'morning-plate.webp', 10),
    ('Avocado & Poached Egg', 'Rye sourdough, smashed avocado, a soft poached egg and crispy greens.', 85, 'avocado-egg.webp', 20),
    ('Berry French Toast', 'Golden brioche, blueberries, banana and orange-blossom honey.', 70, 'french-toast.webp', 30),
    ('Amlou Pancake Stack', 'Fluffy pancakes with banana, blueberries and a drizzle of almond-argan amlou.', 65, 'pancakes.webp', 40),
    ('Sunset Garden Bowl', 'Soft-boiled egg, avocado, cherry tomatoes, radish and seasonal greens.', 80, 'sunset-bowl.webp', 50),
    ('Strawberry Panna Cotta', 'Vanilla cream topped with fresh Larache strawberries.', 45, 'panna-cotta.webp', 60);

-- Default admin account — username: admin / password: Sunset@2026
-- (change it after the first login in a real deployment)
INSERT INTO admins (username, password_hash) VALUES
    ('admin', '$2y$10$r1arix9IB1yyT8VuzvWnFeyA02jx72Jh3I7qy6ROAxxZk/kmQ.GSG');
