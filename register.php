<?php
// Страница за регистрация

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

redirectIfLoggedIn();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
    $email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';
    $fullName = isset($_POST['full_name']) ? sanitize($_POST['full_name']) : '';
    
    // Валидация
    if (empty($username)) {
        $errors[] = "Потребителското име е задължително";
    } elseif (strlen($username) < 3) {
        $errors[] = "Потребителското име трябва да е поне 3 символа";
    }
    
    if (empty($email)) {
        $errors[] = "Имейлът е задължителен";
    } elseif (!validateEmail($email)) {
        $errors[] = "Невалиден имейл адрес";
    }
    
    if (empty($password)) {
        $errors[] = "Паролата е задължителна";
    } elseif (strlen($password) < 6) {
        $errors[] = "Паролата трябва да е поне 6 символа";
    }
    
    if ($password !== $confirmPassword) {
        $errors[] = "Паролите не съвпадат";
    }
    
    // Проверка дали потребителят съществува
    if (empty($errors)) {
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "Потребителското име или имейл вече съществува";
        }
    }
    
    // Създаване на потребител
    if (empty($errors)) {
        $hashedPassword = hashPassword($password);
        
        $stmt = $db->prepare("INSERT INTO users (username, email, password, full_name) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $username, $email, $hashedPassword, $fullName);
        
        if ($stmt->execute()) {
            $newUserId = $db->insert_id;
            
            // Категории по подразбиране за нов потребител
            $defaultCategories = [
                ['Заплата', 'income', '💵'],
                ['Други приходи', 'income', '💰'],
                ['Храна', 'expense', '🍕'],
                ['Транспорт', 'expense', '🚗'],
                ['Сметки', 'expense', '📄'],
                ['Забавление', 'expense', '🎬'],
                ['Здраве', 'expense', '💊'],
                ['Други разходи', 'expense', '📦']
            ];
            
            $catStmt = $db->prepare("INSERT INTO categories (user_id, name, type, icon) VALUES (?, ?, ?, ?)");
            foreach ($defaultCategories as $cat) {
                $catStmt->bind_param("isss", $newUserId, $cat[0], $cat[1], $cat[2]);
                $catStmt->execute();
            }
            
            setMessage("Регистрацията е успешна! Можете да влезете в системата.", "success");
            header("Location: login.php");
            exit();
        } else {
            $errors[] = "Грешка при създаване на акаунта. Моля, опитайте отново.";
        }
    }
}

$pageTitle = "Регистрация";
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="auth-container">
        <h1>💰 <?php echo APP_NAME; ?></h1>
        <h2>Регистрация</h2>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="registerForm" onsubmit="return validateRegisterForm()">
            <div class="form-group">
                <label for="username">Потребителско име *</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="email">Имейл адрес *</label>
                <input type="email" id="email" name="email" class="form-control" 
                       value="<?php echo htmlspecialchars($email ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="full_name">Пълно име</label>
                <input type="text" id="full_name" name="full_name" class="form-control" 
                       value="<?php echo htmlspecialchars($fullName ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Парола *</label>
                <input type="password" id="password" name="password" class="form-control" required>
                <small>Минимум 6 символа</small>
            </div>
            
            <div class="form-group">
                <label for="confirm_password">Потвърди парола *</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Регистрация</button>
        </form>
        
        <p class="auth-link">
            Вече имате акаунт? <a href="login.php">Влезте тук</a>
        </p>
    </div>
    
    <script src="assets/js/script.js"></script>
</body>
</html>

