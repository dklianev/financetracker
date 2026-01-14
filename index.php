<?php
// Начална страница - табло

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$userId = getCurrentUserId();
$currentMonth = date('Y-m');

// Месечна статистика
$totalIncome = getTotalIncome($db, $userId, $currentMonth);
$totalExpense = getTotalExpense($db, $userId, $currentMonth);
$balance = $totalIncome - $totalExpense;
$totalBalance = getBalance($db, $userId);

// Последни транзакции
$stmt = $db->prepare("
    SELECT t.*, c.name as category_name, c.icon as category_icon 
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = ? 
    ORDER BY t.transaction_date DESC, t.id DESC 
    LIMIT 5
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$recentTransactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Разходи по категории
$stmt = $db->prepare("
    SELECT c.name, c.icon, SUM(t.amount) as total 
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = ? AND t.type = 'expense' 
    AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?
    GROUP BY c.id 
    ORDER BY total DESC 
    LIMIT 5
");
$stmt->bind_param("is", $userId, $currentMonth);
$stmt->execute();
$expensesByCategory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$pageTitle = "Начало";
require_once 'includes/header.php';
?>

<div class="dashboard">
    <h1>Добре дошли, <?php echo htmlspecialchars(getCurrentUsername()); ?>! 👋</h1>
    <p class="subtitle">Ето обобщение на вашите финанси за <?php echo getMonthName(date('n')); ?> <?php echo date('Y'); ?></p>
    
    <!-- Статистически карти -->
    <div class="stats-grid">
        <div class="stat-card income">
            <div class="stat-icon">📈</div>
            <div class="stat-info">
                <h3>Приходи този месец</h3>
                <p class="stat-amount"><?php echo formatMoney($totalIncome); ?></p>
            </div>
        </div>
        
        <div class="stat-card expense">
            <div class="stat-icon">📉</div>
            <div class="stat-info">
                <h3>Разходи този месец</h3>
                <p class="stat-amount"><?php echo formatMoney($totalExpense); ?></p>
            </div>
        </div>
        
        <div class="stat-card <?php echo $balance >= 0 ? 'positive' : 'negative'; ?>">
            <div class="stat-icon"><?php echo $balance >= 0 ? '✅' : '⚠️'; ?></div>
            <div class="stat-info">
                <h3>Баланс този месец</h3>
                <p class="stat-amount"><?php echo formatMoney($balance); ?></p>
            </div>
        </div>
        
        <div class="stat-card total">
            <div class="stat-icon">💰</div>
            <div class="stat-info">
                <h3>Общ баланс</h3>
                <p class="stat-amount"><?php echo formatMoney($totalBalance); ?></p>
            </div>
        </div>
    </div>
    
    <!-- Бързи действия -->
    <div class="quick-actions">
        <a href="transactions.php?action=add&type=income" class="btn btn-success">
            ➕ Добави приход
        </a>
        <a href="transactions.php?action=add&type=expense" class="btn btn-danger">
            ➖ Добави разход
        </a>
    </div>
</div>

<div class="dashboard-grid">
    <!-- Последни транзакции -->
    <div class="card">
        <div class="card-header">
            <h2>📋 Последни транзакции</h2>
            <a href="transactions.php" class="btn btn-small">Виж всички</a>
        </div>
        <div class="card-body">
            <?php if (empty($recentTransactions)): ?>
            <p class="empty-message">Няма транзакции. <a href="transactions.php?action=add">Добавете първата!</a></p>
            <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Дата</th>
                        <th>Категория</th>
                        <th>Описание</th>
                        <th>Сума</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentTransactions as $transaction): ?>
                    <tr>
                        <td><?php echo formatDate($transaction['transaction_date']); ?></td>
                        <td>
                            <span class="category-badge">
                                <?php echo $transaction['category_icon']; ?> 
                                <?php echo htmlspecialchars($transaction['category_name']); ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($transaction['description'] ?: '-'); ?></td>
                        <td class="<?php echo $transaction['type']; ?>-text">
                            <?php echo $transaction['type'] === 'income' ? '+' : '-'; ?>
                            <?php echo formatMoney($transaction['amount']); ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Разходи по категории -->
    <div class="card">
        <div class="card-header">
            <h2>📊 Разходи по категории</h2>
        </div>
        <div class="card-body">
            <?php if (empty($expensesByCategory)): ?>
            <p class="empty-message">Няма разходи този месец.</p>
            <?php else: ?>
            <div class="category-list">
                <?php 
                $maxExpense = $expensesByCategory[0]['total'] ?? 1;
                foreach ($expensesByCategory as $category): 
                    $percentage = ($category['total'] / $totalExpense) * 100;
                    $barWidth = ($category['total'] / $maxExpense) * 100;
                ?>
                <div class="category-item">
                    <div class="category-info">
                        <span class="category-name">
                            <?php echo $category['icon']; ?> 
                            <?php echo htmlspecialchars($category['name']); ?>
                        </span>
                        <span class="category-amount"><?php echo formatMoney($category['total']); ?></span>
                    </div>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $barWidth; ?>%"></div>
                    </div>
                    <span class="category-percent"><?php echo number_format($percentage, 1); ?>%</span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

