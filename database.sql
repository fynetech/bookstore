-- =====================================================================
-- Online Bookstore - Order Processing System
-- Creates the database, tables, triggers and sample data.
-- Import in phpMyAdmin (Import tab) or run:  mysql -u root < database.sql
-- =====================================================================

DROP DATABASE IF EXISTS bookstore;
CREATE DATABASE bookstore CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE bookstore;

-- ---------------------------------------------------------------------
-- Tables
-- ---------------------------------------------------------------------

CREATE TABLE publisher (
    publisher_id INT AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(100) NOT NULL UNIQUE,
    address      VARCHAR(255) NOT NULL,
    phone        VARCHAR(20)  NOT NULL
);

CREATE TABLE book (
    isbn         VARCHAR(13)   PRIMARY KEY,
    title        VARCHAR(200)  NOT NULL,
    publisher_id INT           NOT NULL,
    pub_year     INT           NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    category     ENUM('Science','Art','Religion','History','Geography') NOT NULL,
    stock        INT           NOT NULL DEFAULT 0,
    threshold    INT           NOT NULL DEFAULT 0,
    CONSTRAINT fk_book_publisher FOREIGN KEY (publisher_id) REFERENCES publisher(publisher_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_book_price     CHECK (price > 0),
    CONSTRAINT chk_book_stock     CHECK (stock >= 0),
    CONSTRAINT chk_book_threshold CHECK (threshold >= 0),
    CONSTRAINT chk_book_year      CHECK (pub_year BETWEEN 1000 AND 2100)
);

-- A book may have one or more authors (multivalued attribute)
CREATE TABLE book_author (
    isbn        VARCHAR(13)  NOT NULL,
    author_name VARCHAR(100) NOT NULL,
    PRIMARY KEY (isbn, author_name),
    CONSTRAINT fk_author_book FOREIGN KEY (isbn) REFERENCES book(isbn)
        ON UPDATE CASCADE ON DELETE CASCADE
);

-- Replenishment orders placed with publishers
CREATE TABLE publisher_order (
    order_id   INT AUTO_INCREMENT PRIMARY KEY,
    isbn       VARCHAR(13) NOT NULL,
    quantity   INT         NOT NULL,
    order_date DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status     ENUM('Pending','Confirmed') NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_porder_book FOREIGN KEY (isbn) REFERENCES book(isbn)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_porder_qty CHECK (quantity > 0)
);

-- Administrators and customers share one table, distinguished by role
CREATE TABLE users (
    user_id       INT AUTO_INCREMENT PRIMARY KEY,
    username      VARCHAR(50)  NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    phone         VARCHAR(20)  NOT NULL,
    address       VARCHAR(255) NOT NULL,
    role          ENUM('admin','customer') NOT NULL DEFAULT 'customer'
);

CREATE TABLE cart_item (
    user_id  INT         NOT NULL,
    isbn     VARCHAR(13) NOT NULL,
    quantity INT         NOT NULL,
    PRIMARY KEY (user_id, isbn),
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    CONSTRAINT fk_cart_book FOREIGN KEY (isbn) REFERENCES book(isbn)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT chk_cart_qty CHECK (quantity > 0)
);

-- Customer purchases (sales)
CREATE TABLE sales_order (
    order_id    INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT           NOT NULL,
    order_date  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total_price DECIMAL(10,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_sale_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE RESTRICT
);

CREATE TABLE sales_order_item (
    order_id   INT           NOT NULL,
    isbn       VARCHAR(13)   NOT NULL,
    quantity   INT           NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    PRIMARY KEY (order_id, isbn),
    CONSTRAINT fk_item_order FOREIGN KEY (order_id) REFERENCES sales_order(order_id) ON DELETE CASCADE,
    CONSTRAINT fk_item_book  FOREIGN KEY (isbn) REFERENCES book(isbn)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_item_qty CHECK (quantity > 0)
);

-- ---------------------------------------------------------------------
-- Triggers
-- ---------------------------------------------------------------------
DELIMITER $$

-- 1) Stock can never become negative (admin edit or customer checkout)
CREATE TRIGGER trg_book_before_update
BEFORE UPDATE ON book
FOR EACH ROW
BEGIN
    IF NEW.stock < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Not enough stock: quantity in stock cannot be negative';
    END IF;
END$$

-- 2) When stock drops from at/above the threshold to below it,
--    automatically place a publisher order with a constant quantity (20)
CREATE TRIGGER trg_book_after_update
AFTER UPDATE ON book
FOR EACH ROW
BEGIN
    IF OLD.stock >= OLD.threshold AND NEW.stock < NEW.threshold THEN
        INSERT INTO publisher_order (isbn, quantity, order_date, status)
        VALUES (NEW.isbn, 20, NOW(), 'Pending');
    END IF;
END$$

-- 3) A confirmed order cannot go back to pending
CREATE TRIGGER trg_porder_before_update
BEFORE UPDATE ON publisher_order
FOR EACH ROW
BEGIN
    IF OLD.status = 'Confirmed' AND NEW.status <> 'Confirmed' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'A confirmed order cannot be changed back to pending';
    END IF;
END$$

-- 4) On confirmation, add the ordered quantity to the book stock
CREATE TRIGGER trg_porder_after_update
AFTER UPDATE ON publisher_order
FOR EACH ROW
BEGIN
    IF OLD.status = 'Pending' AND NEW.status = 'Confirmed' THEN
        UPDATE book SET stock = stock + NEW.quantity WHERE isbn = NEW.isbn;
    END IF;
END$$

DELIMITER ;

-- ---------------------------------------------------------------------
-- Sample data
-- Passwords:  admin / admin123      all customers / pass123
-- ---------------------------------------------------------------------

INSERT INTO publisher (publisher_id, name, address, phone) VALUES
(1, 'Dar El Shorouk',        '8 Sibawayh El Masry St, Nasr City, Cairo', '0224023399'),
(2, 'Penguin Books',         '80 Strand, London, UK',                    '+442070103000'),
(3, 'Oxford University Press','Great Clarendon St, Oxford, UK',          '+441865556767'),
(4, 'Nahdet Misr',           '18 Kamel Sedki St, Faggala, Cairo',        '0225908895'),
(5, 'National Geographic',   '1145 17th St NW, Washington DC, USA',      '+12028577000');

INSERT INTO book (isbn, title, publisher_id, pub_year, price, category, stock, threshold) VALUES
('9780140449136', 'The Histories',                     2, 2003, 180.00, 'History',   25,  5),
('9780199535569', 'A Brief History of Egypt',          3, 2015, 220.00, 'History',    6,  5),
('9780140455113', 'The Rise of Rome',                  2, 2010, 150.00, 'History',   15,  4),
('9780199291151', 'Principles of Physics',             3, 2018, 450.00, 'Science',   30, 10),
('9780553380163', 'A Brief History of Time',           2, 1998, 200.00, 'Science',   40, 10),
('9780199231898', 'Organic Chemistry',                 3, 2012, 520.00, 'Science',   11, 10),
('9789770931234', 'Introduction to Astronomy',         4, 2020, 175.00, 'Science',   18,  5),
('9780714832470', 'The Story of Art',                  2, 1995, 600.00, 'Art',       12,  3),
('9780500204276', 'Modern Painting',                   3, 2009, 320.00, 'Art',        8,  3),
('9789770920001', 'Islamic Calligraphy',               1, 2017, 260.00, 'Art',       14,  4),
('9789770920018', 'Islamic Art and Architecture',      1, 2014, 290.00, 'Art',        5,  4),
('9780199291625', 'World Religions: An Introduction',  3, 2011, 210.00, 'Religion',  20,  5),
('9789770920025', 'Stories of the Prophets',           1, 2008, 120.00, 'Religion',  35,  8),
('9789770920032', 'History of the Coptic Church',      4, 2016, 190.00, 'Religion',   9,  4),
('9781426212345', 'Atlas of the World',                5, 2019, 750.00, 'Geography', 10,  3),
('9781426298752', 'The Nile: River of Life',           5, 2021, 340.00, 'Geography',  7,  3),
('9789770931241', 'Geography of Egypt',                4, 2013, 140.00, 'Geography', 22,  5),
('9781426211980', 'Deserts of the World',              5, 2016, 280.00, 'Geography',  4,  3);

INSERT INTO book_author (isbn, author_name) VALUES
('9780140449136', 'Herodotus'),
('9780199535569', 'Ian Shaw'),
('9780199535569', 'Paul Nicholson'),
('9780140455113', 'Livy'),
('9780199291151', 'Richard Wolfson'),
('9780199291151', 'Jay Pasachoff'),
('9780553380163', 'Stephen Hawking'),
('9780199231898', 'Jonathan Clayden'),
('9780199231898', 'Nick Greeves'),
('9789770931234', 'Ahmed Zaki'),
('9780714832470', 'Ernst Gombrich'),
('9780500204276', 'Herbert Read'),
('9789770920001', 'Sheila Blair'),
('9789770920018', 'Sheila Blair'),
('9789770920018', 'Jonathan Bloom'),
('9780199291625', 'Ninian Smart'),
('9789770920025', 'Ibn Kathir'),
('9789770920032', 'Iris Habib El Masri'),
('9781426212345', 'National Geographic Maps'),
('9781426298752', 'Robert Twigger'),
('9789770931241', 'Gamal Hamdan'),
('9781426211980', 'Michael Allaby');

INSERT INTO users (user_id, username, password_hash, first_name, last_name, email, phone, address, role) VALUES
(1, 'admin',  '$2y$10$7Veju8b3Bnwqw5dWDI9Cp.vC3HKwJo8QYK0nmIk0BmHFvijoB9tj6', 'System', 'Admin',   'admin@bookstore.com',  '01000000000', 'Bookstore HQ, Alexandria',      'admin'),
(2, 'omar',   '$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Omar',   'Hassan',  'omar@example.com',     '01011111111', '12 Fouad St, Alexandria',       'customer'),
(3, 'mona',   '$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Mona',   'Ali',     'mona@example.com',     '01022222222', '5 Corniche Rd, Alexandria',     'customer'),
(4, 'youssef','$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Youssef','Ibrahim', 'youssef@example.com',  '01033333333', '20 Tahrir Sq, Cairo',           'customer'),
(5, 'sara',   '$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Sara',   'Mahmoud', 'sara@example.com',     '01044444444', '7 Smouha St, Alexandria',       'customer'),
(6, 'khaled', '$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Khaled', 'Mostafa', 'khaled@example.com',   '01055555555', '3 Abbas St, Giza',              'customer'),
(7, 'nour',   '$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Nour',   'Adel',    'nour@example.com',     '01066666666', '15 Sporting St, Alexandria',    'customer'),
(8, 'hana',   '$2y$10$7HADEvLZefdamI9Bk4d/xeiok2AzaFPUXf0UGyX8DayWZQAOZJweK', 'Hana',   'Samir',   'hana@example.com',     '01077777777', '9 Port Said St, Mansoura',      'customer');

-- Past customer purchases. Dates are relative to the import date so that
-- the "last 3 months" report always has data.
INSERT INTO sales_order (order_id, user_id, order_date) VALUES
(1,  2, NOW() - INTERVAL 150 DAY),
(2,  3, NOW() - INTERVAL 120 DAY),
(3,  4, NOW() - INTERVAL 80 DAY),
(4,  2, NOW() - INTERVAL 70 DAY),
(5,  5, NOW() - INTERVAL 60 DAY),
(6,  6, NOW() - INTERVAL 45 DAY),
(7,  3, NOW() - INTERVAL 40 DAY),
(8,  7, NOW() - INTERVAL 30 DAY),
(9,  8, NOW() - INTERVAL 25 DAY),
(10, 4, NOW() - INTERVAL 20 DAY),
(11, 2, NOW() - INTERVAL 15 DAY),
(12, 5, NOW() - INTERVAL 10 DAY),
(13, 6, NOW() - INTERVAL 5 DAY),
(14, 7, NOW() - INTERVAL 2 DAY);

INSERT INTO sales_order_item (order_id, isbn, quantity, unit_price) VALUES
(1,  '9780140449136', 2, 180.00), (1,  '9780553380163', 1, 200.00),
(2,  '9780714832470', 1, 600.00), (2,  '9789770920025', 3, 120.00),
(3,  '9780199291151', 2, 450.00), (3,  '9780553380163', 2, 200.00),
(4,  '9781426212345', 1, 750.00), (4,  '9780199535569', 1, 220.00),
(5,  '9780553380163', 3, 200.00), (5,  '9780199231898', 1, 520.00),
(6,  '9780500204276', 2, 320.00), (6,  '9789770920001', 1, 260.00),
(7,  '9789770931234', 2, 175.00), (7,  '9780553380163', 1, 200.00),
(8,  '9780199291625', 1, 210.00), (8,  '9789770920025', 2, 120.00),
(9,  '9781426298752', 1, 340.00), (9,  '9789770931241', 2, 140.00),
(10, '9780199291151', 1, 450.00), (10, '9780140455113', 2, 150.00),
(11, '9780714832470', 1, 600.00), (11, '9789770931234', 1, 175.00),
(12, '9780553380163', 2, 200.00), (12, '9781426211980', 1, 280.00),
(13, '9780199231898', 2, 520.00), (13, '9789770920032', 1, 190.00),
(14, '9780140449136', 1, 180.00), (14, '9789770920018', 2, 290.00);

UPDATE sales_order o
SET total_price = (SELECT SUM(i.quantity * i.unit_price)
                   FROM sales_order_item i WHERE i.order_id = o.order_id);

-- Past replenishment orders (some confirmed, some still pending)
INSERT INTO publisher_order (isbn, quantity, order_date, status) VALUES
('9780553380163', 20, NOW() - INTERVAL 100 DAY, 'Confirmed'),
('9780199231898', 20, NOW() - INTERVAL 90 DAY,  'Confirmed'),
('9780553380163', 20, NOW() - INTERVAL 50 DAY,  'Confirmed'),
('9781426211980', 20, NOW() - INTERVAL 8 DAY,   'Pending'),
('9789770920018', 20, NOW() - INTERVAL 2 DAY,   'Pending');
