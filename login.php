<?php
// Страница за вход

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

redirectIfLoggedIn();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $username = isset($_POST['username']) ? sanitize($_POST['username']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    
    if (empty($username) || empty($password)) {
        $error = "Моля, попълнете всички полета";
    } else {
        $stmt = $db->prepare("SELECT id, username, password, full_name FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if (verifyPassword($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['full_name'] = $user['full_name'];
                
                setMessage("Добре дошли, " . $user['username'] . "!", "success");
                header("Location: index.php");
                exit();
            } else {
                $error = "Грешна парола";
            }
        } else {
            $error = "Потребителят не съществува";
        }
    }
}

$pageTitle = "Вход";
$flashMessage = getMessage();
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
        <h2>Вход в системата</h2>
        
        <?php if ($flashMessage): ?>
        <div class="alert alert-<?php echo $flashMessage['type']; ?>">
            <?php echo htmlspecialchars($flashMessage['message']); ?>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-error">
            <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Потребителско име или имейл</label>
                <input type="text" id="username" name="username" class="form-control" 
                       value="<?php echo htmlspecialchars($username ?? ''); ?>" required>
            </div>
            
            <div class="form-group">
                <label for="password">Парола</label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Вход</button>
        </form>
        
        <p class="auth-link">
            Нямате акаунт? <a href="register.php">Регистрирайте се</a>
        </p>
    </div>
</body>
</html>

