-- Online Clothing Shop Management System - Database
-- Import this file in phpMyAdmin (it creates the database for you).

CREATE DATABASE IF NOT EXISTS clothing_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clothing_shop;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, payments, order_details, orders, products, categories, customers, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    user_id  INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(100) NOT NULL,
    role     VARCHAR(20)  NOT NULL DEFAULT 'customer'
) ENGINE=InnoDB;

CREATE TABLE customers (
    customer_id   INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL,
    email         VARCHAR(100) NOT NULL UNIQUE,
    phone         VARCHAR(20),
    address       VARCHAR(255),
    CONSTRAINT fk_customers_user FOREIGN KEY (user_id) REFERENCES users(user_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
    category_id   INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL UNIQUE,
    description   VARCHAR(255)
) ENGINE=InnoDB;

CREATE TABLE products (
    product_id   INT AUTO_INCREMENT PRIMARY KEY,
    category_id  INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    price        DECIMAL(10,2) NOT NULL,
    stock        INT NOT NULL DEFAULT 0,
    size         VARCHAR(20),
    color        VARCHAR(30),
    description  VARCHAR(255),
    CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(category_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
    order_id     INT AUTO_INCREMENT PRIMARY KEY,
    customer_id  INT NOT NULL,
    order_date   DATE NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status       VARCHAR(30) NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_details (
    order_detail_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id        INT NOT NULL,
    product_id      INT NOT NULL,
    quantity        INT NOT NULL,
    unit_price      DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) NOT NULL,
    CONSTRAINT fk_details_order FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_details_product FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE payments (
    payment_id     INT AUTO_INCREMENT PRIMARY KEY,
    order_id       INT NOT NULL UNIQUE,
    payment_method VARCHAR(30) NOT NULL,
    payment_date   DATE NOT NULL,
    amount         DECIMAL(10,2) NOT NULL,
    payment_status VARCHAR(20) NOT NULL DEFAULT 'Pending',
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(order_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE reviews (
    review_id   INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    product_id  INT NOT NULL,
    rating      INT NOT NULL,
    comment     VARCHAR(255),
    review_date DATE NOT NULL,
    UNIQUE KEY uq_review (customer_id, product_id),
    CONSTRAINT fk_reviews_customer FOREIGN KEY (customer_id) REFERENCES customers(customer_id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(product_id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------
-- Sample data. Both accounts below use the password:  password
-- (stored as a secure bcrypt hash, never as plain text)
-- ---------------------------------------------------------------
INSERT INTO users (user_id, username, password, role) VALUES
(1, 'admin',     '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
(2, 'customer1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO customers (customer_id, user_id, customer_name, email, phone, address) VALUES
(1, 2, 'Demo Customer', 'customer1@example.com', '01700000000', '123 Sample Road, Dhaka');

INSERT INTO categories (category_id, category_name, description) VALUES
(1, 'Men',         'Shirts, jeans and jackets for men'),
(2, 'Women',       'Dresses, jeans and knitwear for women'),
(3, 'Kids',        'Comfortable clothes for children'),
(4, 'Accessories', 'Caps, belts, scarves and more');

INSERT INTO products (product_id, category_id, product_name, price, stock, size, color, description) VALUES
(1,  1, 'Classic White T-Shirt',   19.99, 50, 'M',         'White',  '100% cotton crew-neck t-shirt, soft and breathable.'),
(2,  1, 'Slim Fit Denim Jeans',    44.99, 30, '32',        'Blue',   'Stretch denim jeans with a modern slim fit.'),
(3,  1, 'Cotton Polo Shirt',       27.50, 40, 'L',         'Navy',   'Smart casual polo shirt for everyday wear.'),
(4,  2, 'Floral Summer Dress',     39.99, 25, 'M',         'Pink',   'Light knee-length dress with a floral print.'),
(5,  1, 'Winter Hooded Jacket',    49.99, 20, 'L',         'Black',  'Warm padded jacket with a detachable hood.'),
(6,  2, 'High-Waist Skinny Jeans', 42.00, 35, 'S',         'Black',  'Comfortable high-waist skinny fit jeans.'),
(7,  2, 'Knit Cardigan',           34.50, 18, 'M',         'Beige',  'Soft knitted cardigan, perfect for layering.'),
(8,  3, 'Kids Cartoon T-Shirt',    14.99, 60, 'S',         'Yellow', 'Fun printed t-shirt made from gentle cotton.'),
(9,  3, 'Kids Denim Shorts',       16.50, 45, 'M',         'Blue',   'Durable denim shorts with an elastic waist.'),
(10, 4, 'Baseball Cap',            12.00, 70, 'Free Size', 'Black',  'Adjustable cotton baseball cap.'),
(11, 4, 'Leather Belt',            18.75, 55, 'M',         'Brown',  'Genuine leather belt with a metal buckle.'),
(12, 4, 'Wool Winter Scarf',       15.99, 40, 'Free Size', 'Gray',   'Thick wool scarf to keep you warm.');

INSERT INTO orders (order_id, customer_id, order_date, total_amount, status) VALUES
(1, 1, CURDATE(), 89.97, 'Delivered');

INSERT INTO order_details (order_id, product_id, quantity, unit_price, subtotal) VALUES
(1, 1, 2, 19.99, 39.98),
(1, 5, 1, 49.99, 49.99);

INSERT INTO payments (order_id, payment_method, payment_date, amount, payment_status) VALUES
(1, 'Credit/Debit Card', CURDATE(), 89.97, 'Paid');

INSERT INTO reviews (customer_id, product_id, rating, comment, review_date) VALUES
(1, 1, 5, 'Very soft and fits perfectly. Great quality!', CURDATE());
