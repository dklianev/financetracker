<?php
// Транзакции - CRUD операции

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$userId = getCurrentUserId();
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$transactionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Добавяне на нова транзакция
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $categoryId = (int)$_POST['category_id'];
    $amount = (float)$_POST['amount'];
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    $transactionDate = $_POST['transaction_date'];
    
    if ($amount <= 0) {
        setMessage("Сумата трябва да е положително число", "error");
    } elseif (empty($transactionDate)) {
        setMessage("Датата е задължителна", "error");
    } else {
        // Проверка дали категорията принадлежи на потребителя
        $stmt = $db->prepare("SELECT id FROM categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $categoryId, $userId);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows === 1) {
            $stmt = $db->prepare("INSERT INTO transactions (user_id, category_id, amount, type, description, transaction_date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("iidsss", $userId, $categoryId, $amount, $type, $description, $transactionDate);
            
            if ($stmt->execute()) {
                setMessage("Транзакцията е добавена успешно!", "success");
                header("Location: transactions.php");
                exit();
            } else {
                setMessage("Грешка при добавяне на транзакцията", "error");
            }
        } else {
            setMessage("Невалидна категория", "error");
        }
    }
}

// РЕДАКТИРАНЕ на транзакция
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit' && $transactionId > 0) {
    $categoryId = (int)$_POST['category_id'];
    $amount = (float)$_POST['amount'];
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $description = isset($_POST['description']) ? sanitize($_POST['description']) : '';
    $transactionDate = $_POST['transaction_date'];
    
    // Проверяваме дали транзакцията принадлежи на потребителя
    $stmt = $db->prepare("UPDATE transactions SET category_id = ?, amount = ?, type = ?, description = ?, transaction_date = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("idsssis", $categoryId, $amount, $type, $description, $transactionDate, $transactionId, $userId);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        setMessage("Транзакцията е обновена успешно!", "success");
        header("Location: transactions.php");
        exit();
    } else {
        setMessage("Грешка при обновяване или нямате права", "error");
    }
}

// ИЗТРИВАНЕ на транзакция
if ($action === 'delete' && $transactionId > 0) {
    $stmt = $db->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $transactionId, $userId);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        setMessage("Транзакцията е изтрита!", "success");
    } else {
        setMessage("Грешка при изтриване или нямате права", "error");
    }
    header("Location: transactions.php");
    exit();
}

// Вземане на категориите
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY type, name");
$stmt->bind_param("i", $userId);
$stmt->execute();
$categories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Групираме категориите по тип (приходи и разходи)
$incomeCategories = [];
$expenseCategories = [];
foreach ($categories as $cat) {
    if ($cat['type'] === 'income') {
        $incomeCategories[] = $cat;
    } else {
        $expenseCategories[] = $cat;
    }
}

// Вземаме данните на транзакцията за редактиране
$editTransaction = null;
if ($action === 'edit' && $transactionId > 0) {
    $stmt = $db->prepare("SELECT * FROM transactions WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $transactionId, $userId);
    $stmt->execute();
    $editTransaction = $stmt->get_result()->fetch_assoc();
    
    if (!$editTransaction) {
        setMessage("Транзакцията не е намерена", "error");
        header("Location: transactions.php");
        exit();
    }
}

// Филтри
$filterType = isset($_GET['filter_type']) ? $_GET['filter_type'] : '';
$filterMonth = isset($_GET['filter_month']) ? $_GET['filter_month'] : '';

// Вземаме транзакциите с JOIN към категориите
$stmt = $db->prepare("
    SELECT t.*, c.name as category_name, c.icon as category_icon 
    FROM transactions t 
    JOIN categories c ON t.category_id = c.id 
    WHERE t.user_id = ?
    ORDER BY t.transaction_date DESC, t.id DESC
");
$stmt->bind_param("i", $userId);
$stmt->execute();
$allTransactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Филтрираме резултатите в PHP (по-просто за разбиране)
$transactions = [];
foreach ($allTransactions as $t) {
    // Филтър по тип
    if ($filterType !== '' && $t['type'] !== $filterType) {
        continue;
    }
    // Филтър по месец
    if ($filterMonth !== '' && substr($t['transaction_date'], 0, 7) !== $filterMonth) {
        continue;
    }
    $transactions[] = $t;
}

$pageTitle = "Транзакции";
require_once 'includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <div class="card-header">
        <h2><?php echo $action === 'add' ? '➕ Нова транзакция' : '✏️ Редактиране на транзакция'; ?></h2>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <div class="form-row">
                <div class="form-group">
                    <label for="type">Тип</label>
                    <select name="type" id="type" class="form-control" required onchange="updateCategories()">
                        <option value="expense" <?php echo (($editTransaction['type'] ?? $_GET['type'] ?? '') === 'expense') ? 'selected' : ''; ?>>
                            Разход
                        </option>
                        <option value="income" <?php echo (($editTransaction['type'] ?? $_GET['type'] ?? '') === 'income') ? 'selected' : ''; ?>>
                            Приход
                        </option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="amount">Сума (лв.)</label>
                    <input type="number" name="amount" id="amount" class="form-control" 
                           step="0.01" min="0.01" required
                           value="<?php echo $editTransaction['amount'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="transaction_date">Дата</label>
                    <input type="date" name="transaction_date" id="transaction_date" class="form-control" required
                           value="<?php echo $editTransaction['transaction_date'] ?? date('Y-m-d'); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="category_id">Категория</label>
                <select name="category_id" id="category_id" class="form-control" required>
                    <optgroup label="📈 Приходи" id="income-categories">
                        <?php foreach ($incomeCategories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" data-type="income"
                                <?php echo (($editTransaction['category_id'] ?? '') == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="📉 Разходи" id="expense-categories">
                        <?php foreach ($expenseCategories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" data-type="expense"
                                <?php echo (($editTransaction['category_id'] ?? '') == $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo $cat['icon']; ?> <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>
            </div>
            
            <div class="form-group">
                <label for="description">Описание (незадължително)</label>
                <input type="text" name="description" id="description" class="form-control" 
                       placeholder="Напр. Хранителни продукти от магазина"
                       value="<?php echo htmlspecialchars($editTransaction['description'] ?? ''); ?>">
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?php echo $action === 'add' ? '💾 Запази' : '✔️ Обнови'; ?>
                </button>
                <a href="transactions.php" class="btn btn-secondary">Отказ</a>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<div class="page-header">
    <h1>💳 Транзакции</h1>
    <a href="transactions.php?action=add" class="btn btn-primary">➕ Добави</a>
</div>

<!-- Филтри -->
<div class="card filter-card">
    <form method="GET" class="filter-form">
        <div class="form-group">
            <label for="filter_type">Тип</label>
            <select name="filter_type" id="filter_type" class="form-control">
                <option value="">Всички</option>
                <option value="income" <?php echo $filterType === 'income' ? 'selected' : ''; ?>>Приходи</option>
                <option value="expense" <?php echo $filterType === 'expense' ? 'selected' : ''; ?>>Разходи</option>
            </select>
        </div>
        <div class="form-group">
            <label for="filter_month">Месец</label>
            <input type="month" name="filter_month" id="filter_month" class="form-control" 
                   value="<?php echo $filterMonth; ?>">
        </div>
        <button type="submit" class="btn btn-primary">🔍 Филтрирай</button>
        <a href="transactions.php" class="btn btn-secondary">Изчисти</a>
    </form>
</div>

<!-- Таблица с транзакции -->
<div class="card">
    <div class="card-body">
        <?php if (empty($transactions)): ?>
        <p class="empty-message">Няма транзакции. <a href="transactions.php?action=add">Добавете първата!</a></p>
        <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Тип</th>
                    <th>Категория</th>
                    <th>Описание</th>
                    <th>Сума</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($transactions as $t): ?>
                <tr>
                    <td><?php echo formatDate($t['transaction_date']); ?></td>
                    <td>
                        <span class="type-badge <?php echo $t['type']; ?>">
                            <?php echo $t['type'] === 'income' ? '📈 Приход' : '📉 Разход'; ?>
                        </span>
                    </td>
                    <td>
                        <span class="category-badge">
                            <?php echo $t['category_icon']; ?> 
                            <?php echo htmlspecialchars($t['category_name']); ?>
                        </span>
                    </td>
                    <td><?php echo htmlspecialchars($t['description'] ?: '-'); ?></td>
                    <td class="<?php echo $t['type']; ?>-text amount-cell">
                        <?php echo $t['type'] === 'income' ? '+' : '-'; ?>
                        <?php echo formatMoney($t['amount']); ?>
                    </td>
                    <td class="actions-cell">
                        <a href="transactions.php?action=edit&id=<?php echo $t['id']; ?>" 
                           class="btn btn-small btn-secondary" title="Редактирай">✏️</a>
                        <a href="transactions.php?action=delete&id=<?php echo $t['id']; ?>" 
                           class="btn btn-small btn-danger" title="Изтрий"
                           onclick="return confirm('Сигурни ли сте, че искате да изтриете тази транзакция?')">🗑️</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

<script>
// Обновява показваните категории според типа
function updateCategories() {
    const type = document.getElementById('type').value;
    const select = document.getElementById('category_id');
    const options = select.querySelectorAll('option');
    
    options.forEach(option => {
        if (option.dataset.type === type) {
            option.style.display = '';
            if (!select.value || document.querySelector(`option[value="${select.value}"]`).dataset.type !== type) {
                option.selected = true;
            }
        } else if (option.dataset.type) {
            option.style.display = 'none';
        }
    });
}

// Изпълняваме при зареждане на страницата
document.addEventListener('DOMContentLoaded', updateCategories);
</script>

<?php require_once 'includes/footer.php'; ?>

