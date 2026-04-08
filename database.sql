-- Library Management System Database

CREATE DATABASE IF NOT EXISTS library_management;
USE library_management;

-- Users table for login
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user (password: admin)
-- Password is hashed using PHP password_hash() function
-- On first login with plain 'admin', it will auto-update to hashed version
INSERT INTO users (username, password) VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Category table
CREATE TABLE IF NOT EXISTS category (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL,
    status VARCHAR(20) DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data for category
INSERT INTO category (category_name, status) VALUES 
('Java', 'Active'),
('C#', 'Active');

-- Author table
CREATE TABLE IF NOT EXISTS author (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data for author
INSERT INTO author (name, address, phone) VALUES 
('Jess', 'India', '324324');

-- Publisher table
CREATE TABLE IF NOT EXISTS publisher (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data for publisher
INSERT INTO publisher (name, address, phone) VALUES 
('Yathu', 'India', '213123');

-- Book table
CREATE TABLE IF NOT EXISTS book (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_name VARCHAR(200) NOT NULL,
    category_id INT,
    author_id INT,
    publisher_id INT,
    contents TEXT,
    no_of_pages INT,
    edition INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES category(id),
    FOREIGN KEY (author_id) REFERENCES author(id),
    FOREIGN KEY (publisher_id) REFERENCES publisher(id)
);

-- Sample data for book
INSERT INTO book (book_name, category_id, author_id, publisher_id, contents, no_of_pages, edition) VALUES 
('JavaCockBook', 1, 1, 1, 'dsf', 1000, 1);

-- Member table
CREATE TABLE IF NOT EXISTS member (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Sample data for member
INSERT INTO member (name, address, phone) VALUES 
('Ravi', 'India', '324324');

-- Issue Book table
CREATE TABLE IF NOT EXISTS issue_book (
    id INT AUTO_INCREMENT PRIMARY KEY,
    member_id INT,
    book_id INT,
    issue_date DATE,
    return_date DATE,
    returned BOOLEAN DEFAULT FALSE,
    actual_return_date DATE NULL,
    fine DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (member_id) REFERENCES member(id),
    FOREIGN KEY (book_id) REFERENCES book(id)
);

-- Sample data for issue book
INSERT INTO issue_book (member_id, book_id, issue_date, return_date) VALUES 
(1, 1, '2019-07-22', '2019-07-24');
