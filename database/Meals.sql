CREATE TABLE IF NOT EXISTS MEALS (
    meal_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(50),
    diet_type VARCHAR(50),
    image_url VARCHAR(255)
);

INSERT INTO MEALS
(name, description, price, category, diet_type)
VALUES
('Chicken Meal', 'Grilled chicken meal', 6.50, 'Lunch', 'High-Protein'),
('Beef Meal', 'Healthy beef meal', 7.50, 'Lunch', 'High-Protein'),
('Salmon Meal', 'Fresh salmon meal', 8.50, 'Dinner', 'Low-Carb'),
('Vegetarian Meal', 'Healthy vegetable meal', 5.50, 'Lunch', 'Vegetarian');
