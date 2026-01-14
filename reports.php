<?php
// Страница с отчети

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$userId = getCurrentUserId();
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$selectedYear = (int)substr($selectedMonth, 0, 4);
$selectedMonthNum = (int)substr($selectedMonth, 5, 2);

// Статистика за избрания месец
$totalIncome = getTotalIncome($db, $userId, $selectedMonth);
$totalExpense = getTotalExpense($db, $userId, $selectedMonth);
$balance = $totalIncome - $totalExpense;

// Разходи по категории
$stmt = $db->prepare("
    SELECT c.name, c.icon, SUM(t.amount) as total,
           COUNT(t.id) as transaction_count
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = ? AND t.type = 'expense' 
    AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?
    GROUP BY c.id 
    ORDER BY total DESC
");
$stmt->bind_param("is", $userId, $selectedMonth);
$stmt->execute();
$expensesByCategory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Приходи по категории
$stmt = $db->prepare("
    SELECT c.name, c.icon, SUM(t.amount) as total,
           COUNT(t.id) as transaction_count
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = ? AND t.type = 'income' 
    AND DATE_FORMAT(t.transaction_date, '%Y-%m') = ?
    GROUP BY c.id 
    ORDER BY total DESC
");
$stmt->bind_param("is", $userId, $selectedMonth);
$stmt->execute();
$incomeByCategory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Дневна статистика
$stmt = $db->prepare("
    SELECT 
        DATE(transaction_date) as date,
        SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END) as income,
        SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END) as expense
    FROM transactions 
    WHERE user_id = ? AND DATE_FORMAT(transaction_date, '%Y-%m') = ?
    GROUP BY DATE(transaction_date)
    ORDER BY date
");
$stmt->bind_param("is", $userId, $selectedMonth);
$stmt->execute();
$dailyStats = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Сравнение с предишния месец
$prevMonth = date('Y-m', strtotime($selectedMonth . '-01 -1 month'));
$prevIncome = getTotalIncome($db, $userId, $prevMonth);
$prevExpense = getTotalExpense($db, $userId, $prevMonth);

// Изчисляване на процентни промени
$incomeChange = $prevIncome > 0 ? (($totalIncome - $prevIncome) / $prevIncome) * 100 : 0;
$expenseChange = $prevExpense > 0 ? (($totalExpense - $prevExpense) / $prevExpense) * 100 : 0;

$pageTitle = "Отчети";
require_once 'includes/header.php';
?>

<div class="page-header">
    <h1>📊 Отчети</h1>
    
    <!-- Избор на месец -->
    <form method="GET" class="month-selector">
        <label for="month">Месец:</label>
        <input type="month" name="month" id="month" class="form-control" 
               value="<?php echo $selectedMonth; ?>"
               onchange="this.form.submit()">
    </form>
</div>

<!-- Обобщение -->
<div class="report-summary">
    <h2>📅 <?php echo getMonthName($selectedMonthNum); ?> <?php echo $selectedYear; ?></h2>
    
    <div class="stats-grid">
        <div class="stat-card income">
            <div class="stat-icon">📈</div>
            <div class="stat-info">
                <h3>Приходи</h3>
                <p class="stat-amount"><?php echo formatMoney($totalIncome); ?></p>
                <?php if ($incomeChange != 0): ?>
                <p class="stat-change <?php echo $incomeChange >= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo $incomeChange >= 0 ? '↑' : '↓'; ?>
                    <?php echo abs(round($incomeChange, 1)); ?>% от предишния месец
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="stat-card expense">
            <div class="stat-icon">📉</div>
            <div class="stat-info">
                <h3>Разходи</h3>
                <p class="stat-amount"><?php echo formatMoney($totalExpense); ?></p>
                <?php if ($expenseChange != 0): ?>
                <p class="stat-change <?php echo $expenseChange <= 0 ? 'positive' : 'negative'; ?>">
                    <?php echo $expenseChange >= 0 ? '↑' : '↓'; ?>
                    <?php echo abs(round($expenseChange, 1)); ?>% от предишния месец
                </p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="stat-card <?php echo $balance >= 0 ? 'positive' : 'negative'; ?>">
            <div class="stat-icon"><?php echo $balance >= 0 ? '✅' : '⚠️'; ?></div>
            <div class="stat-info">
                <h3>Баланс</h3>
                <p class="stat-amount"><?php echo formatMoney($balance); ?></p>
                <p class="stat-note">
                    <?php echo $balance >= 0 ? 'Спестявате!' : 'Харчите повече отколкото печелите'; ?>
                </p>
            </div>
        </div>
    </div>
</div>

<div class="reports-grid">
    <!-- Разходи по категории -->
    <div class="card">
        <div class="card-header">
            <h2>📉 Разходи по категории</h2>
        </div>
        <div class="card-body">
            <?php if (empty($expensesByCategory)): ?>
            <p class="empty-message">Няма разходи за този месец</p>
            <?php else: ?>
            <div class="category-breakdown">
                <?php 
                $maxExpense = $expensesByCategory[0]['total'] ?? 1;
                foreach ($expensesByCategory as $cat): 
                    $percentage = $totalExpense > 0 ? ($cat['total'] / $totalExpense) * 100 : 0;
                    $barWidth = ($cat['total'] / $maxExpense) * 100;
                ?>
                <div class="breakdown-item">
                    <div class="breakdown-header">
                        <span class="breakdown-name">
                            <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                        </span>
                        <span class="breakdown-amount"><?php echo formatMoney($cat['total']); ?></span>
                    </div>
                    <div class="breakdown-bar">
                        <div class="breakdown-fill expense" style="width: <?php echo $barWidth; ?>%"></div>
                    </div>
                    <div class="breakdown-footer">
                        <span><?php echo $cat['transaction_count']; ?> транзакции</span>
                        <span><?php echo number_format($percentage, 1); ?>%</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Приходи по категории -->
    <div class="card">
        <div class="card-header">
            <h2>📈 Приходи по категории</h2>
        </div>
        <div class="card-body">
            <?php if (empty($incomeByCategory)): ?>
            <p class="empty-message">Няма приходи за този месец</p>
            <?php else: ?>
            <div class="category-breakdown">
                <?php 
                $maxIncome = $incomeByCategory[0]['total'] ?? 1;
                foreach ($incomeByCategory as $cat): 
                    $percentage = $totalIncome > 0 ? ($cat['total'] / $totalIncome) * 100 : 0;
                    $barWidth = ($cat['total'] / $maxIncome) * 100;
                ?>
                <div class="breakdown-item">
                    <div class="breakdown-header">
                        <span class="breakdown-name">
                            <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                        </span>
                        <span class="breakdown-amount"><?php echo formatMoney($cat['total']); ?></span>
                    </div>
                    <div class="breakdown-bar">
                        <div class="breakdown-fill income" style="width: <?php echo $barWidth; ?>%"></div>
                    </div>
                    <div class="breakdown-footer">
                        <span><?php echo $cat['transaction_count']; ?> транзакции</span>
                        <span><?php echo number_format($percentage, 1); ?>%</span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Дневна статистика -->
<div class="card">
    <div class="card-header">
        <h2>📆 Дневна статистика</h2>
    </div>
    <div class="card-body">
        <?php if (empty($dailyStats)): ?>
        <p class="empty-message">Няма данни за този месец</p>
        <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Приходи</th>
                    <th>Разходи</th>
                    <th>Баланс</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $runningBalance = 0;
                foreach ($dailyStats as $day): 
                    $dayBalance = $day['income'] - $day['expense'];
                    $runningBalance += $dayBalance;
                ?>
                <tr>
                    <td><?php echo formatDate($day['date']); ?></td>
                    <td class="income-text">
                        <?php echo $day['income'] > 0 ? '+' . formatMoney($day['income']) : '-'; ?>
                    </td>
                    <td class="expense-text">
                        <?php echo $day['expense'] > 0 ? '-' . formatMoney($day['expense']) : '-'; ?>
                    </td>
                    <td class="<?php echo $dayBalance >= 0 ? 'income-text' : 'expense-text'; ?>">
                        <?php echo formatMoney($dayBalance); ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th>Общо:</th>
                    <th class="income-text"><?php echo formatMoney($totalIncome); ?></th>
                    <th class="expense-text"><?php echo formatMoney($totalExpense); ?></th>
                    <th class="<?php echo $balance >= 0 ? 'income-text' : 'expense-text'; ?>">
                        <?php echo formatMoney($balance); ?>
                    </th>
                </tr>
            </tfoot>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>

