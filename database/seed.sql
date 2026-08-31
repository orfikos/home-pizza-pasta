-- ============================================================================
-- HOME PIZZA & PASTA — DEVELOPMENT SEED DATA
--
-- IMPORTANT:
-- Menu items and content in this file are DEMO / PLACEHOLDER data.
-- They must not be treated as the restaurant's official content.
-- ============================================================================


-- ============================================================================
-- GLOBAL RESERVATION SETTINGS
-- ============================================================================

INSERT INTO reservation_settings (
    id,
    online_reservations_enabled,
    default_first_time,
    default_last_time,
    slot_interval_minutes,
    reservation_duration_minutes,
    max_online_guests
)
VALUES (
    1,
    1,
    '17:00:00',
    '19:00:00',
    30,
    120,
    5
)
ON DUPLICATE KEY UPDATE
    online_reservations_enabled = VALUES(online_reservations_enabled),
    default_first_time = VALUES(default_first_time),
    default_last_time = VALUES(default_last_time),
    slot_interval_minutes = VALUES(slot_interval_minutes),
    reservation_duration_minutes = VALUES(reservation_duration_minutes),
    max_online_guests = VALUES(max_online_guests);


-- ============================================================================
-- RESTAURANT TABLES
--
-- Current development configuration:
--
-- Tables 1-2:
-- Dedicated larger tables, max 5 guests.
--
-- Tables 3-4:
-- Small tables, max 3 guests.
--
-- Tables 5-10:
-- Small mergeable tables, max 3 guests each.
-- ============================================================================

INSERT INTO restaurant_tables
(name, min_capacity, max_capacity, mergeable, active, display_order)
VALUES
('Table 1', 2, 5, 0, 1, 1),
('Table 2', 2, 5, 0, 1, 2),

('Table 3', 1, 3, 0, 1, 3),
('Table 4', 1, 3, 0, 1, 4),

('Table 5', 1, 3, 1, 1, 5),
('Table 6', 1, 3, 1, 1, 6),
('Table 7', 1, 3, 1, 1, 7),
('Table 8', 1, 3, 1, 1, 8),
('Table 9', 1, 3, 1, 1, 9),
('Table 10', 1, 3, 1, 1, 10)
ON DUPLICATE KEY UPDATE
    min_capacity = VALUES(min_capacity),
    max_capacity = VALUES(max_capacity),
    mergeable = VALUES(mergeable),
    active = VALUES(active),
    display_order = VALUES(display_order);


-- ============================================================================
-- VALID TABLE CONNECTIONS
--
-- The IDs are resolved dynamically by table name so this seed remains usable
-- even if auto-increment values differ between installations.
-- ============================================================================

INSERT INTO table_connections (
    table_a_id,
    table_b_id,
    combined_capacity,
    active
)
SELECT
    t1.id,
    t2.id,
    5,
    1
FROM restaurant_tables t1
JOIN restaurant_tables t2
WHERE t1.name = 'Table 5'
  AND t2.name = 'Table 6'
  AND NOT EXISTS (
      SELECT 1
      FROM table_connections tc
      WHERE tc.table_a_id = t1.id
        AND tc.table_b_id = t2.id
  );


INSERT INTO table_connections (
    table_a_id,
    table_b_id,
    combined_capacity,
    active
)
SELECT
    t1.id,
    t2.id,
    5,
    1
FROM restaurant_tables t1
JOIN restaurant_tables t2
WHERE t1.name = 'Table 7'
  AND t2.name = 'Table 8'
  AND NOT EXISTS (
      SELECT 1
      FROM table_connections tc
      WHERE tc.table_a_id = t1.id
        AND tc.table_b_id = t2.id
  );


INSERT INTO table_connections (
    table_a_id,
    table_b_id,
    combined_capacity,
    active
)
SELECT
    t1.id,
    t2.id,
    5,
    1
FROM restaurant_tables t1
JOIN restaurant_tables t2
WHERE t1.name = 'Table 9'
  AND t2.name = 'Table 10'
  AND NOT EXISTS (
      SELECT 1
      FROM table_connections tc
      WHERE tc.table_a_id = t1.id
        AND tc.table_b_id = t2.id
  );


-- ============================================================================
-- WEEKLY RESERVATION RULES
--
-- Development example only.
-- Current example allows reservations 17:00-19:00 every day.
-- ============================================================================

INSERT INTO weekly_reservation_rules (
    weekday,
    enabled,
    first_time,
    last_time
)
VALUES
(1, 1, '17:00:00', '19:00:00'),
(2, 1, '17:00:00', '19:00:00'),
(3, 1, '17:00:00', '19:00:00'),
(4, 1, '17:00:00', '19:00:00'),
(5, 1, '17:00:00', '19:00:00'),
(6, 1, '17:00:00', '19:00:00'),
(7, 1, '17:00:00', '19:00:00')
ON DUPLICATE KEY UPDATE
    enabled = VALUES(enabled),
    first_time = VALUES(first_time),
    last_time = VALUES(last_time);


-- ============================================================================
-- OPENING HOURS
--
-- DEVELOPMENT EXAMPLE ONLY.
--
-- Restaurant opening hours remain independent from reservation hours.
-- ============================================================================

INSERT INTO opening_hours (
    weekday,
    is_closed,
    open_time,
    close_time
)
VALUES
(1, 0, '18:00:00', '00:30:00'),
(2, 0, '18:00:00', '00:30:00'),
(3, 0, '18:00:00', '00:30:00'),
(4, 0, '18:00:00', '00:30:00'),
(5, 0, '18:00:00', '00:30:00'),
(6, 0, '18:00:00', '00:30:00'),
(7, 0, '18:00:00', '00:30:00')
ON DUPLICATE KEY UPDATE
    is_closed = VALUES(is_closed),
    open_time = VALUES(open_time),
    close_time = VALUES(close_time);


-- ============================================================================
-- DEMO MENU CATEGORIES
-- ============================================================================

INSERT INTO menu_categories (
    name_el,
    name_en,
    slug,
    display_order,
    visible
)
VALUES
('DEMO — Πίτσα', 'DEMO — Pizza', 'demo-pizza', 1, 1),
('DEMO — Φρέσκα Ζυμαρικά', 'DEMO — Fresh Pasta', 'demo-fresh-pasta', 2, 1)
ON DUPLICATE KEY UPDATE
    name_el = VALUES(name_el),
    name_en = VALUES(name_en),
    display_order = VALUES(display_order),
    visible = VALUES(visible);


-- ============================================================================
-- DEMO MENU ITEMS
--
-- These are intentionally generic placeholders.
-- They are NOT the restaurant's real dishes.
-- ============================================================================

INSERT INTO menu_items (
    category_id,
    name_el,
    name_en,
    description_el,
    description_en,
    price,
    display_order,
    available,
    visible
)
SELECT
    id,
    'DEMO — Πίτσα',
    'DEMO — Pizza',
    'Προσωρινό προϊόν για ανάπτυξη. Αντικαταστήστε το από το admin.',
    'Development placeholder. Replace from the admin panel.',
    0.00,
    1,
    1,
    1
FROM menu_categories
WHERE slug = 'demo-pizza'
AND NOT EXISTS (
    SELECT 1
    FROM menu_items
    WHERE name_en = 'DEMO — Pizza'
);


INSERT INTO menu_items (
    category_id,
    name_el,
    name_en,
    description_el,
    description_en,
    price,
    display_order,
    available,
    visible
)
SELECT
    id,
    'DEMO — Φρέσκα Ζυμαρικά',
    'DEMO — Fresh Pasta',
    'Προσωρινό προϊόν για ανάπτυξη. Αντικαταστήστε το από το admin.',
    'Development placeholder. Replace from the admin panel.',
    0.00,
    1,
    1,
    1
FROM menu_categories
WHERE slug = 'demo-fresh-pasta'
AND NOT EXISTS (
    SELECT 1
    FROM menu_items
    WHERE name_en = 'DEMO — Fresh Pasta'
);


-- ============================================================================
-- DEFAULT RESTAURANT SETTINGS
-- ============================================================================

INSERT INTO restaurant_settings (
    setting_key,
    setting_value
)
VALUES
('restaurant_name', 'Home Pizza & Pasta'),
('phone', ''),
('email', ''),
('address_el', 'PLACEHOLDER — Antiparos, Greece'),
('address_en', 'PLACEHOLDER — Antiparos, Greece'),
('google_maps_url', ''),
('google_reviews_url', '')
ON DUPLICATE KEY UPDATE
    setting_value = VALUES(setting_value);


-- ============================================================================
-- PLACEHOLDER CMS CONTENT
--
-- Do not invent business history.
-- ============================================================================

INSERT INTO page_content (
    content_key,
    page,
    section,
    value_el,
    value_en,
    content_type
)
VALUES
(
    'home.hero.title',
    'home',
    'hero',
    'Home Pizza & Pasta',
    'Home Pizza & Pasta',
    'text'
),
(
    'home.hero.subtitle',
    'home',
    'hero',
    'Χειροποίητη πίτσα & φρέσκα ζυμαρικά στην Αντίπαρο',
    'Handmade Pizza & Fresh Pasta in Antiparos',
    'text'
),
(
    'story.main',
    'story',
    'main',
    'PLACEHOLDER — Προσθέστε εδώ την πραγματική ιστορία της οικογένειας και του εστιατορίου.',
    'PLACEHOLDER — Add the real story of the family and restaurant here.',
    'textarea'
),
(
    'home.handmade.dough',
    'home',
    'handmade',
    'PLACEHOLDER — Κείμενο για τη χειροποίητη ζύμη.',
    'PLACEHOLDER — Content about the handmade pizza dough.',
    'textarea'
),
(
    'home.handmade.pasta',
    'home',
    'handmade',
    'PLACEHOLDER — Κείμενο για τα φρέσκα χειροποίητα ζυμαρικά.',
    'PLACEHOLDER — Content about the handmade fresh pasta.',
    'textarea'
)
ON DUPLICATE KEY UPDATE
    page = VALUES(page),
    section = VALUES(section),
    value_el = VALUES(value_el),
    value_en = VALUES(value_en),
    content_type = VALUES(content_type);