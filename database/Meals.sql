CREATE TABLE IF NOT EXISTS Nutritional_Info (
    nutrition_id INT AUTO_INCREMENT PRIMARY KEY,
    meal_id INT NOT NULL,
    calories INT NOT NULL,
    protein DECIMAL(5,2) NOT NULL,
    carbs DECIMAL(5,2) NOT NULL,
    fats DECIMAL(5,2) NOT NULL,
    CONSTRAINT fk_nutrition_meal
        FOREIGN KEY (meal_id) REFERENCES Meals(meal_id)
        ON DELETE CASCADE
);

INSERT INTO Nutritional_Info (meal_id, calories, protein, carbs, fats) VALUES
(1, 520, 48.0, 35.0, 16.0),
(2, 610, 46.0, 32.0, 28.0),
(3, 560, 42.0, 12.0, 34.0),
(4, 440, 20.0, 58.0, 13.0);
