CREATE DATABASE e_ticketing;

USE e_ticketing;

CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(255) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    no_handphone VARCHAR(20) NOT NULL,
    no_ktp VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'customer') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE flights (
    id INT PRIMARY KEY AUTO_INCREMENT,
    flight_name VARCHAR(255) NOT NULL,
    airline_id INT,
    origin INT,
    destination INT,
    departure DATETIME NOT NULL,
    arrival DATETIME NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (airline_id) REFERENCES airlines(id),
    FOREIGN KEY (origin) REFERENCES airports(id),
    FOREIGN KEY (destination) REFERENCES airports(id)
);

CREATE TABLE transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    flight_id INT,
    user_id INT,
    quantity INT NOT NULL DEFAULT 1,
    total_price DECIMAL(10, 2) NOT NULL,
    status ENUM('waiting_payment', 'waiting_approval', 'approved', 'denied', 'cancelled') DEFAULT 'waiting_payment',
    payment_proof_path VARCHAR(255),
    passengers_data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (flight_id) REFERENCES flights(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE airlines (
    id INT PRIMARY KEY AUTO_INCREMENT,
    airline_name VARCHAR(255) NOT NULL,
    airline_code VARCHAR(10) UNIQUE,
    nama_rekening VARCHAR(100),
    no_rekening VARCHAR(50),
    bank_name VARCHAR(100),
    no_handphone VARCHAR(20),
    logo_path VARCHAR(255)
);

CREATE TABLE airports (
    id INT PRIMARY KEY AUTO_INCREMENT,
    airport_name VARCHAR(255) NOT NULL,
    airport_code VARCHAR(5) UNIQUE,
    city VARCHAR(255) NOT NULL
);

CREATE TABLE passengers (
    id INT PRIMARY KEY AUTO_INCREMENT,
    transaction_id INT,
    full_name VARCHAR(255) NOT NULL,
    identity_number VARCHAR(50),
    seat_number VARCHAR(10),
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE
);