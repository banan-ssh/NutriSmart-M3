CREATE TABLE Health_Metrics (
    metric_id INT NOT NULL AUTO_INCREMENT,
    user_id INT NOT NULL,
    weight FLOAT NOT NULL,
    age INT NOT NULL,
    water_intake_ratio FLOAT,
    activity_level VARCHAR(50) NOT NULL,
    exercise_frequency VARCHAR(50) NOT NULL,
    diet_type VARCHAR(50) DEFAULT 'Balanced',
    daily_calories INT,
    protein_g FLOAT,
    carbs_g FLOAT,
    fats_g FLOAT,
    PRIMARY KEY (metric_id),
    FOREIGN KEY (user_id) REFERENCES Users(user_id)
);