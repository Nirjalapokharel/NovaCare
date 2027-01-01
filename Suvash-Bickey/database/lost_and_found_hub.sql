-- Lost and Found Hub Database Schema and Sample Data
-- Database System: MySQL (InnoDB, utf8mb4)
-- Based on Docs/Lost_and_Found_Hub_ERD.pdf and Docs/SRS.docx

CREATE DATABASE IF NOT EXISTS lost_and_found_hub
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lost_and_found_hub;

-- 1. USERS table (matches USER entity in ERD; student_id added to support auth.php form)
CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  student_id VARCHAR(50) NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  role ENUM('USER', 'ADMIN') NOT NULL DEFAULT 'USER',
  account_status ENUM('ACTIVE', 'DEACTIVATED') NOT NULL DEFAULT 'ACTIVE',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. CATEGORIES table (matches CATEGORY entity in ERD)
CREATE TABLE IF NOT EXISTS categories (
  category_id INT AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(100) NOT NULL UNIQUE,
  description VARCHAR(255) NULL
) ENGINE=InnoDB;

-- 3. ITEMS table (matches ITEM entity in ERD)
CREATE TABLE IF NOT EXISTS items (
  item_id INT AUTO_INCREMENT PRIMARY KEY,
  reporter_user_id INT NOT NULL,
  category_id INT NOT NULL,
  item_name VARCHAR(150) NOT NULL,
  type ENUM('LOST', 'FOUND') NOT NULL,
  description TEXT NOT NULL,
  location VARCHAR(150) NOT NULL,
  item_date DATE NOT NULL,
  identifying_details TEXT NOT NULL,
  image_path VARCHAR(255) NULL,
  status ENUM('OPEN', 'CLAIMED', 'CLOSED') NOT NULL DEFAULT 'OPEN',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_items_reporter FOREIGN KEY (reporter_user_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_items_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- 4. CLAIMS table (matches CLAIM entity in ERD)
CREATE TABLE IF NOT EXISTS claims (
  claim_id INT AUTO_INCREMENT PRIMARY KEY,
  item_id INT NOT NULL,
  claimant_user_id INT NOT NULL,
  reviewed_by_user_id INT NULL,
  claim_reason TEXT NOT NULL,
  claim_status ENUM('PENDING', 'APPROVED', 'REJECTED', 'REMOVED') NOT NULL DEFAULT 'PENDING',
  admin_remarks TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  CONSTRAINT fk_claims_item FOREIGN KEY (item_id) REFERENCES items(item_id) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_claims_claimant FOREIGN KEY (claimant_user_id) REFERENCES users(user_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_claims_reviewer FOREIGN KEY (reviewed_by_user_id) REFERENCES users(user_id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- Sample Users
-- Admin login:    admin@college.edu  / Admin@123
-- Student 1:      aarav@college.edu  / User@123
-- Student 2:      sita@college.edu   / User@123
INSERT INTO users (user_id, name, student_id, email, password_hash, phone, role, account_status) VALUES
  (1, 'Campus Admin', 'ADM-2027-001', 'admin@college.edu', '$2y$12$7Z3TZv5syRYLI3vnnh9ni.WApVLVHdloWwfKAzAiRX7whE93OM9X.', '9800000001', 'ADMIN', 'ACTIVE'),
  (2, 'Aarav Sharma', 'STU-2027-041', 'aarav@college.edu', '$2y$12$iwLViGDWJTvJ8SPZ9qBbMuEChuPA5UiYEeo8H54fi2KpAvZWGYXXC', '9800000002', 'USER', 'ACTIVE'),
  (3, 'Sita Gurung',  'STU-2027-082', 'sita@college.edu',  '$2y$12$I8kt6k9PNYvSmEd1Mmc1.eUpYKVPaLKL9TeNiNrhCmS6SzqyXjUjW', '9800000003', 'USER', 'ACTIVE')
ON DUPLICATE KEY UPDATE email = VALUES(email);

-- Sample Categories (matching existing frontend filter chips)
INSERT INTO categories (category_id, category_name, description) VALUES
  (1, 'Electronics', 'Phones, earbuds, laptops, chargers, calculators, and USB drives.'),
  (2, 'Keys & IDs', 'Room keys, vehicle keys, lanyards, and student ID cards.'),
  (3, 'Bottles & Gear', 'Water bottles, umbrellas, sports equipment, and accessories.'),
  (4, 'Bags', 'Backpacks, tote bags, pencil pouches, and laptop sleeves.'),
  (5, 'Eyewear', 'Prescription glasses, sunglasses, and eyeglass cases.')
ON DUPLICATE KEY UPDATE category_name = VALUES(category_name);

-- Sample Item Reports
INSERT INTO items (item_id, reporter_user_id, category_id, item_name, type, description, location, item_date, identifying_details, image_path, status) VALUES
  (1, 2, 1, 'Apple AirPods Pro (2nd Gen)', 'FOUND', 'White charging case with a small blue carabiner clip found on a 2nd-floor study desk near the quiet reading area.', 'Main Library', '2027-01-01', 'Blue carabiner clip attached; initial A engraved on the inside lid.', 'images/sample-airpods.svg', 'OPEN'),
  (2, 3, 3, 'Navy Insulated Water Bottle', 'FOUND', 'Matte navy stainless steel bottle left on a table near the main cafeteria entrance.', 'Cafeteria', '2027-01-01', 'Small scratch near the bottom rim and a black loop cap.', 'images/sample-bottle.svg', 'OPEN'),
  (3, 2, 2, 'Room Keys on Blue Lanyard', 'LOST', 'Two brass keys on a woven blue lanyard, lost between Engineering Block and the main gate.', 'Engineering Block', '2026-12-31', 'Has a silver dorm key tag and one smaller locker key.', 'images/sample-keys.svg', 'OPEN'),
  (4, 3, 1, '67W USB-C Laptop Charger', 'FOUND', 'White power brick with braided USB-C cable unplugged from row D in Lecture Hall 2.', 'Lecture Hall 2', '2026-12-30', 'Thin strip of yellow tape wrapped near the plug end.', 'images/sample-charger.svg', 'OPEN'),
  (5, 2, 4, 'Charcoal Canvas Backpack', 'LOST', 'Canvas backpack with tan leather straps containing a spiral notebook and calculator.', 'Sports Complex', '2026-12-30', 'Contains a blue scientific calculator and BCA semester IV notebook.', 'images/sample-backpack.svg', 'OPEN'),
  (6, 3, 5, 'Tortoiseshell Eyeglasses & Case', 'FOUND', 'Prescription frames left with a matte black hard-shell case next to workstation 12.', 'Computer Lab', '2026-12-29', 'Microfiber cloth inside case has college bookstore logo.', 'images/sample-eyeglasses.svg', 'OPEN')
ON DUPLICATE KEY UPDATE item_name = VALUES(item_name);

-- Sample Claim Request (pending review by Admin)
INSERT INTO claims (claim_id, item_id, claimant_user_id, reviewed_by_user_id, claim_reason, claim_status, admin_remarks, reviewed_at) VALUES
  (1, 1, 3, NULL, 'These look like my AirPods Pro. The inside lid has an engraved letter and the case has a blue carabiner clip I attached last month.', 'PENDING', NULL, NULL)
ON DUPLICATE KEY UPDATE claim_reason = VALUES(claim_reason);
