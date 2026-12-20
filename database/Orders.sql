
CREATE TABLE IF NOT EXISTS Orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_amount DECIMAL(10,2) NOT NULL,
    status ENUM('Pending', 'Preparing', 'Delivered', 'Cancelled')
        DEFAULT 'Pending',
    delivery_address TEXT,
    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);
