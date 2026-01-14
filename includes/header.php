<?php
// Шаблон за хедър

if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}

$flashMessage = getMessage();
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($pageTitle); ?> | <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php if (isLoggedIn()): ?>
    <!-- Навигационно меню - показва се само за логнати потребители -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="nav-brand">
                💰 <?php echo APP_NAME; ?>
            </a>
            <ul class="nav-menu">
                <li><a href="index.php">🏠 Начало</a></li>
                <li><a href="transactions.php">💳 Транзакции</a></li>
                <li><a href="categories.php">📁 Категории</a></li>
                <li><a href="reports.php">📊 Отчети</a></li>
                <li class="nav-user">
                    <span>👤 <?php echo htmlspecialchars(getCurrentUsername()); ?></span>
                    <a href="logout.php" class="btn-logout">Изход</a>
                </li>
            </ul>
        </div>
    </nav>
    <?php endif; ?>

    <main class="container">
        <?php if ($flashMessage): ?>
        <!-- Flash съобщение -->
        <div class="alert alert-<?php echo $flashMessage['type']; ?>">
            <?php echo htmlspecialchars($flashMessage['message']); ?>
        </div>
        <?php endif; ?>

