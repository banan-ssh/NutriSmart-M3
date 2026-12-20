CREATE TABLE IF NOT EXISTS Meals (
    meal_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    price DECIMAL(10,2) NOT NULL,
    category VARCHAR(50),
    diet_type VARCHAR(50),
    image_url VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS Nutritional_Info (
    info_id INT AUTO_INCREMENT PRIMARY KEY,
    meal_id INT NOT NULL UNIQUE,
    calories INT,
    protein DECIMAL(8,2),
    carbs DECIMAL(8,2),
    fats DECIMAL(8,2),
    FOREIGN KEY (meal_id) REFERENCES Meals(meal_id)
);

INSERT INTO Meals
(name, description, price, category, diet_type)
VALUES
('Chicken Meal', 'Grilled chicken meal', 6.50, 'Lunch', 'High Protein'),
('Beef Meal', 'Healthy beef meal', 7.50, 'Lunch', 'High Protein'),
('Salmon Meal', 'Fresh salmon meal', 8.50, 'Dinner', 'Low Carb'),
('Vegetarian Meal', 'Healthy vegetable meal', 5.50, 'Lunch', 'Vegetarian');

INSERT INTO Nutritional_Info
(meal_id, calories, protein, carbs, fats)
VALUES
(1, 450, 40, 35, 15),
(2, 520, 38, 45, 20),
(3, 480, 42, 25, 22),
(4, 350, 15, 50, 10);
