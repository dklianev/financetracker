-- Схема на базата данни

CREATE DATABASE IF NOT EXISTS finance_tracker 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE finance_tracker;

-- Таблица с потребители
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Таблица с категории
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    icon VARCHAR(50) DEFAULT '💰',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Таблица с транзакции
CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    amount DECIMAL(10, 2) NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    description VARCHAR(255),
    transaction_date DATE NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Тестови данни

-- Демо потребител (парола: 123456)
INSERT INTO users (username, email, password, full_name) VALUES
('demo', 'demo@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Демо Потребител');

-- Примерни категории
INSERT INTO categories (user_id, name, type, icon) VALUES
(1, 'Заплата', 'income', '💵'),
(1, 'Бонус', 'income', '🎁'),
(1, 'Фрийланс', 'income', '💻'),
(1, 'Храна', 'expense', '🍕'),
(1, 'Транспорт', 'expense', '🚗'),
(1, 'Сметки', 'expense', '📄'),
(1, 'Забавление', 'expense', '🎬'),
(1, 'Здраве', 'expense', '💊'),
(1, 'Дрехи', 'expense', '👕'),
(1, 'Други', 'expense', '📦');

-- Примерни транзакции
INSERT INTO transactions (user_id, category_id, amount, type, description, transaction_date) VALUES
(1, 1, 2500.00, 'income', 'Месечна заплата', CURDATE()),
(1, 4, 150.00, 'expense', 'Хранителни продукти', CURDATE()),
(1, 5, 50.00, 'expense', 'Бензин', DATE_SUB(CURDATE(), INTERVAL 1 DAY)),
(1, 6, 120.00, 'expense', 'Ток и вода', DATE_SUB(CURDATE(), INTERVAL 2 DAY)),
(1, 7, 80.00, 'expense', 'Кино и вечеря', DATE_SUB(CURDATE(), INTERVAL 3 DAY));

