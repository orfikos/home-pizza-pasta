-- ============================================================================
-- HOME PIZZA & PASTA — ANTIPAROS
-- DATABASE SCHEMA
--
-- MySQL / MariaDB
-- Designed for PHP 8.x + PDO
--
-- IMPORTANT:
-- This schema separates:
-- - restaurant opening hours
-- - reservation hours/rules
-- - actual restaurant tables
-- - reservation/table assignments
--
-- This is intentional. Opening hours and reservation hours are NOT the same.
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================================
-- ADMIN USERS
-- ============================================================================

CREATE TABLE IF NOT EXISTS admin_users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- RESTAURANT TABLES
--
-- Stores the real physical table configuration of the restaurant.
--
-- Example:
-- Table 1: max 5 guests
-- Table 5: max 3 guests, mergeable with Table 6
-- ============================================================================

CREATE TABLE IF NOT EXISTS restaurant_tables (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    min_capacity TINYINT UNSIGNED NOT NULL DEFAULT 1,
    max_capacity TINYINT UNSIGNED NOT NULL,
    mergeable TINYINT(1) NOT NULL DEFAULT 0,
    active TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_restaurant_tables_name (name),

    CONSTRAINT chk_restaurant_table_capacity
        CHECK (max_capacity >= min_capacity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- TABLE CONNECTIONS
--
-- Defines which tables are allowed to be physically joined.
--
-- We do NOT assume that every mergeable table can join every other table.
--
-- Example:
-- Table 5 + Table 6 = valid combination for approximately 5 guests.
-- ============================================================================

CREATE TABLE IF NOT EXISTS table_connections (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_a_id BIGINT UNSIGNED NOT NULL,
    table_b_id BIGINT UNSIGNED NOT NULL,
    combined_capacity TINYINT UNSIGNED NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_table_connections_a
        FOREIGN KEY (table_a_id)
        REFERENCES restaurant_tables(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_table_connections_b
        FOREIGN KEY (table_b_id)
        REFERENCES restaurant_tables(id)
        ON DELETE CASCADE,

    CONSTRAINT chk_table_connection_different_tables
        CHECK (table_a_id <> table_b_id),

    UNIQUE KEY uq_table_connection_pair (table_a_id, table_b_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- RESERVATIONS
--
-- reservation_time = reservation start time
-- reservation_end  = calculated reservation end time
--
-- The end time is stored explicitly because reservation duration may be
-- configurable and overlap detection must remain reliable even if settings
-- later change.
--
-- Cancellation does NOT delete a reservation. Status changes to "cancelled".
-- This preserves reservation history.
-- ============================================================================

CREATE TABLE IF NOT EXISTS reservations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    booking_reference VARCHAR(30) NOT NULL UNIQUE,

    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,
    reservation_end TIME NOT NULL,

    guest_count TINYINT UNSIGNED NOT NULL,

    customer_name VARCHAR(150) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    email VARCHAR(190) NULL,
    notes TEXT NULL,

    status ENUM(
        'confirmed',
        'arrived',
        'completed',
        'cancelled',
        'no_show'
    ) NOT NULL DEFAULT 'confirmed',

    source ENUM(
        'website',
        'phone',
        'manual',
        'walk_in'
    ) NOT NULL DEFAULT 'website',

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_reservation_date_time (
        reservation_date,
        reservation_time
    ),

    INDEX idx_reservation_date_status (
        reservation_date,
        status
    ),

    INDEX idx_reservation_phone (phone),

    INDEX idx_reservation_customer_name (customer_name),

    CONSTRAINT chk_reservation_guest_count
        CHECK (guest_count > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- RESERVATION TABLE ASSIGNMENTS
--
-- A reservation can occupy one or multiple tables.
--
-- Example:
--
-- Reservation #50
-- -> Table 7
-- -> Table 8
--
-- This represents a valid joined-table reservation.
-- ============================================================================

CREATE TABLE IF NOT EXISTS reservation_tables (
    reservation_id BIGINT UNSIGNED NOT NULL,
    table_id BIGINT UNSIGNED NOT NULL,

    PRIMARY KEY (reservation_id, table_id),

    CONSTRAINT fk_reservation_tables_reservation
        FOREIGN KEY (reservation_id)
        REFERENCES reservations(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_reservation_tables_table
        FOREIGN KEY (table_id)
        REFERENCES restaurant_tables(id)
        ON DELETE RESTRICT,

    INDEX idx_reservation_tables_table (table_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- GLOBAL RESERVATION SETTINGS
--
-- Contains values that apply globally unless overridden by more specific
-- weekly / seasonal / specific-date rules.
--
-- max_online_guests:
-- Public online reservations should currently support up to 5 guests.
-- Larger groups may still be entered manually by restaurant staff.
-- ============================================================================

CREATE TABLE IF NOT EXISTS reservation_settings (
    id TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,

    online_reservations_enabled TINYINT(1) NOT NULL DEFAULT 1,

    default_first_time TIME NOT NULL DEFAULT '17:00:00',
    default_last_time TIME NOT NULL DEFAULT '19:00:00',

    slot_interval_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    reservation_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 120,

    max_online_guests TINYINT UNSIGNED NOT NULL DEFAULT 5,

    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_reservation_settings_singleton
        CHECK (id = 1),

    CONSTRAINT chk_slot_interval
        CHECK (slot_interval_minutes IN (15, 30, 60)),

    CONSTRAINT chk_reservation_duration
        CHECK (reservation_duration_minutes > 0),

    CONSTRAINT chk_max_online_guests
        CHECK (max_online_guests > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- WEEKLY RESERVATION RULES
--
-- weekday:
-- 1 = Monday
-- 2 = Tuesday
-- ...
-- 7 = Sunday
--
-- These rules define standard reservation hours by weekday.
-- ============================================================================

CREATE TABLE IF NOT EXISTS weekly_reservation_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    weekday TINYINT UNSIGNED NOT NULL,

    enabled TINYINT(1) NOT NULL DEFAULT 1,
    first_time TIME NULL,
    last_time TIME NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_weekly_reservation_weekday (weekday),

    CONSTRAINT chk_weekly_reservation_weekday
        CHECK (weekday BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SEASONAL RESERVATION RULES
--
-- Used for periods such as:
-- June 1 -> September 30
--
-- Priority:
-- specific date > seasonal rule > weekly rule > global defaults
--
-- priority allows multiple seasonal definitions if later required.
-- ============================================================================

CREATE TABLE IF NOT EXISTS seasonal_reservation_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL,

    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    enabled TINYINT(1) NOT NULL DEFAULT 1,

    first_time TIME NULL,
    last_time TIME NULL,

    priority INT NOT NULL DEFAULT 0,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_seasonal_reservation_dates (
        start_date,
        end_date
    ),

    CONSTRAINT chk_seasonal_reservation_dates
        CHECK (end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SPECIAL RESERVATION DATES
--
-- Highest priority reservation rule.
--
-- Examples:
-- 15 August -> reservation cut-off 18:00
-- 20 August -> online reservations disabled
--
-- online_reservations_enabled:
-- NULL = inherit from lower-level/global configuration
-- 0    = disabled for this date
-- 1    = enabled for this date
-- ============================================================================

CREATE TABLE IF NOT EXISTS special_reservation_dates (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    reservation_date DATE NOT NULL UNIQUE,

    online_reservations_enabled TINYINT(1) NULL,

    first_time TIME NULL,
    last_time TIME NULL,

    note VARCHAR(255) NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- BLOCKED RESERVATION SLOTS
--
-- Allows a specific date/time slot to be disabled without closing the entire
-- day.
--
-- Example:
-- 2026-08-15 18:30 -> unavailable
-- ============================================================================

CREATE TABLE IF NOT EXISTS blocked_reservation_slots (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    reservation_date DATE NOT NULL,
    reservation_time TIME NOT NULL,

    reason VARCHAR(255) NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    UNIQUE KEY uq_blocked_reservation_slot (
        reservation_date,
        reservation_time
    ),

    INDEX idx_blocked_reservation_date (
        reservation_date
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- DAILY RESERVATION CLOSURES
--
-- Implements actions such as:
-- "Stop Reservations for Today"
--
-- This is kept separate from special reservation dates so that an operational
-- one-click closure does not need to modify long-term schedule configuration.
-- ============================================================================

CREATE TABLE IF NOT EXISTS reservation_day_closures (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    closure_date DATE NOT NULL UNIQUE,
    reason VARCHAR(255) NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- STANDARD OPENING HOURS
--
-- These describe when the RESTAURANT is physically open.
--
-- They are independent from reservation hours.
--
-- Supports times crossing midnight, e.g.:
-- open: 18:00
-- close: 00:30
-- ============================================================================

CREATE TABLE IF NOT EXISTS opening_hours (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    weekday TINYINT UNSIGNED NOT NULL,

    is_closed TINYINT(1) NOT NULL DEFAULT 0,

    open_time TIME NULL,
    close_time TIME NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_opening_hours_weekday (weekday),

    CONSTRAINT chk_opening_weekday
        CHECK (weekday BETWEEN 1 AND 7)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SEASONAL OPENING HOURS
--
-- Optional seasonal override of the normal restaurant opening schedule.
--
-- A seasonal rule can override one weekday during a date range.
-- ============================================================================

CREATE TABLE IF NOT EXISTS seasonal_opening_hours (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL,

    start_date DATE NOT NULL,
    end_date DATE NOT NULL,

    weekday TINYINT UNSIGNED NOT NULL,

    is_closed TINYINT(1) NOT NULL DEFAULT 0,

    open_time TIME NULL,
    close_time TIME NULL,

    priority INT NOT NULL DEFAULT 0,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_seasonal_opening_dates (
        start_date,
        end_date
    ),

    CONSTRAINT chk_seasonal_opening_weekday
        CHECK (weekday BETWEEN 1 AND 7),

    CONSTRAINT chk_seasonal_opening_dates
        CHECK (end_date >= start_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SPECIAL OPENING HOURS
--
-- Highest-priority restaurant opening-hours override.
--
-- Example:
-- 2026-09-05 -> closed
-- 2026-08-15 -> 17:00-01:00
-- ============================================================================

CREATE TABLE IF NOT EXISTS special_opening_hours (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    opening_date DATE NOT NULL UNIQUE,

    is_closed TINYINT(1) NOT NULL DEFAULT 0,

    open_time TIME NULL,
    close_time TIME NULL,

    note VARCHAR(255) NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- MENU CATEGORIES
-- ============================================================================

CREATE TABLE IF NOT EXISTS menu_categories (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name_el VARCHAR(150) NOT NULL,
    name_en VARCHAR(150) NOT NULL,

    slug VARCHAR(190) NOT NULL UNIQUE,

    display_order INT NOT NULL DEFAULT 0,
    visible TINYINT(1) NOT NULL DEFAULT 1,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_menu_category_display (
        visible,
        display_order
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- MENU ITEMS
-- ============================================================================

CREATE TABLE IF NOT EXISTS menu_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    category_id BIGINT UNSIGNED NOT NULL,

    name_el VARCHAR(190) NOT NULL,
    name_en VARCHAR(190) NOT NULL,

    description_el TEXT NULL,
    description_en TEXT NULL,

    price DECIMAL(8,2) NOT NULL,

    image_path VARCHAR(500) NULL,

    display_order INT NOT NULL DEFAULT 0,

    available TINYINT(1) NOT NULL DEFAULT 1,
    visible TINYINT(1) NOT NULL DEFAULT 1,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_menu_items_category
        FOREIGN KEY (category_id)
        REFERENCES menu_categories(id)
        ON DELETE RESTRICT,

    INDEX idx_menu_items_category_display (
        category_id,
        visible,
        display_order
    ),

    CONSTRAINT chk_menu_item_price
        CHECK (price >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- MENU LABELS
--
-- Examples:
-- Handmade
-- Vegetarian
-- Vegan
-- Spicy
-- House Special
-- ============================================================================

CREATE TABLE IF NOT EXISTS menu_labels (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name_el VARCHAR(100) NOT NULL,
    name_en VARCHAR(100) NOT NULL,

    slug VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS menu_item_labels (
    menu_item_id BIGINT UNSIGNED NOT NULL,
    label_id BIGINT UNSIGNED NOT NULL,

    PRIMARY KEY (menu_item_id, label_id),

    CONSTRAINT fk_menu_item_labels_item
        FOREIGN KEY (menu_item_id)
        REFERENCES menu_items(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_menu_item_labels_label
        FOREIGN KEY (label_id)
        REFERENCES menu_labels(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- ALLERGENS
-- ============================================================================

CREATE TABLE IF NOT EXISTS allergens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name_el VARCHAR(120) NOT NULL,
    name_en VARCHAR(120) NOT NULL,

    slug VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS menu_item_allergens (
    menu_item_id BIGINT UNSIGNED NOT NULL,
    allergen_id BIGINT UNSIGNED NOT NULL,

    PRIMARY KEY (menu_item_id, allergen_id),

    CONSTRAINT fk_menu_item_allergens_item
        FOREIGN KEY (menu_item_id)
        REFERENCES menu_items(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_menu_item_allergens_allergen
        FOREIGN KEY (allergen_id)
        REFERENCES allergens(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- PAGE CONTENT / CMS
--
-- Flexible key-based content storage for editable site sections.
--
-- Example keys:
-- home.hero.title
-- home.hero.subtitle
-- story.introduction
--
-- This avoids hard-coding editable restaurant content in PHP templates.
-- ============================================================================

CREATE TABLE IF NOT EXISTS page_content (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    content_key VARCHAR(190) NOT NULL UNIQUE,

    page VARCHAR(100) NOT NULL,
    section VARCHAR(100) NOT NULL,

    value_el MEDIUMTEXT NULL,
    value_en MEDIUMTEXT NULL,

    content_type ENUM(
        'text',
        'textarea',
        'html',
        'image',
        'video',
        'url'
    ) NOT NULL DEFAULT 'text',

    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_page_content_page_section (
        page,
        section
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- MEDIA LIBRARY
--
-- Central media records used by hero sections, content sections, gallery,
-- menu items, etc.
--
-- Actual media files are stored on disk.
-- Database stores paths and metadata.
-- ============================================================================

CREATE TABLE IF NOT EXISTS media (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    file_path VARCHAR(500) NOT NULL,
    file_type ENUM('image', 'video') NOT NULL,

    original_filename VARCHAR(255) NULL,
    mime_type VARCHAR(100) NULL,

    alt_text_el VARCHAR(255) NULL,
    alt_text_en VARCHAR(255) NULL,

    width INT UNSIGNED NULL,
    height INT UNSIGNED NULL,
    file_size BIGINT UNSIGNED NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_media_type (file_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- GALLERY
-- ============================================================================

CREATE TABLE IF NOT EXISTS gallery_images (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    media_id BIGINT UNSIGNED NOT NULL,

    category VARCHAR(100) NULL,

    display_order INT NOT NULL DEFAULT 0,
    visible TINYINT(1) NOT NULL DEFAULT 1,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_gallery_media
        FOREIGN KEY (media_id)
        REFERENCES media(id)
        ON DELETE CASCADE,

    INDEX idx_gallery_display (
        visible,
        display_order
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- ANNOUNCEMENTS
-- ============================================================================

CREATE TABLE IF NOT EXISTS announcements (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    text_el TEXT NOT NULL,
    text_en TEXT NOT NULL,

    enabled TINYINT(1) NOT NULL DEFAULT 1,

    start_date DATE NULL,
    end_date DATE NULL,

    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_announcements_dates (
        enabled,
        start_date,
        end_date
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- RESTAURANT SETTINGS
--
-- General editable restaurant information.
--
-- Values are stored using a key/value model because these settings are varied
-- and do not require separate columns for every future field.
--
-- Examples:
-- restaurant_name
-- phone
-- email
-- address_el
-- address_en
-- google_maps_url
-- google_reviews_url
-- ============================================================================

CREATE TABLE IF NOT EXISTS restaurant_settings (
    setting_key VARCHAR(190) PRIMARY KEY,
    setting_value MEDIUMTEXT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- SOCIAL LINKS
-- ============================================================================

CREATE TABLE IF NOT EXISTS social_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    platform VARCHAR(100) NOT NULL,
    url VARCHAR(500) NOT NULL,

    enabled TINYINT(1) NOT NULL DEFAULT 1,
    display_order INT NOT NULL DEFAULT 0,

    UNIQUE KEY uq_social_platform (platform)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


SET FOREIGN_KEY_CHECKS = 1;