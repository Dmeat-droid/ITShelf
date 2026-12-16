CREATE DATABASE IF NOT EXISTS db_perpustakaan
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE db_perpustakaan;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'staff', 'admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (username, password, role)
VALUES ('admin', '$2y$12$4zar9SMx2gvMpvmyZG/TIOfOXHwU8YO4bmKm8lAX6U9abORRjh9Z.', 'admin');

CREATE TABLE genres (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    author VARCHAR(100) NOT NULL,
    publication_year INT NOT NULL,
    genre_id INT NOT NULL,
    img_link TEXT NOT NULL,
    stock INT NOT NULL DEFAULT 1,
    synopsis TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE RESTRICT
);

CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE borrowings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    user_id INT NOT NULL,
    borrow_date DATE NOT NULL,
    return_date DATE NOT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Sample genres
INSERT INTO genres (id, name) VALUES
(1, 'Technology'),
(2, 'Fiction'),
(3, 'Non-Fiction'),
(4, 'Science'),
(5, 'History'),
(6, 'Biography'),
(7, 'Self-Improvement'),
(8, 'Business & Economics'),
(9, 'Fantasy'),
(10, 'Mystery & Thriller');

-- Sample books
INSERT INTO books (title, author, publication_year, genre_id, img_link, stock, synopsis) VALUES
(
    'Clean Code',
    'Robert C. Martin',
    2008,
    1, -- Technology
    'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR0Q2MpZXoNw93-ozl7z0P3AsWFNiIY177ArSlbaDGCUF4O9aPXt0pLQnM&s=10',
    5,
    'Panduan praktik terbaik menulis kode yang bersih, mudah dibaca, dan mudah dipelihara.'
),
(
    'Laskar Pelangi',
    'Andrea Hirata',
    2005,
    2, -- Fiction
    'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcTM8joseg3BAMnVwEg0X5gV6E2zCQ-8RK6WQ6m2-_NAtw&s=10',
    3,
    'Kisah perjuangan sepuluh anak dari keluarga miskin di Belitung dalam menggapai pendidikan dan mimpi mereka.'
),
(
    'Atomic Habits',
    'James Clear',
    2018,
    7, -- Self-Improvement
    'https://m.media-amazon.com/images/I/8106lPWfXpL._AC_UF1000,1000_QL80_.jpg',
    6,
    'Panduan praktis membangun kebiasaan baik dan menghilangkan kebiasaan buruk melalui perubahan kecil yang konsisten.'
);