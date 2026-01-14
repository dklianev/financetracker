<?php
// Управление на категории

require_once 'config/config.php';
require_once 'includes/db.php';
require_once 'includes/functions.php';

requireLogin();

$userId = getCurrentUserId();
$action = isset($_GET['action']) ? $_GET['action'] : 'list';
$categoryId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$availableIcons = ['💰', '💵', '💳', '🏠', '🚗', '🍕', '🛒', '📱', '💊', '🎓', '✈️', '🎬', '👕', '🎁', '📄', '⚡', '💻', '📦', '🏋️', '🎮'];

// Добавяне на категория
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'add') {
    $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $icon = isset($_POST['icon']) ? $_POST['icon'] : '💰';
    
    if (empty($name)) {
        setMessage("Името на категорията е задължително", "error");
    } elseif (strlen($name) > 100) {
        setMessage("Името е твърде дълго", "error");
    } else {
        $stmt = $db->prepare("INSERT INTO categories (user_id, name, type, icon) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $userId, $name, $type, $icon);
        
        if ($stmt->execute()) {
            setMessage("Категорията е добавена успешно!", "success");
            header("Location: categories.php");
            exit();
        } else {
            setMessage("Грешка при добавяне на категорията", "error");
        }
    }
}

// РЕДАКТИРАНЕ на категория
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'edit' && $categoryId > 0) {
    $name = isset($_POST['name']) ? sanitize($_POST['name']) : '';
    $type = $_POST['type'] === 'income' ? 'income' : 'expense';
    $icon = isset($_POST['icon']) ? $_POST['icon'] : '💰';
    
    if (empty($name)) {
        setMessage("Името на категорията е задължително", "error");
    } else {
        $stmt = $db->prepare("UPDATE categories SET name = ?, type = ?, icon = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("sssii", $name, $type, $icon, $categoryId, $userId);
        
        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            setMessage("Категорията е обновена успешно!", "success");
            header("Location: categories.php");
            exit();
        } else {
            setMessage("Грешка при обновяване", "error");
        }
    }
}

// ИЗТРИВАНЕ на категория
if ($action === 'delete' && $categoryId > 0) {
    // Проверяваме дали има транзакции с тази категория
    $stmt = $db->prepare("SELECT COUNT(*) as count FROM transactions WHERE category_id = ? AND user_id = ?");
    $stmt->bind_param("ii", $categoryId, $userId);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();
    
    if ($result['count'] > 0) {
        setMessage("Не можете да изтриете категория, която има транзакции ({$result['count']} бр.)", "error");
    } else {
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $categoryId, $userId);
        
        if ($stmt->execute() && $stmt->affected_rows > 0) {
            setMessage("Категорията е изтрита!", "success");
        } else {
            setMessage("Грешка при изтриване", "error");
        }
    }
    header("Location: categories.php");
    exit();
}

// Вземане на всички категории
$stmt = $db->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY type, name");
$stmt->bind_param("i", $userId);
$stmt->execute();
$allCategories = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// За всяка категория броим транзакциите и сумата
$categories = [];
foreach ($allCategories as $cat) {
    // Броим транзакциите за тази категория
    $stmt = $db->prepare("SELECT COUNT(*) as cnt, COALESCE(SUM(amount), 0) as total FROM transactions WHERE category_id = ?");
    $stmt->bind_param("i", $cat['id']);
    $stmt->execute();
    $stats = $stmt->get_result()->fetch_assoc();
    
    $cat['transaction_count'] = $stats['cnt'];
    $cat['total_amount'] = $stats['total'];
    $categories[] = $cat;
}

// Групираме категориите по тип
$incomeCategories = [];
$expenseCategories = [];
foreach ($categories as $cat) {
    if ($cat['type'] === 'income') {
        $incomeCategories[] = $cat;
    } else {
        $expenseCategories[] = $cat;
    }
}

// За редактиране
$editCategory = null;
if ($action === 'edit' && $categoryId > 0) {
    $stmt = $db->prepare("SELECT * FROM categories WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $categoryId, $userId);
    $stmt->execute();
    $editCategory = $stmt->get_result()->fetch_assoc();
    
    if (!$editCategory) {
        setMessage("Категорията не е намерена", "error");
        header("Location: categories.php");
        exit();
    }
}

$pageTitle = "Категории";
require_once 'includes/header.php';
?>

<?php if ($action === 'add' || $action === 'edit'): ?>
<div class="card">
    <div class="card-header">
        <h2><?php echo $action === 'add' ? '➕ Нова категория' : '✏️ Редактиране на категория'; ?></h2>
    </div>
    <div class="card-body">
        <form method="POST" action="">
            <div class="form-group">
                <label for="name">Име на категорията</label>
                <input type="text" name="name" id="name" class="form-control" required
                       placeholder="Напр. Заплата, Храна, Транспорт..."
                       value="<?php echo htmlspecialchars($editCategory['name'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="type">Тип</label>
                <select name="type" id="type" class="form-control" required>
                    <option value="expense" <?php echo (($editCategory['type'] ?? '') === 'expense') ? 'selected' : ''; ?>>
                        📉 Разход
                    </option>
                    <option value="income" <?php echo (($editCategory['type'] ?? '') === 'income') ? 'selected' : ''; ?>>
                        📈 Приход
                    </option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Икона</label>
                <div class="icon-picker">
                    <?php foreach ($availableIcons as $icon): ?>
                    <label class="icon-option">
                        <input type="radio" name="icon" value="<?php echo $icon; ?>" 
                               <?php echo (($editCategory['icon'] ?? '💰') === $icon) ? 'checked' : ''; ?>>
                        <span class="icon-display"><?php echo $icon; ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
            
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <?php echo $action === 'add' ? '💾 Запази' : '✔️ Обнови'; ?>
                </button>
                <a href="categories.php" class="btn btn-secondary">Отказ</a>
            </div>
        </form>
    </div>
</div>

<?php else: ?>
<div class="page-header">
    <h1>📁 Категории</h1>
    <a href="categories.php?action=add" class="btn btn-primary">➕ Добави</a>
</div>

<div class="categories-grid">
    <!-- Категории за приходи -->
    <div class="card">
        <div class="card-header">
            <h2>📈 Приходи</h2>
        </div>
        <div class="card-body">
            <?php if (empty($incomeCategories)): ?>
            <p class="empty-message">Няма категории за приходи</p>
            <?php else: ?>
            <div class="category-list-manage">
                <?php foreach ($incomeCategories as $cat): ?>
                <div class="category-item-manage">
                    <div class="category-info">
                        <span class="category-icon"><?php echo $cat['icon']; ?></span>
                        <div class="category-details">
                            <span class="category-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                            <span class="category-stats">
                                <?php echo $cat['transaction_count']; ?> транзакции | 
                                <?php echo formatMoney($cat['total_amount']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="category-actions">
                        <a href="categories.php?action=edit&id=<?php echo $cat['id']; ?>" 
                           class="btn btn-small btn-secondary">✏️</a>
                        <?php if ($cat['transaction_count'] == 0): ?>
                        <a href="categories.php?action=delete&id=<?php echo $cat['id']; ?>" 
                           class="btn btn-small btn-danger"
                           onclick="return confirm('Изтриване на категория: <?php echo htmlspecialchars($cat['name']); ?>?')">🗑️</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Категории за разходи -->
    <div class="card">
        <div class="card-header">
            <h2>📉 Разходи</h2>
        </div>
        <div class="card-body">
            <?php if (empty($expenseCategories)): ?>
            <p class="empty-message">Няма категории за разходи</p>
            <?php else: ?>
            <div class="category-list-manage">
                <?php foreach ($expenseCategories as $cat): ?>
                <div class="category-item-manage">
                    <div class="category-info">
                        <span class="category-icon"><?php echo $cat['icon']; ?></span>
                        <div class="category-details">
                            <span class="category-name"><?php echo htmlspecialchars($cat['name']); ?></span>
                            <span class="category-stats">
                                <?php echo $cat['transaction_count']; ?> транзакции | 
                                <?php echo formatMoney($cat['total_amount']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="category-actions">
                        <a href="categories.php?action=edit&id=<?php echo $cat['id']; ?>" 
                           class="btn btn-small btn-secondary">✏️</a>
                        <?php if ($cat['transaction_count'] == 0): ?>
                        <a href="categories.php?action=delete&id=<?php echo $cat['id']; ?>" 
                           class="btn btn-small btn-danger"
                           onclick="return confirm('Изтриване на категория: <?php echo htmlspecialchars($cat['name']); ?>?')">🗑️</a>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once 'includes/footer.php'; ?>

